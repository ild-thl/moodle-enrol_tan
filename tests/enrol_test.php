<?php
namespace enrol_tan;
defined('MOODLE_INTERNAL') || die();
/** @covers \enrol_tan_plugin */
final class enrol_test extends \advanced_testcase {
    public function test_classroom_capacity_and_duplicate(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $a = $this->getDataGenerator()->create_user();
        $b = $this->getDataGenerator()->create_user();
        $id = $DB->insert_record('enrol_tan_classroom', (object)['courseid' => $course->id, 'name' => 'Test',
            'token' => bin2hex(random_bytes(32)), 'capacity' => 1, 'expires' => time()+3600, 'closed' => 0]);
        $row = $DB->get_record('enrol_tan_classroom', ['id' => $id]);
        $lock = \enrol_tan\local\classroom::lock($course->id);
        try {
            $this->assertTrue(\enrol_tan\local\classroom::admit($row, $a->id));
            $this->assertTrue(\enrol_tan\local\classroom::admit($row, $a->id));
            $this->assertFalse(\enrol_tan\local\classroom::admit($row, $b->id));
            $this->assertEquals(1, \enrol_tan\local\classroom::count($id));
        } finally { $lock->release(); }
    }
    public function test_suspended_enrolment_is_not_reactivated(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enrol_plugins_enabled', 'manual,self,tan');
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user(['auth' => 'tan']);
        $role = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $tan = enrol_get_plugin('tan');
        $id = $tan->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED, 'roleid' => $role->id]);
        $instance = $DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST);
        $tan->enrol_user($instance, $user->id, $role->id, time(), 0, ENROL_USER_SUSPENDED);
        $this->assertFalse($tan->enrol_tan_user($course->id, $user->id));
    }
}
