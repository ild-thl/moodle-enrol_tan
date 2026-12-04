<?php
defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configtext(
        'auth_tan/targetcourseid',
        get_string('targetcourseid', 'auth_tan'),
        get_string('targetcourseid_desc', 'auth_tan'),
        '0',
        PARAM_INT
    ));


// Max. neue TANs pro IP im Zeitfenster (Standard: 3).
$settings->add(new admin_setting_configtext(
    'auth_tan/generate_max_attempts',
    get_string('generate_max_attempts', 'auth_tan'),
    get_string('generate_max_attempts_desc', 'auth_tan'),
    3,
    PARAM_INT
));

// Zeitfenster für TAN-Generierung in Sekunden (Standard: 900 = 15 Minuten).
$settings->add(new admin_setting_configtext(
    'auth_tan/generate_window_seconds',
    get_string('generate_window_seconds', 'auth_tan'),
    get_string('generate_window_seconds_desc', 'auth_tan'),
    900,
    PARAM_INT
));

// Max. TAN-Login-Versuche pro IP im Zeitfenster (Standard: 10).
$settings->add(new admin_setting_configtext(
    'auth_tan/login_max_attempts',
    get_string('login_max_attempts', 'auth_tan'),
    get_string('login_max_attempts_desc', 'auth_tan'),
    10,
    PARAM_INT
));

// Zeitfenster für TAN-Login-Versuche in Sekunden (Standard: 900 = 15 Minuten).
$settings->add(new admin_setting_configtext(
    'auth_tan/login_window_seconds',
    get_string('login_window_seconds', 'auth_tan'),
    get_string('login_window_seconds_desc', 'auth_tan'),
    900,
    PARAM_INT
));

// Aufbewahrungsdauer inaktiver TAN-Zugänge (Standard: 90 Tage, intern in Sekunden gespeichert).
$settings->add(new admin_setting_configduration(
    'auth_tan/cleanup_inactivity',
    get_string('cleanup_inactivity', 'auth_tan'),
    get_string('cleanup_inactivity_desc', 'auth_tan'),
    90 * DAYSECS,
    DAYSECS
));

foreach (['cleanup_unused' => 7 * DAYSECS, 'cleanup_progress' => 365 * DAYSECS] as $key => $default) {
    $settings->add(new admin_setting_configduration('auth_tan/' . $key, get_string($key, 'auth_tan'), '', $default, DAYSECS));
}
$settings->add(new admin_setting_configtext('auth_tan/progress_threshold', get_string('progress_threshold', 'auth_tan'), '', 2, PARAM_INT));
$settings->add(new admin_setting_configcheckbox('auth_tan/cleanup_dryrun', get_string('cleanup_dryrun', 'auth_tan'), '', 1));
$settings->add(new admin_setting_configtext('auth_tan/global_generate_limit', get_string('global_generate_limit', 'auth_tan'), '', 300, PARAM_INT));
}

