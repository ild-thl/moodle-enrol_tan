<?php
namespace auth_tan\form;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');

class upgrade_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('text', 'firstname', get_string('firstname'), ['size' => 30]);
        $mform->setType('firstname', PARAM_NOTAGS);
        $mform->addRule('firstname', get_string('required'), 'required');

        $mform->addElement('text', 'lastname', get_string('lastname'), ['size' => 30]);
        $mform->setType('lastname', PARAM_NOTAGS);
        $mform->addRule('lastname', get_string('required'), 'required');

        $mform->addElement('text', 'email', get_string('email'), ['size' => 35]);
        $mform->setType('email', PARAM_RAW_TRIMMED);
        $mform->addRule('email', get_string('required'), 'required');

        $mform->addElement('advcheckbox', 'emailasusername', '', get_string('emailasusername', 'auth_tan'));

        $mform->addElement('text', 'customusername', get_string('username'), ['size' => 30]);
        $mform->setType('customusername', PARAM_USERNAME);
        $mform->hideIf('customusername', 'emailasusername', 'checked');

        $this->add_action_buttons(true, get_string('upgradetitle', 'auth_tan'));
    }
}