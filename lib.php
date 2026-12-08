<?php
defined('MOODLE_INTERNAL') || die();
class enrol_tan_plugin extends enrol_plugin {
    public function use_standard_editing_ui() { return true; }
    public function roles_protected() { return true; }
    public function can_add_instance($courseid) {
        global $DB;
        return has_capability('enrol/tan:config', context_course::instance($courseid)) &&
            !$DB->record_exists('enrol', ['courseid' => $courseid, 'enrol' => 'tan']);
    }
    public function can_hide_show_instance($instance) {
        return has_capability('enrol/tan:config', context_course::instance($instance->courseid));
    }
    public function can_delete_instance($instance) { return $this->can_hide_show_instance($instance); }
    public function allow_manage(stdClass $instance) { return true; }
    public function allow_unenrol(stdClass $instance) { return true; }
    public function allow_unenrol_user(stdClass $instance, stdClass $ue) { return true; }
    public function get_instance_defaults() {
        global $DB;
        $roles = array_filter($DB->get_records('role', [], 'id ASC'), fn($role) => $this->safe_role((int)$role->id));
        $students = array_filter($roles, fn($role) => $role->archetype === 'student');
        $role = reset($students) ?: reset($roles);
        return ['status' => ENROL_INSTANCE_ENABLED, 'roleid' => $role ? $role->id : 0,
            'enrolperiod' => 0];
    }
    public function edit_instance_form($instance, MoodleQuickForm $mform, $context) {
        global $DB;
        $mform->addElement('select', 'status', get_string('status', 'enrol_tan'),
            [ENROL_INSTANCE_ENABLED => get_string('yes'), ENROL_INSTANCE_DISABLED => get_string('no')]);
        $roles = array_intersect_key(get_assignable_roles($context), array_filter($DB->get_records('role'), fn($role) => $this->safe_role((int)$role->id)));
        $mform->addElement('select', 'roleid', get_string('assignrole', 'enrol_tan'), $roles);
        $mform->addElement('duration', 'enrolperiod', get_string('enrolperiod', 'enrol_tan'), ['optional' => true]);

    }
    public function edit_instance_validation($data, $files, $instance, $context) {
        global $DB;
        $errors = $this->validate_param_types($data, ['status' => [ENROL_INSTANCE_ENABLED, ENROL_INSTANCE_DISABLED],
            'roleid' => PARAM_INT, 'enrolperiod' => PARAM_INT]);
        if (!$this->safe_role((int)$data['roleid']) || !array_key_exists($data['roleid'], get_assignable_roles($context))) {
            $errors['roleid'] = get_string('invalidrole', 'enrol_tan');
        }
        return $errors;
    }
    public static function allowed_roles(): array {
        global $DB;
        $raw = get_config('enrol_tan', 'allowedroles');
        if ($raw === false) { return array_map('intval', array_keys($DB->get_records('role', ['archetype' => 'student']))); }
        return array_map('intval', array_filter(explode(',', $raw), 'strlen'));
    }
    public function add_course_navigation($instancesnode, stdClass $instance) {
        parent::add_course_navigation($instancesnode, $instance);
        if (has_capability('enrol/tan:classroom', context_course::instance($instance->courseid))) {
            $instancesnode->add(get_string('classroom', 'enrol_tan'), new moodle_url('/enrol/tan/classroom.php', ['id' => $instance->courseid]));
        }
    }
    public function get_action_icons(stdClass $instance) {
        global $OUTPUT;
        $icons = parent::get_action_icons($instance);
        if (has_capability('enrol/tan:classroom', context_course::instance($instance->courseid))) {
            $icons[] = $OUTPUT->action_icon(new moodle_url('/enrol/tan/classroom.php', ['id' => $instance->courseid]),
                new pix_icon('i/group', get_string('classroom', 'enrol_tan')));
        }
        return $icons;
    }
    public function safe_role(int $roleid): bool {
        global $DB;
        return $roleid > 0 && $DB->record_exists('role', ['id' => $roleid]) &&
            in_array($roleid, self::allowed_roles(), true);
    }
    public function availability_reason(int $courseid): string {
        global $DB;
        if (!enrol_is_enabled('tan')) { return 'plugin_disabled'; }
        if ($courseid <= SITEID) { return 'invalid_course'; }
        $course = $DB->get_record('course', ['id' => $courseid]);
        if (!$course || !$course->visible) { return 'course_missing_or_hidden'; }
        $instances = $DB->get_records('enrol', ['courseid' => $courseid, 'enrol' => 'tan', 'status' => ENROL_INSTANCE_ENABLED]);
        if (count($instances) !== 1) { return 'active_instance_count_' . count($instances); }
        if (!$this->safe_role((int)reset($instances)->roleid)) { return 'role_missing_or_not_allowed'; }
        return 'ok';
    }
    public function available_instance(int $courseid) {
        global $DB;
        if ($this->availability_reason($courseid) !== 'ok') { return false; }
        return $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'tan', 'status' => ENROL_INSTANCE_ENABLED]);
    }
    public function enrol_tan_user(int $courseid, int $userid): bool {
        global $DB;
        $instance = $this->available_instance($courseid);
        if (!$instance || !$DB->record_exists('user', ['id' => $userid, 'auth' => 'tan', 'deleted' => 0, 'suspended' => 0])) {
            return false;
        }
        $factory = \core\lock\lock_config::get_lock_factory('enrol_tan');
        $lock = $factory->get_lock('enrol_' . $courseid . '_' . $userid, 10);
        if (!$lock) { return false; }
        try {
            $existing = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $userid]);
            if ($existing) {
                return (int)$existing->status === ENROL_USER_ACTIVE && $existing->timestart <= time() &&
                    (!$existing->timeend || $existing->timeend > time());
            }
            $context = context_course::instance($courseid);
            if (is_enrolled($context, $userid, '', true)) { return true; }
            // Do not bypass another suspended or expired enrolment in this course.
            if ($DB->record_exists_sql('SELECT 1 FROM {user_enrolments} ue JOIN {enrol} e ON e.id = ue.enrolid
                WHERE ue.userid = ? AND e.courseid = ?', [$userid, $courseid])) { return false; }
            $now = time();
            $this->enrol_user($instance, $userid, $instance->roleid, $now,
                $instance->enrolperiod ? $now + $instance->enrolperiod : 0);
            return true;
        } finally { $lock->release(); }
    }
}
