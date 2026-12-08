<?php
require_once('../../config.php');
require_login();
require_capability('moodle/site:config', context_system::instance());
$id = optional_param('courseid', 0, PARAM_INT);
$url = new moodle_url('/enrol/tan/diagnose.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_url($url);
$PAGE->set_title('TAN diagnostics');
$PAGE->set_heading('TAN diagnostics');
$PAGE->set_cacheable(false);
echo $OUTPUT->header();
echo html_writer::start_tag('form', ['method' => 'get', 'action' => $url->out(false)]);
echo html_writer::tag('label', 'Course ID ', ['for' => 'courseid']);
echo html_writer::empty_tag('input', ['id' => 'courseid', 'name' => 'courseid', 'type' => 'number', 'min' => 1, 'value' => $id]);
echo html_writer::tag('button', 'Run diagnosis', ['type' => 'submit']);
echo html_writer::end_tag('form');
if ($id) {
    $p = enrol_get_plugin('tan');
    $lines = ['Moodle: ' . $CFG->release, 'Auth enabled: ' . (int)is_enabled_auth('tan'),
        'Auth version: ' . get_config('auth_tan', 'version'), 'Enrol version: ' . get_config('enrol_tan', 'version'),
        'Fallback: ' . get_config('auth_tan', 'targetcourseid'), 'Course: ' . $id,
        'Availability: ' . ($p ? $p->availability_reason($id) : 'plugin_not_loaded')];
    foreach ($DB->get_records('enrol', ['courseid' => $id, 'enrol' => 'tan']) as $instance) {
        $role = $DB->get_record('role', ['id' => $instance->roleid]);
        $lines[] = 'Instance ' . $instance->id . ': status=' . $instance->status . ', roleid=' . $instance->roleid .
            ', archetype=' . ($role->archetype ?? '-') . ', allowed=' . (int)($p && $p->safe_role((int)$instance->roleid));
    }
    echo html_writer::tag('pre', s(implode("\n", $lines)));
}
echo $OUTPUT->footer();
