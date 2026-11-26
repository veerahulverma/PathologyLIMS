<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

/** Append-only audit trail. Never stores passwords or secrets. */
final class AuditService
{
    private const REDACT = ['password', 'password_hash', 'token', 'token_hash', 'smtp_password', 'wa_access_token', 'sms_api_key',
                            'sms_api_secret', 'wa_app_secret', 'wa_webhook_verify_token', 'code_hash'];

    public static function log(string $action, ?string $entityType = null, int|string|null $entityId = null, ?string $description = null,
                               ?array $old = null, ?array $new = null, ?int $userId = null): void
    {
        try {
            $uid = $userId ?? Auth::id() ?? (isset($_SESSION['patient_uid']) ? (int) $_SESSION['patient_uid'] : null);
            Database::instance()->insert('audit_logs', [
                'user_id'     => $uid,
                'action'      => mb_substr($action, 0, 80),
                'entity_type' => $entityType,
                'entity_id'   => $entityId !== null ? (int) $entityId : null,
                'description' => $description !== null ? mb_substr($description, 0, 500) : null,
                'old_values'  => $old !== null ? json_encode(self::redact($old), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null,
                'new_values'  => $new !== null ? json_encode(self::redact($new), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null,
                'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? (PHP_SAPI === 'cli' ? 'cli' : null),
                'user_agent'  => isset($_SERVER['HTTP_USER_AGENT']) ? mb_substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
            ]);
        } catch (\Throwable $e) {
            \App\Core\Logger::error('Audit log failed: ' . $e->getMessage());
        }
    }

    /** Return only the keys whose values changed between two rows: [old, new]. */
    public static function diff(array $old, array $new): array
    {
        $o = [];
        $n = [];
        foreach ($new as $k => $v) {
            if (array_key_exists($k, $old) && (string) $old[$k] !== (string) $v) {
                $o[$k] = $old[$k];
                $n[$k] = $v;
            }
        }
        return [$o, $n];
    }

    private static function redact(array $data): array
    {
        foreach ($data as $k => $v) {
            if (in_array((string) $k, self::REDACT, true)) {
                $data[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $data[$k] = self::redact($v);
            }
        }
        return $data;
    }
}
