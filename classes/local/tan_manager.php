<?php
namespace auth_tan\local;
defined('MOODLE_INTERNAL') || die();
class tan_manager {
    public static function issue(): string {
        return 'TM-' . implode('-', str_split(strtoupper(bin2hex(random_bytes(12))), 4));
    }
    public static function normalise(string $tan): string {
        $tan = strtoupper(trim($tan));
        if (!preg_match('/^TM-(?:[A-F0-9]{4}-){5}[A-F0-9]{4}$/D', $tan)) { return ''; }
        return $tan;
    }
    public static function hash(string $tan): string { return hash('sha256', $tan); }
    public static function lock(int $userid) {
        $lock = \core\lock\lock_config::get_lock_factory('auth_tan')->get_lock('user_' . $userid, 10);
        if (!$lock) { throw new \moodle_exception('busy', 'auth_tan'); }
        return $lock;
    }
    public static function rotate(int $userid): string {
        global $DB;
        $lock = self::lock($userid);
        try {
            if (!$DB->record_exists('user', ['id' => $userid, 'auth' => 'tan', 'deleted' => 0, 'suspended' => 0])) {
                throw new \moodle_exception('invaliddtan', 'auth_tan');
            }
            $row = $DB->get_record('auth_tan_sessions', ['userid' => $userid], '*', MUST_EXIST);
            $tan = self::issue();
            $row->tanhash = self::hash($tan);
            $row->ip = '';
            $DB->update_record('auth_tan_sessions', $row);
            $DB->delete_records('auth_tan_pending', ['userid' => $userid]);
            return $tan;
        } finally { $lock->release(); }
    }
}
