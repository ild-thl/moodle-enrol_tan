<?php
namespace auth_tan\local;
defined('MOODLE_INTERNAL') || die();
class progress_checker {
    /** Count distinct activities across courses and sources; never count a module twice. */
    public static function classify(int $userid): string {
        global $DB;
        $threshold = max(1, (int)(get_config('auth_tan', 'progress_threshold') ?: 2));
        if ($DB->record_exists_select('course_completions', 'userid = ? AND timecompleted > 0', [$userid])) { return 'progress'; }
        $completed = $DB->get_fieldset_sql('SELECT DISTINCT coursemoduleid FROM {course_modules_completion}
            WHERE userid = ? AND completionstate IN (1, 2, 3)', [$userid]);
        $evidence = array_fill_keys($completed, true);
        $started = (bool)$evidence || $DB->record_exists_select('course_modules_completion', 'userid = ? AND viewed = 1', [$userid]);
        if (count($evidence) >= $threshold) { return 'progress'; }
        $graded = $DB->get_fieldset_sql('SELECT DISTINCT cm.id FROM {grade_grades} g JOIN {grade_items} i ON i.id = g.itemid
            JOIN {modules} m ON m.name = i.itemmodule JOIN {course_modules} cm ON cm.module = m.id AND cm.instance = i.iteminstance
            AND cm.course = i.courseid WHERE g.userid = ? AND g.finalgrade IS NOT NULL AND i.itemtype = ?', [$userid, 'mod']);
        foreach ($graded as $id) { $evidence[$id] = true; }
        $optional = [
            'quiz' => ['quiz_attempts', 'userid', 'quiz'],
            'h5pactivity' => ['h5pactivity_attempts', 'userid', 'h5pactivityid'],
            'hvp' => ['hvp_xapi_results', 'user_id', 'content_id'],
        ];
        foreach ($optional as $module => [$table, $userfield, $activityfield]) {
            if (count($evidence) >= $threshold) { return 'progress'; }
            if (!\core_component::get_plugin_directory('mod', $module)) { continue; }
            // Installed module with incompatible schema: throw, so cleanup retains account.
            if (!$DB->get_manager()->table_exists(new \xmldb_table($table))) {
                throw new \coding_exception('Missing progress table: ' . $table);
            }
            $ids = $DB->get_fieldset_sql("SELECT DISTINCT cm.id FROM {{$table}} a JOIN {course_modules} cm ON cm.instance = a.$activityfield
                JOIN {modules} m ON m.id = cm.module WHERE m.name = ? AND a.$userfield = ?", [$module, $userid]);
            foreach ($ids as $id) { $evidence[$id] = true; }
            // Preserve orphaned attempt records as weak evidence even if their course module disappeared.
            if ($ids || $DB->record_exists($table, [$userfield => $userid])) { $started = true; }
        }
        if (count($evidence) >= $threshold) { return 'progress'; }
        $started = $started || (bool)$evidence;
        if (\core_component::get_plugin_directory('mod', 'hvp')) {
            $table = new \xmldb_table('hvp_content_user_data');
            if ($DB->get_manager()->table_exists($table) && $DB->record_exists('hvp_content_user_data', ['user_id' => $userid])) { $started = true; }
        }
        // Mere course navigation is not activity where standard logging is available.
        $logs = get_config('tool_log', 'enabled_stores');
        if (in_array('logstore_standard', explode(',', (string)$logs), true) &&
                $DB->get_manager()->table_exists(new \xmldb_table('logstore_standard_log'))) {
            if ($DB->record_exists('logstore_standard_log', ['userid' => $userid, 'contextlevel' => CONTEXT_MODULE])) { $started = true; }
        } else if ($DB->record_exists_select('user_lastaccess', 'userid = ? AND timeaccess > 0', [$userid])) {
            $started = true; // Conservative fallback where activity-level views cannot be detected.
        }
        return $started ? 'started' : 'unused';
    }
}
