<?php
defined('MOODLE_INTERNAL') || die();
function xmldb_auth_tan_upgrade($oldversion) {
    global $DB;
    if ($oldversion < 2026120300) {
        $dbman = $DB->get_manager();
        $pending = new xmldb_table('auth_tan_pending');
        $pending->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $pending->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $pending->add_field('tokenhash', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL);
        $pending->add_field('payload', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
        $pending->add_field('expires', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $pending->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $pending->add_index('userid', XMLDB_INDEX_UNIQUE, ['userid']);
        $pending->add_index('expires', XMLDB_INDEX_NOTUNIQUE, ['expires']);
        if (!$dbman->table_exists($pending)) { $dbman->create_table($pending); }
        $attempts = new xmldb_table('auth_tan_attempts');
        $attempts->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $attempts->add_field('bucket', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL);
        $attempts->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $attempts->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $attempts->add_index('buckettime', XMLDB_INDEX_NOTUNIQUE, ['bucket', 'timecreated']);
        $attempts->add_index('timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
        if (!$dbman->table_exists($attempts)) { $dbman->create_table($attempts); }
        $users = $DB->get_recordset('user', ['auth' => 'tan', 'deleted' => 0]);
        foreach ($users as $user) {
            \core\session\manager::kill_user_sessions($user->id);
            if (preg_match('/^TAN TM-[A-F0-9]{6}$/i', $user->lastname)) {
                $DB->set_field('user', 'lastname', 'TAN ' . random_string(10), ['id' => $user->id]);
            }
        }
        $users->close();
        $DB->set_field('auth_tan_sessions', 'ip', '');
        upgrade_plugin_savepoint(true, 2026120300, 'auth', 'tan');
    }
    if ($oldversion < 2026120301) {
        set_config('cleanup_dryrun', 1, 'auth_tan');
        upgrade_plugin_savepoint(true, 2026120301, 'auth', 'tan');
    }
    return true;
}
