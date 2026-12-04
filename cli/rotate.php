<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
[$options, $unknown] = cli_get_params(['userid' => 0, 'help' => false], ['h' => 'help']);
if ($options['help'] || !$options['userid'] || $unknown) {
    cli_writeln('Usage: php auth/tan/cli/rotate.php --userid=123');
    exit($options['help'] ? 0 : 1);
}
$userid = (int)$options['userid'];
$tan = \auth_tan\local\tan_manager::rotate($userid);
\core\session\manager::kill_user_sessions($userid);
cli_writeln($tan);
