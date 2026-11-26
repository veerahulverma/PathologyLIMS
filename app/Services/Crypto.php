<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;

/** AES-256-GCM encryption for secrets at rest (API tokens, SMTP password). Key = APP_KEY. */
final class Crypto
{
    private const PREFIX = 'enc:v1:';

    private static function key(): string
    {
        $raw = (string) App::config('app.key', '');
        if (str_starts_with($raw, 'base64:')) {
            $raw = substr($raw, 7);
        }
        $key = base64_decode($raw, true);
        if ($key === false || strlen($key) < 32) {
            throw new \RuntimeException('APP_KEY is missing or invalid. Run: php bin/keygen.php');
        }
        return substr($key, 0, 32);
    }

    public static function encrypt(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('Encryption failed');
        }
        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(?string $payload): string
    {
        if ($payload === null || $payload === '' || !str_starts_with($payload, self::PREFIX)) {
            return (string) $payload;
        }
        $bin = base64_decode(substr($payload, strlen(self::PREFIX)), true);
        if ($bin === false || strlen($bin) < 29) {
            return '';
        }
        $plain = openssl_decrypt(substr($bin, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($bin, 0, 12), substr($bin, 12, 16));
        return $plain === false ? '' : $plain;
    }

    /** URL-safe random token (default 256-bit). */
    public static function randomToken(int $bytes = 32): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
