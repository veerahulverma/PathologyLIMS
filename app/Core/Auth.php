<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\AuditService;
use App\Services\Settings;

/**
 * Authentication for two isolated guards:
 *   staff   -> session key 'staff_uid'   (all roles except patient)
 *   patient -> session key 'patient_uid' (role = patient, linked to one patient record)
 * Includes brute-force protection based on login_logs (per identifier and per IP).
 */
final class Auth
{
    private static ?array $staff = null;
    private static ?array $patientUser = null;
    private static array $permCache = [];

    // -------------------------------------------------------------- staff
    public static function attemptStaff(string $email, string $password, string $ip, string $ua): array
    {
        $email = mb_strtolower(trim($email));
        if (self::tooManyAttempts($email, $ip)) {
            self::logLogin(null, 'staff', $email, $ip, $ua, false, 'rate_limited');
            return ['ok' => false, 'message' => 'Too many failed attempts. Please try again after ' . Settings::int('login_lockout_minutes', 15) . ' minutes.'];
        }
        $user = Database::instance()->fetch(
            'SELECT u.*, r.slug AS role_slug FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ? AND r.slug <> ? LIMIT 1',
            [$email, 'patient']
        );
        // Constant-ish time: always run a hash verification
        $hash = $user['password_hash'] ?? '$2y$10$NewefVUV6scQTmgL7WRohugNsWR43LU73.arpMgM2dOeFoK2ah0ly';
        $valid = password_verify($password, $hash);
        if (!$user || !$valid) {
            self::logLogin($user['id'] ?? null, 'staff', $email, $ip, $ua, false, 'invalid_credentials');
            return ['ok' => false, 'message' => 'Invalid email or password.'];
        }
        if (!(int) $user['is_active']) {
            self::logLogin((int) $user['id'], 'staff', $email, $ip, $ua, false, 'inactive');
            return ['ok' => false, 'message' => 'Your account is deactivated. Contact the administrator.'];
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Database::instance()->update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = :id', ['id' => $user['id']]);
        }
        self::loginStaff((int) $user['id'], $ip);
        self::logLogin((int) $user['id'], 'staff', $email, $ip, $ua, true, null);
        AuditService::log('auth.login', 'user', (int) $user['id'], 'Staff login');
        return ['ok' => true, 'user' => $user];
    }

    public static function loginStaff(int $userId, string $ip = ''): void
    {
        Session::regenerate();
        Session::set('staff_uid', $userId);
        Session::set('_last_activity', time());
        Session::forget('_csrf');
        Database::instance()->update('users', ['last_login_at' => date('Y-m-d H:i:s'), 'last_login_ip' => $ip ?: null], 'id = :id', ['id' => $userId]);
        self::$staff = null;
    }

    public static function user(): ?array
    {
        if (self::$staff !== null) {
            return self::$staff;
        }
        $id = Session::get('staff_uid');
        if (!$id) {
            return null;
        }
        $user = Database::instance()->fetch(
            'SELECT u.id, u.name, u.email, u.mobile, u.role_id, u.is_active, u.must_change_password, u.designation, u.qualification,
                    u.registration_no, u.signature_path, u.last_login_at, r.slug AS role_slug, r.name AS role_name
             FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? LIMIT 1',
            [(int) $id]
        );
        if (!$user || !(int) $user['is_active'] || $user['role_slug'] === 'patient') {
            Session::forget('staff_uid');
            return null;
        }
        return self::$staff = $user;
    }

    public static function id(): ?int
    {
        return isset(self::user()['id']) ? (int) self::user()['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isSuperAdmin(): bool
    {
        return (self::user()['role_slug'] ?? '') === 'super_admin';
    }

    public static function permissions(?int $userId = null): array
    {
        $user = $userId ? Database::instance()->fetch('SELECT u.role_id, r.slug FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?', [$userId]) : self::user();
        if (!$user) {
            return [];
        }
        $roleId = (int) $user['role_id'];
        if (!isset(self::$permCache[$roleId])) {
            self::$permCache[$roleId] = Database::instance()->column(
                'SELECT p.slug FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?',
                [$roleId]
            );
        }
        return self::$permCache[$roleId];
    }

    /** Permission check. Super admin always passes. Accepts "a|b" meaning any-of. */
    public static function can(string $permission): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        if ($user['role_slug'] === 'super_admin') {
            return true;
        }
        $perms = self::permissions();
        foreach (explode('|', $permission) as $p) {
            if (in_array($p, $perms, true)) {
                return true;
            }
        }
        return false;
    }

    public static function userCan(int $userId, string $permission): bool
    {
        $role = Database::instance()->value('SELECT r.slug FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?', [$userId]);
        if ($role === 'super_admin') {
            return true;
        }
        return in_array($permission, self::permissions($userId), true);
    }

    public static function logout(): void
    {
        if ($id = self::id()) {
            AuditService::log('auth.logout', 'user', $id, 'Staff logout');
        }
        Session::forget('staff_uid');
        self::$staff = null;
        if (!Session::get('patient_uid')) {
            Session::destroy();
        } else {
            Session::regenerate();
        }
    }

    // ------------------------------------------------------------ patient
    /** Patient login by mobile number or patient ID + password. */
    public static function attemptPatient(string $identifier, string $password, string $ip, string $ua): array
    {
        $identifier = trim($identifier);
        $key = mb_strtolower($identifier);
        if (self::tooManyAttempts($key, $ip)) {
            self::logLogin(null, 'patient', $key, $ip, $ua, false, 'rate_limited');
            return ['ok' => false, 'message' => 'Too many failed attempts. Please try again later.'];
        }
        $accounts = self::findPatientAccounts($identifier);
        if (count($accounts) > 1) {
            // Several family members share the mobile number: require the unique Patient ID.
            $match = array_values(array_filter($accounts, fn ($a) => password_verify($password, $a['password_hash'])));
            if (count($match) !== 1) {
                self::logLogin(null, 'patient', $key, $ip, $ua, false, 'ambiguous_mobile');
                return ['ok' => false, 'message' => 'Multiple patients are registered with this mobile number. Please log in with your Patient ID.'];
            }
            $user = $match[0];
            $valid = true;
        } else {
            $user = $accounts[0] ?? null;
            $valid = password_verify($password, $user['password_hash'] ?? '$2y$10$NewefVUV6scQTmgL7WRohugNsWR43LU73.arpMgM2dOeFoK2ah0ly');
        }
        if (!$user || !$valid) {
            self::logLogin($user['id'] ?? null, 'patient', $key, $ip, $ua, false, 'invalid_credentials');
            return ['ok' => false, 'message' => 'Invalid mobile number / Patient ID or password.'];
        }
        if (!(int) $user['is_active'] || $user['archived_at'] !== null) {
            self::logLogin((int) $user['id'], 'patient', $key, $ip, $ua, false, 'inactive');
            return ['ok' => false, 'message' => 'Portal access is disabled for this account. Please contact the laboratory.'];
        }
        Session::regenerate();
        Session::set('patient_uid', (int) $user['id']);
        Session::set('_last_activity', time());
        Session::forget('_csrf');
        Database::instance()->update('users', ['last_login_at' => date('Y-m-d H:i:s'), 'last_login_ip' => $ip], 'id = :id', ['id' => $user['id']]);
        self::logLogin((int) $user['id'], 'patient', $key, $ip, $ua, true, null);
        self::$patientUser = null;
        return ['ok' => true, 'user' => $user];
    }

    public static function findPatientAccounts(string $identifier): array
    {
        $mobile = preg_replace('/\D/', '', $identifier);
        return Database::instance()->fetchAll(
            "SELECT u.*, p.archived_at, p.patient_code FROM users u
             JOIN roles r ON r.id = u.role_id AND r.slug = 'patient'
             JOIN patients p ON p.id = u.patient_id
             WHERE p.patient_code = ? OR (? <> '' AND (u.mobile = ? OR RIGHT(u.mobile, 10) = RIGHT(?, 10)))",
            [strtoupper($identifier), $mobile, $mobile, $mobile]
        );
    }

    public static function patientUser(): ?array
    {
        if (self::$patientUser !== null) {
            return self::$patientUser;
        }
        $id = Session::get('patient_uid');
        if (!$id) {
            return null;
        }
        $u = Database::instance()->fetch(
            "SELECT u.id, u.patient_id, u.name, u.mobile, u.is_active, u.must_change_password, p.patient_code, p.archived_at
             FROM users u JOIN roles r ON r.id=u.role_id AND r.slug='patient' JOIN patients p ON p.id=u.patient_id WHERE u.id = ?",
            [(int) $id]
        );
        if (!$u || !(int) $u['is_active'] || $u['archived_at'] !== null) {
            Session::forget('patient_uid');
            return null;
        }
        return self::$patientUser = $u;
    }

    public static function patientLogout(): void
    {
        Session::forget('patient_uid');
        self::$patientUser = null;
        if (!Session::get('staff_uid')) {
            Session::destroy();
        }
    }

    // ------------------------------------------------------------ helpers
    public static function tooManyAttempts(string $identifier, string $ip): bool
    {
        $max = Settings::int('login_max_attempts', 5);
        $minutes = Settings::int('login_lockout_minutes', 15);
        $since = date('Y-m-d H:i:s', time() - $minutes * 60);
        $db = Database::instance();
        $byId = (int) $db->value('SELECT COUNT(*) FROM login_logs WHERE identifier = ? AND success = 0 AND created_at >= ?', [$identifier, $since]);
        $byIp = (int) $db->value('SELECT COUNT(*) FROM login_logs WHERE ip_address = ? AND success = 0 AND created_at >= ?', [$ip, $since]);
        return $byId >= $max || $byIp >= $max * 4;
    }

    public static function logLogin(?int $userId, string $guard, string $identifier, string $ip, string $ua, bool $success, ?string $reason): void
    {
        Database::instance()->insert('login_logs', [
            'user_id'        => $userId,
            'guard'          => $guard,
            'identifier'     => mb_substr($identifier, 0, 190),
            'ip_address'     => $ip,
            'user_agent'     => mb_substr($ua, 0, 255),
            'success'        => $success ? 1 : 0,
            'failure_reason' => $reason,
        ]);
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function flush(): void
    {
        self::$staff = null;
        self::$patientUser = null;
        self::$permCache = [];
    }
}
