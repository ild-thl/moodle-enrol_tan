<?php
namespace auth_tan;
defined('MOODLE_INTERNAL') || die();
/** @covers \auth_tan\local\account_manager */
final class account_manager_test extends \advanced_testcase {
    public function test_conversion_does_not_modify_enrolments(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('auth', 'email,tan');
        set_config('enrol_plugins_enabled', 'manual,self,tan');
        $user = $this->getDataGenerator()->create_user(['auth' => 'tan']);
        $course = $this->getDataGenerator()->create_course();
        $plugin = enrol_get_plugin('tan');
        $role = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $id = $plugin->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED, 'roleid' => $role->id]);
        $this->assertTrue($plugin->enrol_tan_user($course->id, $user->id));
        $before = $DB->get_record('user_enrolments', ['enrolid' => $id, 'userid' => $user->id], '*', MUST_EXIST);
        $tan = \auth_tan\local\tan_manager::issue();
        $DB->insert_record('auth_tan_sessions', (object)['userid' => $user->id, 'tanhash' => hash('sha256', $tan), 'ip' => '', 'timecreated' => time()]);
        $token = bin2hex(random_bytes(32));
        $DB->insert_record('auth_tan_pending', (object)['userid' => $user->id, 'tokenhash' => hash('sha256', $token),
            'payload' => json_encode(['email' => 'conversion@example.org', 'username' => 'converted_user', 'firstname' => 'Converted', 'lastname' => 'User']),
            'expires' => time() + HOURSECS]);
        \auth_tan\local\account_manager::confirm($user->id, $token, 'StrongPassword!123');
        $this->assertSame('email', $DB->get_field('user', 'auth', ['id' => $user->id]));
        $this->assertEquals($before, $DB->get_record('user_enrolments', ['id' => $before->id]));
        $this->assertFalse($DB->record_exists('auth_tan_sessions', ['userid' => $user->id]));
        $this->assertFalse(\auth_tan\local\account_manager::pending($user->id, $token));
    }
}
