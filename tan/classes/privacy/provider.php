<?php
namespace enrol_tan\privacy;
defined('MOODLE_INTERNAL') || die();
use core_privacy\local\metadata\collection;
use core_privacy\local\request\{contextlist, approved_contextlist, userlist, approved_userlist, writer};
class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('enrol_tan_classmember', ['userid' => 'privacy:userid', 'classroomid' => 'privacy:session'], 'privacy:classroom');
        return $collection;
    }
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql('SELECT DISTINCT c.id FROM {context} c JOIN {enrol_tan_classroom} r ON r.courseid = c.instanceid
            JOIN {enrol_tan_classmember} m ON m.classroomid = r.id WHERE c.contextlevel = ? AND m.userid = ?', [CONTEXT_COURSE, $userid]);
        return $list;
    }
    public static function get_users_in_context(userlist $userlist) {
        $ctx = $userlist->get_context();
        if ($ctx->contextlevel !== CONTEXT_COURSE) { return; }
        $userlist->add_from_sql('userid', 'SELECT DISTINCT m.userid FROM {enrol_tan_classmember} m JOIN {enrol_tan_classroom} r ON r.id=m.classroomid WHERE r.courseid=?', [$ctx->instanceid]);
    }
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $ctx) {
            if ($ctx->contextlevel !== CONTEXT_COURSE) { continue; }
            $records = $DB->get_records_sql('SELECT r.id, r.name, r.expires FROM {enrol_tan_classroom} r JOIN {enrol_tan_classmember} m ON m.classroomid=r.id WHERE r.courseid=? AND m.userid=?', [$ctx->instanceid, $contextlist->get_user()->id]);
            if ($records) { writer::with_context($ctx)->export_data([get_string('classroom', 'enrol_tan')], (object)['sessions' => array_values($records)]); }
        }
    }
    private static function remove(\context $ctx, ?int $userid = null): void {
        global $DB;
        if ($ctx->contextlevel !== CONTEXT_COURSE) { return; }
        $lock = \enrol_tan\local\classroom::lock((int)$ctx->instanceid);
        try {
            foreach ($DB->get_records('enrol_tan_classroom', ['courseid' => $ctx->instanceid]) as $room) {
                if ($userid !== null && !$DB->record_exists('enrol_tan_classmember', ['classroomid' => $room->id, 'userid' => $userid])) { continue; }
                // Close the admission link on erasure so deletion never frees a new place.
                $DB->set_field('enrol_tan_classroom', 'closed', 1, ['id' => $room->id]);
                $conditions = ['classroomid' => $room->id];
                if ($userid !== null) { $conditions['userid'] = $userid; }
                $DB->delete_records('enrol_tan_classmember', $conditions);
                if ($userid === null) { $DB->delete_records('enrol_tan_classroom', ['id' => $room->id]); }
            }
        } finally { $lock->release(); }
    }
    public static function delete_data_for_all_users_in_context(\context $context) { self::remove($context); }
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $ctx) { self::remove($ctx, (int)$contextlist->get_user()->id); }
    }
    public static function delete_data_for_users(approved_userlist $userlist) {
        foreach ($userlist->get_userids() as $userid) { self::remove($userlist->get_context(), (int)$userid); }
    }
}
