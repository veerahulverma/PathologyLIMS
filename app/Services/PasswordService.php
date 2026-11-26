<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;
use App\Services\Notifications\NotificationService;

/** Password policy, reset tokens (email, staff) and OTP (SMS, patients). Only hashes are stored. */
final class PasswordService
{
    public function __construct(private ?Database $db = null)
    {
        $this->db ??= Database::instance();
    }

    public static function assertStrong(string $password): void
    {
        $min = Settings::int('password_min_length', 8);
        if (mb_strlen($password) < $min || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new ValidationException("Password must be at least {$min} characters and contain letters and numbers.");
        }
        if (mb_strlen($password) > 128) {
            throw new ValidationException('Password is too long.');
        }
    }

    public function change(int $userId, string $current, string $new, string $confirm, bool $requireCurrent = true): void
    {
        $user = $this->db->fetch('SELECT * FROM users WHERE id = ?', [$userId]);
        if (!$user) {
            throw new ValidationException('User not found.');
        }
        if ($requireCurrent && !password_verify($current, $user['password_hash'])) {
            throw new ValidationException('Your current password is incorrect.');
        }
        if ($new !== $confirm) {
            throw new ValidationException('The new passwords do not match.');
        }
        if (password_verify($new, $user['password_hash'])) {
            throw new ValidationException('The new password must be different from the current one.');
        }
        self::assertStrong($new);
        $this->db->update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'must_change_password' => 0, 'password_changed_at' => date('Y-m-d H:i:s')],
            'id = :id', ['id' => $userId]);
        AuditService::log('auth.password_changed', 'user', $userId, 'Password changed', null, null, $userId);
    }

    /** Always behaves the same whether or not the email exists (no account enumeration). */
    public function requestStaffReset(string $email, string $ip): void
    {
        $user = $this->db->fetch("SELECT u.* FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ? AND r.slug <> 'patient' AND u.is_active = 1", [mb_strtolower(trim($email))]);
        if (!$user) {
            return;
        }
        $recent = (int) $this->db->value('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)', [$user['id']]);
        if ($recent >= 3) {
            return;
        }
        $token = Crypto::randomToken(32);
        $this->db->insert('password_resets', ['user_id' => $user['id'], 'token_hash' => Crypto::hashToken($token), 'expires_at' => date('Y-m-d H:i:s', time() + 3600), 'ip_address' => $ip]);
        (new NotificationService($this->db))->sendPasswordReset($user, url('/reset-password/' . $token));
        AuditService::log('auth.reset_requested', 'user', (int) $user['id'], 'Password reset requested', null, null, (int) $user['id']);
    }

    public function findResetToken(string $token): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{20,128}$/', $token)) {
            return null;
        }
        return $this->db->fetch('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()', [Crypto::hashToken($token)]);
    }

    public function resetWithToken(string $token, string $new, string $confirm): void
    {
        $row = $this->findResetToken($token);
        if (!$row) {
            throw new ValidationException('This password reset link is invalid or has expired.');
        }
        $this->db->transaction(function () use ($row, $new, $confirm) {
            $affected = $this->db->query('UPDATE password_resets SET used_at = NOW() WHERE id = ? AND used_at IS NULL', [$row['id']])->rowCount();
            if ($affected !== 1) {
                throw new ValidationException('This password reset link has already been used.');
            }
            $this->change((int) $row['user_id'], '', $new, $confirm, false);
            $this->db->query('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$row['user_id']]);
            $this->db->query('UPDATE users SET locked_until = NULL WHERE id = ?', [$row['user_id']]);
        });
    }

    // --------------------------------------------------------------- OTP
    /** Sends a 6-digit OTP to the patient's registered mobile. Returns user id (or null if not found). */
    public function sendPatientOtp(string $identifier): ?int
    {
        $accounts = \App\Core\Auth::findPatientAccounts($identifier);
        if (count($accounts) !== 1 || !(int) $accounts[0]['is_active']) {
            return null;
        }
        $u = $accounts[0];
        $recent = (int) $this->db->value("SELECT COUNT(*) FROM otp_codes WHERE user_id = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)", [$u['id']]);
        if ($recent >= 3) {
            throw new ValidationException('Too many OTP requests. Please wait 15 minutes and try again.');
        }
        $otp = (string) random_int(100000, 999999);
        $this->db->query("UPDATE otp_codes SET used_at = NOW() WHERE user_id = ? AND purpose = 'portal_reset' AND used_at IS NULL", [$u['id']]);
        $this->db->insert('otp_codes', ['user_id' => $u['id'], 'purpose' => 'portal_reset', 'code_hash' => hash('sha256', $u['id'] . '|' . $otp), 'expires_at' => date('Y-m-d H:i:s', time() + 600)]);
        (new NotificationService($this->db))->sendOtp((int) $u['id'], (string) $u['mobile'], $otp, (int) $u['patient_id']);
        return (int) $u['id'];
    }

    public function verifyOtpAndReset(int $userId, string $otp, string $new, string $confirm): void
    {
        $row = $this->db->fetch("SELECT * FROM otp_codes WHERE user_id = ? AND purpose = 'portal_reset' AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1", [$userId]);
        if (!$row || (int) $row['attempts'] >= 5) {
            throw new ValidationException('The OTP has expired. Please request a new one.');
        }
        if (!hash_equals($row['code_hash'], hash('sha256', $userId . '|' . preg_replace('/\D/', '', $otp)))) {
            $this->db->query('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?', [$row['id']]);
            throw new ValidationException('Incorrect OTP.');
        }
        $this->db->transaction(function () use ($row, $userId, $new, $confirm) {
            $this->db->query('UPDATE otp_codes SET used_at = NOW() WHERE id = ?', [$row['id']]);
            $this->change($userId, '', $new, $confirm, false);
        });
    }
}
