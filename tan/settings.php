<?php
defined('MOODLE_INTERNAL') || die();
if ($ADMIN->fulltree) {
    global $DB;
    $settings->add(new admin_setting_configcheckbox('enrol_tan/classroom_enabled', get_string('classroom_enabled', 'enrol_tan'), '', 1));
    foreach (['classroom_max' => 100, 'classroom_duration' => 1440, 'classroom_parallel' => 3] as $key => $default) {
        $settings->add(new admin_setting_configtext('enrol_tan/' . $key, get_string($key, 'enrol_tan'), '', $default, PARAM_INT));
    }
    $roles = [];
    $defaults = [];
    foreach ($DB->get_records('role') as $role) {
        $roles[$role->id] = role_get_name($role, context_system::instance());
        if ($role->archetype === 'student') { $defaults[] = $role->id; }
    }
    $settings->add(new admin_setting_configmultiselect('enrol_tan/allowedroles', get_string('allowedroles', 'enrol_tan'),
        get_string('allowedroles_desc', 'enrol_tan'), $defaults, $roles));
}
