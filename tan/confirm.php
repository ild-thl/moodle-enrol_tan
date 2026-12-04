<?php
require_once('../../config.php');
use auth_tan\local\account_manager;
$token = required_param('token', PARAM_ALPHANUM);
header('Referrer-Policy: no-referrer');
if (!preg_match('/^[a-f0-9]{64}$/D', $token) || !account_manager::available()) {
    throw new moodle_exception('invalidconfirmation', 'auth_tan');
}
$row = $DB->get_record('auth_tan_pending', ['tokenhash' => hash('sha256', $token)]);
if (!$row || !account_manager::pending((int)$row->userid, $token)) {
    throw new moodle_exception('invalidconfirmation', 'auth_tan');
}
$userid = (int)$row->userid;
if (isloggedin() && !isguestuser() && ($USER->id != $userid || \core\session\manager::is_loggedinas())) {
    throw new moodle_exception('otheraccount', 'auth_tan');
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/auth/tan/confirm.php'));
$PAGE->set_cacheable(false);
$PAGE->set_title(get_string('upgradetitle', 'auth_tan'));
$PAGE->set_heading($SITE->fullname);
$form = new \auth_tan\form\confirm_form(new moodle_url('/auth/tan/confirm.php'), ['token' => $token]);
if ($data = $form->get_data()) {
    require_sesskey();
    $payload = json_decode($row->payload, true);
    account_manager::confirm($userid, $token, $data->password);
    // End the old browser session before creating the new one.
    if (isloggedin() && !isguestuser()) { require_logout(); }
    \core\session\manager::kill_user_sessions($userid);
    // Use Moodle's standard confirmation-style login only where MFA is not enabled.
    $user = get_complete_user_data('id', $userid);
    if (get_config('tool_mfa', 'enabled') || !empty($CFG->alternateloginurl)) {
        redirect(new moodle_url('/login/index.php'), get_string('conversiondone', 'auth_tan'));
    }
    complete_user_login($user);
    \core\session\manager::apply_concurrent_login_limit($userid, session_id());
    $courseid = (int)($payload['courseid'] ?? 0);
    $dest = new moodle_url('/my/');
    if ($courseid > SITEID && $DB->record_exists('course', ['id' => $courseid, 'visible' => 1]) &&
            is_enrolled(context_course::instance($courseid), $userid, '', true)) {
        $dest = new moodle_url('/course/view.php', ['id' => $courseid]);
    }
    redirect($dest, get_string('conversiondoneauto', 'auth_tan'));
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('upgradetitle', 'auth_tan'));
$form->display();
echo $OUTPUT->footer();
