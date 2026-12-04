<?php
namespace enrol_tan\task;
defined('MOODLE_INTERNAL') || die();
class cleanup_task extends \core\task\scheduled_task {
    public function get_name() { return get_string('classroom_cleanup', 'enrol_tan'); }
    public function execute() {
        global $DB;
        $rows = $DB->get_records_select('enrol_tan_classroom', 'expires < ?', [time() - 7 * DAYSECS]);
        foreach ($rows as $room) {
            $lock = \enrol_tan\local\classroom::lock((int)$room->courseid);
            try {
                $transaction = $DB->start_delegated_transaction();
                $DB->delete_records('enrol_tan_classmember', ['classroomid' => $room->id]);
                $DB->delete_records('enrol_tan_classroom', ['id' => $room->id]);
                $transaction->allow_commit();
            } finally { $lock->release(); }
        }
    }
}
