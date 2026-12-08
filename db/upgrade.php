<?php
defined('MOODLE_INTERNAL') || die();
function xmldb_enrol_tan_upgrade($oldversion) {
    global $DB;
    if ($oldversion < 2026120301) {
        $roles = $DB->get_records('role', ['archetype' => 'student']);
        if (count($roles) === 1) {
            $DB->set_field_select('enrol', 'roleid', reset($roles)->id, 'enrol = ? AND (roleid = 0 OR roleid IS NULL)', ['tan']);
        }
        $dbman = $DB->get_manager();
        $schema = new xmldb_file(__DIR__ . '/install.xml');
        if (!$schema->loadXMLStructure()) { throw new moodle_exception('ddlxmlfileerror', 'error'); }
        foreach ($schema->getStructure()->getTables() as $table) {
            if (!$dbman->table_exists($table)) { $dbman->create_table($table); }
        }
        upgrade_plugin_savepoint(true, 2026120301, 'enrol', 'tan');
    }
    return true;
}
