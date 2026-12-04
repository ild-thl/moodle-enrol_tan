<?php
namespace auth_tan;
defined('MOODLE_INTERNAL') || die();
/** @covers \auth_tan\local\progress_checker */
final class progress_checker_test extends \advanced_testcase {
    public function test_completion_threshold(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('progress_threshold', 2, 'auth_tan');
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $a = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'completion' => 1]);
        $b = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'completion' => 1]);
        $this->assertSame('unused', \auth_tan\local\progress_checker::classify($user->id));
        foreach ([$a, $b] as $i => $module) {
            $DB->insert_record('course_modules_completion', (object)['coursemoduleid' => $module->cmid, 'userid' => $user->id,
                'completionstate' => 1, 'viewed' => 0, 'timemodified' => time()]);
            $this->assertSame($i ? 'progress' : 'started', \auth_tan\local\progress_checker::classify($user->id));
        }
    }
}
