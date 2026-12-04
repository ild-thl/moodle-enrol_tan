<?php
namespace auth_tan\form;
defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');
class generate_form extends \moodleform {
    public function definition() {
        global $CFG;
        $mform = $this->_form;
        foreach ($this->_customdata as $key => $value) {
            if (!$mform->elementExists($key)) { $mform->addElement('hidden', $key, $value); }
            $mform->setType($key, $key === 'courseid' ? PARAM_INT : PARAM_ALPHANUM);
        }
        $mform->addElement('header', 'newheader', get_string('newtanheader', 'auth_tan'));
        $mform->addElement('static', 'description', '', get_string('newtandescent', 'auth_tan'));
        if (!empty($CFG->recaptchapublickey) && !empty($CFG->recaptchaprivatekey)) {
            $mform->addElement('recaptcha', 'recaptcha_element', get_string('security_question', 'auth'));
            
        }
        $this->add_action_buttons(false, get_string('generatenewtan', 'auth_tan'));
    }
    public function validation($data, $files) {
        global $CFG;
        $errors = parent::validation($data, $files);
        if (!empty($CFG->recaptchapublickey) && !empty($CFG->recaptchaprivatekey)) {
            $element = $this->_form->getElement('recaptcha_element');
            if (empty($this->_form->_submitValues['g-recaptcha-response']) || !$element->verify($this->_form->_submitValues['g-recaptcha-response'])) { $errors['recaptcha_element'] = get_string('invalidcaptcha', 'auth_tan'); }
        }
        return $errors;
    }
}
