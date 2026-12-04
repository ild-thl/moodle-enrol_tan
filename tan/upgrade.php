<?php
require_once('../../config.php');
use auth_tan\local\account_manager;
require_login();
if ($USER->auth !== 'tan' || !account_manager::available()) { throw new moodle_exception('disabled', 'auth_tan'); }
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/auth/tan/upgrade.php'));
$PAGE->set_cacheable(false);
$PAGE->set_title(get_string('upgradetitle', 'auth_tan'));
$PAGE->set_heading($SITE->fullname);
$form = new \auth_tan\form\upgrade_form();
if ($form->is_cancelled()) { redirect(new moodle_url('/auth/tan/reminder.php')); }
if ($data = $form->get_data()) {
    require_sesskey();
    if (!\auth_tan\local\rate_limiter::allow('upgrade')) { throw new moodle_exception('ratelimiterror', 'auth_tan', '', ''); }
    $sent = account_manager::prepare($data, $USER->id);
    redirect(new moodle_url('/auth/tan/reminder.php'), get_string($sent ? 'pendingnotice' : 'upgradeemailfailed', 'auth_tan'));
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('upgradetitle', 'auth_tan'));
echo html_writer::tag('p', get_string('upgradedesc', 'auth_tan'));
$form->display();
echo $OUTPUT->footer();
