<?php
namespace enrol_tan\local;
defined('MOODLE_INTERNAL') || die();
class classroom {
    public static function setting(string $key, int $default): int {
        $v = get_config('enrol_tan', $key);
        return $v === false ? $default : (int)$v;
    }
    public static function lock(int $courseid) {
        $lock = \core\lock\lock_config::get_lock_factory('enrol_tan')->get_lock('classroom_course_' . $courseid, 15);
        if (!$lock) { throw new \moodle_exception('classroom_busy', 'enrol_tan'); }
        return $lock;
    }
    public static function find(string $token) {
        global $DB;
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) { return false; }
        return $DB->get_record('enrol_tan_classroom', ['token' => $token]);
    }
    public static function open($row): bool {
        return $row && self::setting('classroom_enabled', 1) && !$row->closed && $row->expires > time();
    }
    public static function count(int $id): int {
        global $DB;
        return $DB->count_records('enrol_tan_classmember', ['classroomid' => $id]);
    }
    // Caller holds course lock through transaction commit, including enrolment and account creation.
    public static function admit($row, int $userid): bool {
        global $DB;
        $row = $DB->get_record('enrol_tan_classroom', ['id' => $row->id]);
        if (!$row) { return false; }
        if ($DB->record_exists('enrol_tan_classmember', ['classroomid' => $row->id, 'userid' => $userid])) { return true; }
        if (!self::open($row) || self::count($row->id) >= $row->capacity) { return false; }
        $DB->insert_record('enrol_tan_classmember', (object)['classroomid' => $row->id, 'userid' => $userid]);
        return true;
    }
}
