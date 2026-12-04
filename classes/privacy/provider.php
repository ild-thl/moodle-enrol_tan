<?php
namespace auth_tan\privacy;
defined('MOODLE_INTERNAL') || die();
use core_privacy\local\metadata\collection;
use core_privacy\local\request\{contextlist, approved_contextlist, userlist, approved_userlist, writer};
class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('auth_tan_sessions', ['userid' => 'privacy:userid', 'tanhash' => 'privacy:hash',
            'ip' => 'privacy:ip', 'timecreated' => 'privacy:created'], 'privacy:sessions');
        $collection->add_database_table('auth_tan_pending', ['userid' => 'privacy:userid', 'tokenhash' => 'privacy:hash',
            'payload' => 'privacy:payload', 'expires' => 'privacy:expires'], 'privacy:pending');
        $collection->add_database_table('auth_tan_attempts', ['bucket' => 'privacy:bucket', 'timecreated' => 'privacy:created'], 'privacy:attempts');
        return $collection;
    }
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $list = new contextlist();
        if ($DB->record_exists('auth_tan_sessions', ['userid' => $userid]) || $DB->record_exists('auth_tan_pending', ['userid' => $userid])) {
            $list->add_system_context();
        }
        return $list;
    }
    public static function get_users_in_context(userlist $userlist) {
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM) { return; }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {auth_tan_sessions}', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {auth_tan_pending}', []);
    }
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_SYSTEM) { continue; }
            $data = new \stdClass();
            $data->sessions = array_values($DB->get_records('auth_tan_sessions', ['userid' => $userid], '', 'id, userid, timecreated'));
            $row = $DB->get_record('auth_tan_pending', ['userid' => $userid]);
            if ($row) { $data->pending = json_decode($row->payload); $data->expires = $row->expires; }
            // Authentication hashes are deliberately excluded from exports.
            writer::with_context($context)->export_data([get_string('pluginname', 'auth_tan')], $data);
        }
    }
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            foreach (['auth_tan_sessions', 'auth_tan_pending', 'auth_tan_attempts'] as $table) { $DB->delete_records($table); }
        }
    }
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_SYSTEM) { self::delete_user($contextlist->get_user()->id); }
        }
    }
    public static function delete_data_for_users(approved_userlist $userlist) {
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM) { return; }
        foreach ($userlist->get_userids() as $userid) { self::delete_user($userid); }
    }
    private static function delete_user(int $userid): void {
        global $DB;
        $DB->delete_records('auth_tan_sessions', ['userid' => $userid]);
        $DB->delete_records('auth_tan_pending', ['userid' => $userid]);
        // Rate buckets are IP-based and cannot be associated with individual user IDs.
    }
}
