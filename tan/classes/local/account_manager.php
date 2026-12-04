<?php
namespace auth_tan\local;
defined('MOODLE_INTERNAL') || die();
class account_manager {
    public static function available(): bool {
        return is_enabled_auth('tan') && is_enabled_auth('email');
    }
    public static function validate(array $data, int $userid): void {
        global $DB, $CFG;
        if (!validate_email($data['email']) || \core_text::strlen($data['email']) > 100 ||
            empty($data['username']) || \core_text::strlen($data['username']) > 100 ||
            clean_param($data['username'], PARAM_USERNAME) !== $data['username'] ||
            trim($data['firstname']) === '' || trim($data['lastname']) === '' ||
            \core_text::strlen($data['firstname']) > 100 || \core_text::strlen($data['lastname']) > 100) {
            throw new \moodle_exception('invaliddetails', 'auth_tan');
        }
        if (email_is_not_allowed($data['email'])) { throw new \moodle_exception('invaliddetails', 'auth_tan'); }
        if (empty($CFG->allowaccountssameemail) && $DB->record_exists_select('user',
                'LOWER(email) = ? AND id <> ? AND deleted = 0', [$data['email'], $userid])) {
            throw new \moodle_exception('upgradeemailexists', 'auth_tan');
        }
        if ($DB->record_exists_select('user', 'username = ? AND mnethostid = ? AND id <> ?',
                [$data['username'], $CFG->mnet_localhost_id, $userid])) {
            throw new \moodle_exception('upgradeusernameexists', 'auth_tan');
        }
    }
    public static function prepare(\stdClass $form, int $userid): bool {
        global $DB, $CFG, $SESSION;
        if (!self::available()) { throw new \moodle_exception('disabled', 'auth_tan'); }
        $lock = tan_manager::lock($userid);
        try {
            $user = $DB->get_record('user', ['id' => $userid, 'auth' => 'tan', 'deleted' => 0, 'suspended' => 0], '*', MUST_EXIST);
            $data = ['email' => \core_text::strtolower(trim($form->email)),
                'username' => \core_text::strtolower(!empty($form->emailasusername) ? trim($form->email) : $form->customusername),
                'firstname' => trim($form->firstname), 'lastname' => trim($form->lastname)];
            self::validate($data, $userid);
            $data['courseid'] = (int)($SESSION->auth_tan_courseid ?? 0);
            $token = bin2hex(random_bytes(32));
            $DB->delete_records('auth_tan_pending', ['userid' => $userid]);
            $id = $DB->insert_record('auth_tan_pending', (object)['userid' => $userid,
                'tokenhash' => hash('sha256', $token), 'payload' => json_encode($data, JSON_THROW_ON_ERROR), 'expires' => time() + DAYSECS]);
            $recipient = clone $user;
            $recipient->email = $data['email'];
            $recipient->firstname = $data['firstname'];
            $recipient->lastname = $data['lastname'];
            $recipient->emailstop = 0;
            $url = new \moodle_url('/auth/tan/confirm.php', ['token' => $token]);
            $sent = email_to_user($recipient, \core_user::get_noreply_user(), get_string('upgradetitle', 'auth_tan'),
                get_string('confirmationbody', 'auth_tan', $url->out(false)));
            if (!$sent) { $DB->delete_records('auth_tan_pending', ['id' => $id]); }
            return $sent;
        } finally { $lock->release(); }
    }
    public static function pending(int $userid, string $token) {
        global $DB;
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) { return false; }
        $row = $DB->get_record('auth_tan_pending', ['userid' => $userid]);
        return $row && $row->expires > time() && hash_equals($row->tokenhash, hash('sha256', $token)) ? $row : false;
    }
    public static function confirm(int $userid, string $token, string $password): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/user/lib.php');
        if (!self::available()) { throw new \moodle_exception('disabled', 'auth_tan'); }
        $lock = tan_manager::lock($userid);
        $identitylock = \core\lock\lock_config::get_lock_factory('auth_tan')->get_lock('identity_conversion', 10);
        if (!$identitylock) { $lock->release(); throw new \moodle_exception('busy', 'auth_tan'); }
        try {
            $row = self::pending($userid, $token);
            if (!$row) { throw new \moodle_exception('invalidconfirmation', 'auth_tan'); }
            $user = $DB->get_record('user', ['id' => $userid, 'auth' => 'tan', 'deleted' => 0, 'suspended' => 0], '*', MUST_EXIST);
            $data = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
            self::validate($data, $userid);
            $error = '';
            if ($password === '' || !check_password_policy($password, $error)) {
                throw new \moodle_exception('upgradeinvalidpassword', 'auth_tan');
            }
            $transaction = $DB->start_delegated_transaction();
            try {
                $update = (object)['id' => $userid, 'username' => $data['username'], 'firstname' => $data['firstname'],
                    'lastname' => $data['lastname'], 'email' => $data['email'], 'auth' => 'email', 'confirmed' => 1, 'secret' => '', 'emailstop' => 0];
                user_update_user($update, false, false);
                $updated = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
                if (!update_internal_user_password($updated, $password)) { throw new \moodle_exception('upgradeinvalidpassword', 'auth_tan'); }
                $DB->delete_records('auth_tan_pending', ['userid' => $userid]);
                $DB->delete_records('auth_tan_sessions', ['userid' => $userid]);
                $transaction->allow_commit();
            } catch (\Throwable $e) { $transaction->rollback($e); }
            \core\event\user_updated::create_from_userid($userid)->trigger();
        } finally { $identitylock->release(); $lock->release(); }
    }
}
