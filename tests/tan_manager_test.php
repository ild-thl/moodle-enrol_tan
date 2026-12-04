<?php
namespace auth_tan;
defined('MOODLE_INTERNAL') || die();
/** @covers \auth_tan\local\tan_manager */
final class tan_manager_test extends \advanced_testcase {
    public function test_tan_format_and_entropy_length(): void {
        $tan = local\tan_manager::issue();
        $this->assertMatchesRegularExpression('/^TM-(?:[A-F0-9]{4}-){5}[A-F0-9]{4}$/D', $tan);
        $this->assertSame($tan, local\tan_manager::normalise(strtolower($tan)));
        $this->assertSame('', local\tan_manager::normalise('TM-A7F29B'));
        $this->assertSame(64, strlen(local\tan_manager::hash($tan)));
    }
    public function test_distinct_tans(): void {
        $values = [];
        for ($i = 0; $i < 100; $i++) { $values[] = local\tan_manager::issue(); }
        $this->assertCount(100, array_unique($values));
    }
}
