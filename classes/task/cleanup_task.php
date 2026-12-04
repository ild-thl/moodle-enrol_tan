<?php
namespace auth_tan\task;
defined('MOODLE_INTERNAL') || die();
class cleanup_task extends \core\task\scheduled_task {
    public function get_name() { return get_string('taskcleanup', 'auth_tan'); }
    private function setting(string $key, int $default): int {
        $v = get_config('auth_tan', $key);
        return $v === false ? $default : max(0, (int)$v);
    }
    public function execute() {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/user/lib.php');
        $now = time();
        $dry = $this->setting('cleanup_dryrun', 1);
        $periods = ['unused' => $this->setting('cleanup_unused', 7 * DAYSECS),
            'started' => $this->setting('cleanup_inactivity', 90 * DAYSECS),
            'progress' => $this->setting('cleanup_progress', 365 * DAYSECS)];
        // The previous setting of zero remains a master off switch for account deletion.
        if (!$periods['started']) { $periods = array_fill_keys(array_keys($periods), 0); }
        // A shorter unused-account period must not override a longer protected tier.
        $periods['started'] = $periods['started'] && $periods['unused'] ? max($periods['started'], $periods['unused']) : $periods['started'];
        if ($periods['progress']) { $periods['progress'] = max($periods['progress'], $periods['started'], $periods['unused']); }
        // Security housekeeping is independent of the account deletion dry run.
        $DB->delete_records_select('auth_tan_pending', 'expires <= ?', [$now]);
        $DB->delete_records_select('auth_tan_attempts', 'timecreated <= ?', [$now - DAYSECS]);
        $stats = ['checked' => 0, 'retained' => 0, 'unused' => 0, 'started' => 0, 'progress' => 0, 'deleted' => 0, 'woulddelete' => 0, 'orphaned' => 0, 'errors' => 0];
        $positive = array_filter($periods);
        $minimum = $positive ? min($positive) : 0;
        $rows = $DB->get_recordset('auth_tan_sessions');
        try {
            foreach ($rows as $row) {
                $stats['checked']++;
                $lock = null;
                try {
                    $lock = \auth_tan\local\tan_manager::lock((int)$row->userid);
                    $user = $DB->get_record('user', ['id' => $row->userid]);
                    if (!$user || $user->deleted || $user->auth !== 'tan') {
                        $stats['orphaned']++;
                        if (!$dry) {
                            $DB->delete_records('auth_tan_sessions', ['id' => $row->id]);
                            $DB->delete_records('auth_tan_pending', ['userid' => $row->userid]);
                        }
                        continue;
                    }
                    $last = max((int)$user->lastaccess, (int)$user->currentlogin, (int)$user->lastlogin, (int)$row->timecreated);
                    if (!$minimum || $last >= $now - $minimum || is_siteadmin($user->id) ||
                        $DB->record_exists_select('auth_tan_pending', 'userid = ? AND expires > ?', [$user->id, $now])) {
                        $stats['retained']++; continue;
                    }
                    $kind = \auth_tan\local\progress_checker::classify((int)$user->id);
                    $stats[$kind]++;
                    $period = $periods[$kind];
                    if (!$period || $last >= $now - $period) { $stats['retained']++; continue; }
                    // Re-read auth and last access immediately before destructive action.
                    $fresh = $DB->get_record('user', ['id' => $user->id, 'auth' => 'tan', 'deleted' => 0]);
                    if (!$fresh || max((int)$fresh->lastaccess, (int)$fresh->currentlogin, (int)$fresh->lastlogin) > $last || is_siteadmin($user->id)) { $stats['retained']++; continue; }
                    mtrace(($dry ? 'Would delete' : 'Deleting') . ' TAN user ' . $user->id . ' (' . $kind . ')');
                    if ($dry) { $stats['woulddelete']++; continue; }
                    if (delete_user($fresh)) {
                        $stats['deleted']++;
                        $DB->delete_records('auth_tan_sessions', ['id' => $row->id]);
                        $DB->delete_records('auth_tan_pending', ['userid' => $row->userid]);
                    } else { $stats['errors']++; }
                } catch (\Throwable $e) {
                    $stats['errors']++;
                    mtrace('TAN cleanup retained user ' . $row->userid . ' after error: ' . get_class($e));
                } finally { if ($lock) { $lock->release(); } }
            }
        } finally { $rows->close(); }
        mtrace('TAN cleanup ' . ($dry ? 'DRY RUN ' : '') . json_encode($stats));
    }
}
