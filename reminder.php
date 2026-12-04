<?php
require_once('../../config.php');

require_login();
$PAGE->set_cacheable(false);
if (!is_enabled_auth('tan')) { throw new moodle_exception('disabled', 'auth_tan'); }

global $USER, $SESSION, $OUTPUT, $PAGE, $SITE;

$fallbackcourseid = (int)($SESSION->auth_tan_courseid ?? get_config('auth_tan', 'targetcourseid') ?: 1);

// Reguläre oder bereits upgegradete Nutzer brauchen die TAN-Erinnerung nicht.
if ($USER->auth !== 'tan') {
    redirect(($fallbackcourseid > SITEID ? new moodle_url('/course/view.php', ['id' => $fallbackcourseid]) : new moodle_url('/my/')));
}

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/auth/tan/reminder.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('remindertitle', 'auth_tan'));
$PAGE->set_heading($SITE->fullname);

$tanplain = (!empty($SESSION->auth_tan_current_tan) && \auth_tan\local\tan_manager::normalise($SESSION->auth_tan_current_tan))
    ? $SESSION->auth_tan_current_tan
    : '';

if ($tanplain !== '' && !$DB->record_exists('auth_tan_sessions', ['userid' => $USER->id,
        'tanhash' => \auth_tan\local\tan_manager::hash($tanplain)])) { $tanplain = ''; }

$upgradeurl = new moodle_url('/auth/tan/upgrade.php');
$courseurl = ($fallbackcourseid > SITEID ? new moodle_url('/course/view.php', ['id' => $fallbackcourseid]) : new moodle_url('/my/'));

echo $OUTPUT->header();
echo $OUTPUT->box_start('generalbox text-center');

echo "<h3>" . get_string('remindertitle', 'auth_tan') . "</h3>";
echo "<p>" . get_string('reminderdesc', 'auth_tan') . "</p>";

if ($tanplain !== '') {
    echo "<div style='font-size: 26px; font-weight: bold; margin: 20px 0; padding: 14px 22px; "
        . "background: #eef2f5; border: 2px dashed #0f6cbf; display: inline-block; border-radius: 8px;'>"
        . s($tanplain)
        . "</div>";
} else {
    echo "<div class='alert alert-info mt-3'>" . get_string('remindernotaninsession', 'auth_tan') . "</div>";
}

echo "<div class='mt-4 d-flex justify-content-center gap-3 flex-wrap'>";
echo "<a href='" . $upgradeurl->out(false) . "' class='btn btn-outline-primary btn-lg'>"
    . get_string('reminderupgradebtn', 'auth_tan')
    . "</a>";
echo "<a href='" . $courseurl->out(false) . "' class='btn btn-primary btn-lg'>"
    . get_string('gotocourse', 'auth_tan')
    . "</a>";
echo "</div>";

echo $OUTPUT->box_end();
echo $OUTPUT->footer();