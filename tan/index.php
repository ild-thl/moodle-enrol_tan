<?php
require_once('../../config.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->libdir . '/authlib.php');
use auth_tan\local\tan_manager;
use auth_tan\local\rate_limiter;
use enrol_tan\local\classroom;
if (!is_enabled_auth('tan')) { throw new moodle_exception('disabled', 'auth_tan'); }
header('Referrer-Policy: no-referrer');
$token = optional_param('classroom', '', PARAM_RAW_TRIMMED);
$rawcourseid = optional_param('courseid', '', PARAM_RAW_TRIMMED);
$room = $token !== '' ? classroom::find($token) : false;
if ($token !== '' && !$room) { throw new moodle_exception('classroom_unavailable', 'enrol_tan'); }
if ($rawcourseid !== '' && (!ctype_digit($rawcourseid) || (int)$rawcourseid <= SITEID)) {
    throw new moodle_exception('coursenotavailable', 'auth_tan');
}
$courseid = $room ? (int)$room->courseid : ($rawcourseid !== '' ? (int)$rawcourseid : (int)get_config('auth_tan', 'targetcourseid'));
if ($courseid <= SITEID) { $courseid = 0; }
$params = $room ? ['classroom' => $token] : ($rawcourseid !== '' ? ['courseid' => $courseid] : []);
$url = new moodle_url('/auth/tan/index.php', $params);
$dashboard = new moodle_url('/my/');
$courseurl = $courseid ? new moodle_url('/course/view.php', ['id' => $courseid]) : $dashboard;
$PAGE->set_context(context_system::instance());
// Never put classroom secrets into page navigation or canonical URL.
$PAGE->set_url(new moodle_url('/auth/tan/index.php', $room ? [] : $params));
$PAGE->set_pagelayout('login');
$PAGE->set_cacheable(false);
$PAGE->set_title(get_string('pluginname', 'auth_tan'));
$PAGE->set_heading($SITE->fullname);
$plugin = enrol_get_plugin('tan');
$available = $courseid && $plugin && $plugin->available_instance($courseid);
// An invalid optional fallback must not prevent a stand-alone account.
if (!$available && !$room && $rawcourseid === '') { $courseid = 0; $courseurl = $dashboard; }
$cancreate = (!$courseid || $available) && (!$room || (classroom::open($room) && classroom::count($room->id) < $room->capacity));
// Caller holds the user lock. Classroom lock is held until the admission transaction commits.
$join = function(int $userid) use ($DB, $plugin, $courseid, $available, $room): bool {
    if (!$courseid) { return true; }
    if (!$available) { return false; }
    $lock = $room ? classroom::lock($courseid) : null;
    try {
        $transaction = $DB->start_delegated_transaction();
        try {
            if ($room && !classroom::admit($room, $userid)) { $transaction->allow_commit(); return false; }
            if (!$plugin->enrol_tan_user($courseid, $userid) && !($room && is_enrolled(context_course::instance($courseid), $userid, '', true))) {
                // Roll back a newly reserved classroom place on failed enrolment.
                throw new moodle_exception('coursenotavailable', 'auth_tan');
            }
            $transaction->allow_commit();
            return true;
        } catch (Throwable $e) { $transaction->rollback($e); }
    } catch (moodle_exception $e) {
        return false;
    } finally { if ($lock) { $lock->release(); } }
};
if (isloggedin() && !isguestuser()) {
    if ($USER->auth !== 'tan' && (!$room || !$available || !is_enrolled(context_course::instance($courseid), $USER, '', true))) { redirect($courseurl); }
    if (!$courseid) { redirect($dashboard); }
    if (!$available) { redirect($dashboard, get_string('coursenotavailable', 'auth_tan')); }
    if (!$room && is_enrolled(context_course::instance($courseid), $USER, '', true)) { redirect($courseurl); }
    if (data_submitted() && confirm_sesskey() && optional_param('join', 0, PARAM_BOOL)) {
        $lock = tan_manager::lock($USER->id);
        try { $ok = $join($USER->id); } finally { $lock->release(); }
        if (!$ok) { redirect($dashboard, get_string($room ? 'classroom_full' : 'coursenotavailable', $room ? 'enrol_tan' : 'auth_tan')); }
        $SESSION->auth_tan_courseid = $courseid;
        redirect($courseurl);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->single_button(new moodle_url($url, ['join' => 1]), get_string('joincourse', 'auth_tan'), 'post');
    echo $OUTPUT->footer();
    exit;
}
$login = new \auth_tan\form\login_form(new moodle_url('/auth/tan/index.php'), $params);
$generate = new \auth_tan\form\generate_form(new moodle_url('/auth/tan/index.php'), $params);
if ($cancreate && ($data = $generate->get_data())) {
    require_sesskey();
    if ((!$room && !rate_limiter::allow('generate')) || !rate_limiter::allow('globalgenerate')) {
        throw new moodle_exception('ratelimiterror', 'auth_tan', '', '');
    }
    $roomlock = $room ? classroom::lock($courseid) : null;
    try {
        $transaction = $DB->start_delegated_transaction();
        try {
            do { $tan = tan_manager::issue(); $hash = tan_manager::hash($tan); }
            while ($DB->record_exists('auth_tan_sessions', ['tanhash' => $hash]));
            $username = 'tan_user_' . bin2hex(random_bytes(12));
            $userid = user_create_user((object)['username' => $username, 'email' => $username . '@anonymous.invalid',
                'firstname' => 'Guest', 'lastname' => 'TAN ' . random_string(10), 'auth' => 'tan', 'confirmed' => 1,
                'mnethostid' => $CFG->mnet_localhost_id, 'emailstop' => 1, 'maildisplay' => 0], false, false);
            $DB->insert_record('auth_tan_sessions', (object)['userid' => $userid, 'tanhash' => $hash, 'ip' => '', 'timecreated' => time()]);
            if ($room && !classroom::admit($room, $userid)) { throw new moodle_exception('classroom_full', 'enrol_tan'); }
            if ($courseid && !$plugin->enrol_tan_user($courseid, $userid)) { throw new moodle_exception('coursenotavailable', 'auth_tan'); }
            $transaction->allow_commit();
        } catch (Throwable $e) { $transaction->rollback($e); }
    } finally { if ($roomlock) { $roomlock->release(); } }
    $user = get_complete_user_data('id', $userid);
    \core\event\user_created::create_from_userid($userid)->trigger();
    complete_user_login($user);
    $SESSION->auth_tan_current_tan = $tan;
    $SESSION->auth_tan_courseid = $courseid;
    redirect(new moodle_url('/auth/tan/reminder.php'));
} else if ($data = $login->get_data()) {
    require_sesskey();
    $tan = tan_manager::normalise($data->taninput);
    // Serialise failure-limit check, credential validation, and failure recording per IP.
    $ratelock = rate_limiter::login_lock();
    $success = false;
    try {
        if (!rate_limiter::login_permitted()) { throw new moodle_exception('loginratelimiterror', 'auth_tan', '', ''); }
        $row = $tan ? $DB->get_record('auth_tan_sessions', ['tanhash' => tan_manager::hash($tan)]) : false;
        if ($row) {
            $lock = tan_manager::lock((int)$row->userid);
            try {
                $user = $DB->get_record('user', ['id' => $row->userid, 'auth' => 'tan', 'confirmed' => 1, 'deleted' => 0,
                    'suspended' => 0, 'mnethostid' => $CFG->mnet_localhost_id]);
                if ($user && $DB->record_exists('auth_tan_sessions', ['id' => $row->id, 'tanhash' => tan_manager::hash($tan)])) {
                    complete_user_login(get_complete_user_data('id', $user->id));
                    $SESSION->auth_tan_current_tan = $tan;
                    $SESSION->auth_tan_courseid = $courseid;
                    $success = true;
                    $ratelock->release();
                    $ratelock = null;
                    $enrolled = $join($user->id);
                }
            } finally { $lock->release(); }
        }
        if (!$success) { rate_limiter::login_failure(); }
    } finally { if ($ratelock) { $ratelock->release(); } }
    if ($success) {
        if (!$enrolled) { redirect($dashboard, get_string($room ? 'classroom_full' : 'coursenotavailable', $room ? 'enrol_tan' : 'auth_tan')); }
        redirect($courseurl);
    }
    \core\notification::error(get_string('invaliddtan', 'auth_tan'));
}
echo $OUTPUT->header();
if ($room) {
    echo $OUTPUT->heading(s($room->name ?: get_string('classroom', 'enrol_tan')));
    echo html_writer::tag('p', classroom::count($room->id) . ' / ' . $room->capacity);
}
$login->display();
if ($cancreate) { $generate->display(); } else {
    echo $OUTPUT->notification(get_string($room ? 'classroom_full' : 'coursenotavailable', $room ? 'enrol_tan' : 'auth_tan'));
}
if (signup_is_enabled()) {
    echo html_writer::link(new moodle_url('/login/signup.php'), get_string('regularsignup', 'auth_tan'), ['class' => 'btn btn-outline-primary']);
}
echo $OUTPUT->footer();
