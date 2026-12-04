<?php
defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir.'/authlib.php');

class auth_plugin_tan extends auth_plugin_base {

    public function __construct() {
        $this->authtype = 'tan';
    }

    public function user_login($username, $password) {
        return false; // Kein Standard-Passwortlogin
    }
}