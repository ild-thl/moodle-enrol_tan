<?php
defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => 'auth_tan\task\cleanup_task',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '*', // Hourly cleanup of expired confirmations and rate buckets.
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ]
];