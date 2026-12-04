<?php
namespace auth_tan\local;
defined('MOODLE_INTERNAL') || die();
class rate_limiter {
    private static function secret(): string {
        $secret = get_config('auth_tan', 'ratesecret');
        if (!$secret) {
            $lock = \core\lock\lock_config::get_lock_factory('auth_tan')->get_lock('rate_secret', 5);
            if (!$lock) { throw new \moodle_exception('busy', 'auth_tan'); }
            try {
                $secret = get_config('auth_tan', 'ratesecret');
                if (!$secret) { $secret = bin2hex(random_bytes(32)); set_config('ratesecret', $secret, 'auth_tan'); }
            } finally { $lock->release(); }
        }
        return $secret;
    }
    private static function bucket(string $action): string {
        return hash_hmac('sha256', $action . ':' . ($action === 'globalgenerate' ? 'all' : getremoteaddr()), self::secret());
    }
    private static function limit(string $action): array {
        if ($action === 'globalgenerate') { return [max(1, (int)(get_config('auth_tan', 'global_generate_limit') ?: 300)), 900]; }
        $key = $action === 'upgrade' ? 'generate' : $action;
        return [max(1, (int)(get_config('auth_tan', $key . '_max_attempts') ?: ($action === 'login' ? 10 : 3))),
            min(DAYSECS, max(1, (int)(get_config('auth_tan', $key . '_window_seconds') ?: 900)))];
    }
    private static function permitted(string $action): bool {
        global $DB;
        [$limit, $window] = self::limit($action);
        return $DB->count_records_select('auth_tan_attempts', 'bucket = ? AND timecreated > ?', [self::bucket($action), time() - $window]) < $limit;
    }
    private static function record(string $action): void {
        global $DB;
        $DB->insert_record('auth_tan_attempts', (object)['bucket' => self::bucket($action), 'timecreated' => time()]);
    }
    public static function login_lock() {
        $lock = \core\lock\lock_config::get_lock_factory('auth_tan')->get_lock('rate_' . self::bucket('login'), 15);
        if (!$lock) { throw new \moodle_exception('busy', 'auth_tan'); }
        return $lock;
    }
    public static function login_permitted(): bool {
        global $SESSION;
        $SESSION->auth_tan_failures = array_values(array_filter($SESSION->auth_tan_failures ?? [], fn($t) => $t > time() - 300));
        return count($SESSION->auth_tan_failures) < 5 && self::permitted('login');
    }
    public static function login_failure(): void {
        global $SESSION;
        $SESSION->auth_tan_failures[] = time();
        self::record('login');
    }
    public static function allow(string $action): bool {
        if (!in_array($action, ['generate', 'upgrade', 'globalgenerate'], true)) { throw new \coding_exception('Invalid action'); }
        $lock = \core\lock\lock_config::get_lock_factory('auth_tan')->get_lock('rate_' . self::bucket($action), 5);
        if (!$lock) { return false; }
        try {
            if (!self::permitted($action)) { return false; }
            self::record($action);
            return true;
        } finally { $lock->release(); }
    }
}
