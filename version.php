<?php
defined('MOODLE_INTERNAL') || die();

$plugin->component = 'auth_tan';
$plugin->version = 2026120301; // Erhöhte Version für Task-Registrierung
$plugin->requires = 2024042200; // Moodle 4.4+
$plugin->maturity = MATURITY_BETA;
$plugin->release = '2.1-beta';
$plugin->dependencies = ['enrol_tan' => 2026120301];
