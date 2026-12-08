<?php
defined('MOODLE_INTERNAL') || die();
$capabilities = [
    'enrol/tan:classroom' => ['captype' => 'write', 'contextlevel' => CONTEXT_COURSE, 'riskbitmask' => RISK_SPAM,
        'archetypes' => ['manager' => CAP_ALLOW, 'editingteacher' => CAP_ALLOW]],
    'enrol/tan:config' => ['captype' => 'write', 'contextlevel' => CONTEXT_COURSE,
        'riskbitmask' => RISK_CONFIG, 'archetypes' => ['manager' => CAP_ALLOW]],
    'enrol/tan:manage' => ['captype' => 'write', 'contextlevel' => CONTEXT_COURSE,
        'archetypes' => ['manager' => CAP_ALLOW, 'editingteacher' => CAP_ALLOW]],
    'enrol/tan:unenrol' => ['captype' => 'write', 'contextlevel' => CONTEXT_COURSE,
        'archetypes' => ['manager' => CAP_ALLOW, 'editingteacher' => CAP_ALLOW]],
];
