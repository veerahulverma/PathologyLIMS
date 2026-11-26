<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Secure one-time report download links.
 *  - 256-bit random token from random_bytes(); only its SHA-256 hash is stored
 *  - expires automatically (configurable hours), single use, revocable
 *  - consumed atomically with a conditional UPDATE (no race / double use)
 *  - every attempt is written to report_access_logs
 */
final class DownloadTokenService
{
    public function __construct(private ?Database $db = null)
    {
        $this->db ??= Database::instance();
    }

    /** @return array{token:string,id:int,expires_at:string,url:string} */
    public function create(int $reportId, ?string $channel = null, ?int $userId = null, ?int $ttlHours = null): array
    {
        $status = $this->db->value('SELECT status FROM reports WHERE id = ?', [$reportId]);
        if ($status !== 'finalized') {
            throw new \App\Core\ValidationException('Download links can only be created for finalized reports.');
        }
        $ttl = $ttlHours ?? Settings::int('link_expiry_hours', 72);
        $ttl = max(1, min(24 * 30, $ttl));
        $token = Crypto::randomToken(32);
        $expires = date('Y-m-d H:i:s', time() + $ttl * 3600);
        $id = $this->db->insert('download_tokens', [
            'report_id'  => $reportId,
            'token_hash' => Crypto::hashToken($token),
            'channel'    => $channel,
            'expires_at' => $expires,
            'created_by' => $userId,
        ]);
        return ['token' => $token, 'id' => $id, 'expires_at' => $expires, 'url' => url('/r/' . $token)];
    }

    /**
     * Look up a token without consuming it.
     * @return array{ok:bool, reason?:string, token?:array}
     */
    public function inspect(string $token): array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{20,128}$/', $token)) {
            return ['ok' => false, 'reason' => 'invalid'];
        }
        $row = $this->db->fetch(
            'SELECT t.*, r.status AS report_status, r.report_number, r.patient_id, p.mobile, p.whatsapp
             FROM download_tokens t JOIN reports r ON r.id = t.report_id JOIN patients p ON p.id = r.patient_id
             WHERE t.token_hash = ?',
            [Crypto::hashToken($token)]
        );
        if (!$row) {
            return ['ok' => false, 'reason' => 'invalid'];
        }
        if ($row['revoked_at'] !== null) {
            return ['ok' => false, 'reason' => 'revoked', 'token' => $row];
        }
        if ($row['used_at'] !== null) {
            return ['ok' => false, 'reason' => 'used', 'token' => $row];
        }
        if (strtotime($row['expires_at']) <= time()) {
            return ['ok' => false, 'reason' => 'expired', 'token' => $row];
        }
        if ($row['report_status'] !== 'finalized') {
            return ['ok' => false, 'reason' => 'unavailable', 'token' => $row];
        }
        return ['ok' => true, 'token' => $row];
    }

    /**
     * Optional second factor: last 4 digits of the registered mobile number.
     * 5 wrong answers revoke the link.
     */
    public function checkVerification(array $tokenRow, string $answer): bool
    {
        $digits = preg_replace('/\D/', '', (string) $tokenRow['mobile']);
        $ok = strlen($digits) >= 4 && hash_equals(substr($digits, -4), preg_replace('/\D/', '', $answer));
        if (!$ok) {
            $this->db->query('UPDATE download_tokens SET failed_checks = failed_checks + 1,
                revoked_at = IF(failed_checks + 1 >= 5, NOW(), revoked_at) WHERE id = ?', [(int) $tokenRow['id']]);
        }
        return $ok;
    }

    /** Atomically mark the token used. Returns the report id or null when it cannot be consumed. */
    public function consume(string $token, string $ip): ?int
    {
        $hash = Crypto::hashToken($token);
        $affected = $this->db->query(
            "UPDATE download_tokens t JOIN reports r ON r.id = t.report_id
             SET t.used_at = NOW(), t.used_ip = ?
             WHERE t.token_hash = ? AND t.used_at IS NULL AND t.revoked_at IS NULL AND t.expires_at > NOW() AND r.status = 'finalized'",
            [$ip, $hash]
        )->rowCount();
        if ($affected !== 1) {
            return null;
        }
        return (int) $this->db->value('SELECT report_id FROM download_tokens WHERE token_hash = ?', [$hash]);
    }

    public function revokeForReport(int $reportId): int
    {
        return $this->db->query('UPDATE download_tokens SET revoked_at = NOW() WHERE report_id = ? AND used_at IS NULL AND revoked_at IS NULL', [$reportId])->rowCount();
    }

    public function revoke(int $tokenId): void
    {
        $this->db->query('UPDATE download_tokens SET revoked_at = NOW() WHERE id = ? AND used_at IS NULL', [$tokenId]);
    }

    public static function logAccess(?int $reportId, ?int $tokenId, ?int $userId, string $type, bool $success, ?string $reason, string $ip, string $ua): void
    {
        Database::instance()->insert('report_access_logs', [
            'report_id'   => $reportId,
            'token_id'    => $tokenId,
            'user_id'     => $userId,
            'access_type' => $type,
            'success'     => $success ? 1 : 0,
            'reason'      => $reason,
            'ip_address'  => $ip,
            'user_agent'  => mb_substr($ua, 0, 255),
        ]);
    }

    public function purgeExpired(int $olderThanDays = 30): int
    {
        return $this->db->query('DELETE FROM download_tokens WHERE expires_at < (NOW() - INTERVAL ? DAY)', [$olderThanDays])->rowCount();
    }
}
