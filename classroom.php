<?php
require_once('../../config.php');
use enrol_tan\local\classroom;
$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_login($course);
$context = context_course::instance($id);
require_capability('enrol/tan:classroom', $context);
$plugin = enrol_get_plugin('tan');
if (!classroom::setting('classroom_enabled', 1) || !$plugin || !$plugin->available_instance($id)) {
    throw new moodle_exception('classroom_unavailable', 'enrol_tan');
}
$url = new moodle_url('/enrol/tan/classroom.php', ['id' => $id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('classroom', 'enrol_tan'));
$PAGE->set_heading($course->fullname);
$PAGE->set_cacheable(false);
header('Referrer-Policy: no-referrer');
$max = max(1, classroom::setting('classroom_max', 100));
$minutes = max(1, classroom::setting('classroom_duration', 1440));
if (data_submitted()) {
    require_sesskey();
    $action = required_param('action', PARAM_ALPHA);
    $lock = classroom::lock($id);
    try {
        if ($action === 'create') {
            $capacity = required_param('capacity', PARAM_INT);
            $duration = required_param('duration', PARAM_INT);
            if ($capacity < 1 || $capacity > $max || $duration < 1 || $duration > $minutes ||
                    $DB->count_records_select('enrol_tan_classroom', 'courseid = ? AND closed = 0 AND expires > ?', [$id, time()]) >=
                    max(1, classroom::setting('classroom_parallel', 3))) {
                throw new moodle_exception('classroom_limits', 'enrol_tan');
            }
            $DB->insert_record('enrol_tan_classroom', (object)['courseid' => $id,
                'name' => core_text::substr(optional_param('name', '', PARAM_TEXT), 0, 100), 'capacity' => $capacity,
                'expires' => time() + $duration * MINSECS, 'closed' => 0, 'token' => bin2hex(random_bytes(32))]);
        } else if (in_array($action, ['close', 'increase'], true)) {
            $row = $DB->get_record('enrol_tan_classroom', ['id' => required_param('sessionid', PARAM_INT), 'courseid' => $id], '*', MUST_EXIST);
            if ($action === 'close') { $DB->set_field('enrol_tan_classroom', 'closed', 1, ['id' => $row->id]); }
            else {
                $capacity = required_param('capacity', PARAM_INT);
                if (!classroom::open($row) || $capacity < $row->capacity || $capacity > $max) { throw new moodle_exception('classroom_limits', 'enrol_tan'); }
                $DB->set_field('enrol_tan_classroom', 'capacity', $capacity, ['id' => $row->id]);
            }
        }
    } finally { $lock->release(); }
    redirect($url);
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('classroom', 'enrol_tan'));
function tan_classroom_form($url, $action, $fields, $sessionid = 0) {
    $html = html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false), 'class' => 'mb-3']);
    foreach (['sesskey' => sesskey(), 'action' => $action, 'sessionid' => $sessionid] as $key => $value) {
        $html .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $key, 'value' => $value]);
    }
    foreach ($fields as $key => $attrs) {
        $html .= html_writer::tag('label', get_string('classroom_' . $key, 'enrol_tan') . ' ' .
            html_writer::empty_tag('input', array_merge(['name' => $key, 'class' => 'form-control'], $attrs)), ['class' => 'mr-2']);
    }
    return $html . html_writer::tag('button', get_string('classroom_' . $action, 'enrol_tan'), ['class' => 'btn btn-secondary', 'type' => 'submit']) . html_writer::end_tag('form');
}
echo tan_classroom_form($url, 'create', ['name' => ['type' => 'text', 'maxlength' => 100],
    'capacity' => ['type' => 'number', 'min' => 1, 'max' => $max, 'value' => min(30, $max), 'required' => 'required'],
    'duration' => ['type' => 'number', 'min' => 1, 'max' => $minutes, 'value' => min(120, $minutes), 'required' => 'required']]);
foreach ($DB->get_records_select('enrol_tan_classroom', 'courseid = ? AND closed = 0 AND expires > ?', [$id, time()], 'id DESC') as $row) {
    echo $OUTPUT->box_start('generalbox');
    echo $OUTPUT->heading(s($row->name ?: get_string('classroom', 'enrol_tan')), 3);
    echo html_writer::tag('p', classroom::count($row->id) . ' / ' . $row->capacity . ' — ' . userdate($row->expires));
    $link = new moodle_url('/auth/tan/index.php', ['classroom' => $row->token]);
    echo html_writer::tag('p', html_writer::link($link, s($link->out(false))));
    $qrfile = $CFG->libdir . '/tcpdf/tcpdf_barcodes_2d.php';
    if (is_readable($qrfile)) {
        require_once($qrfile);
        try {
            $matrix = (new TCPDF2DBarcode($link->out(false), 'QRCODE,M'))->getBarcodeArray();
            $size = $matrix['num_cols'] + 8;
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $size . ' ' . $size . '"><rect width="100%" height="100%" fill="white"/>';
            foreach ($matrix['bcode'] as $y => $line) {
                foreach ($line as $x => $bit) {
                    if ($bit) { $svg .= '<rect x="' . ($x + 4) . '" y="' . ($y + 4) . '" width="1" height="1"/>'; }
                }
            }
            echo html_writer::empty_tag('img', ['src' => 'data:image/svg+xml;base64,' . base64_encode($svg . '</svg>'),
                'alt' => 'QR code', 'width' => 240, 'height' => 240]);
        } catch (Throwable $e) { /* Link remains available if QR rendering fails. */ }
    }
    echo tan_classroom_form($url, 'increase', ['capacity' => ['type' => 'number', 'min' => $row->capacity, 'max' => $max, 'value' => $row->capacity]], $row->id);
    echo tan_classroom_form($url, 'close', [], $row->id);
    echo $OUTPUT->box_end();
}
echo $OUTPUT->footer();
