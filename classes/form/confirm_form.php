<?php
namespace auth_tan\form;
defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');
class confirm_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'token', $this->_customdata['token']);
        $mform->setType('token', PARAM_ALPHANUM);
        $mform->addElement('passwordunmask', 'password', get_string('password'));
        $mform->setType('password', PARAM_RAW);
        $mform->addRule('password', get_string('required'), 'required');
        $this->add_action_buttons(false, get_string('upgradeaccount', 'auth_tan'));
    }
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $error = '';
        if (!check_password_policy($data['password'], $error)) { $errors['password'] = $error; }
        return $errors;
    }
}
