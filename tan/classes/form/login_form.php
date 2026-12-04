<?php
namespace auth_tan\form;
defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');
class login_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;
        foreach ($this->_customdata as $key => $value) {
            if (!$mform->elementExists($key)) { $mform->addElement('hidden', $key, $value); }
            $mform->setType($key, $key === 'courseid' ? PARAM_INT : PARAM_ALPHANUM);
        }
        $mform->addElement('header', 'existingheader', get_string('existingtan', 'auth_tan'));
        $mform->addElement('passwordunmask', 'taninput', get_string('entertan', 'auth_tan'));
        $mform->setType('taninput', PARAM_RAW_TRIMMED);
        $mform->addRule('taninput', get_string('required'), 'required');
        $this->add_action_buttons(false, get_string('login'));
    }
}
