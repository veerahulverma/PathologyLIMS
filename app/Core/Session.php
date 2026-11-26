<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Hardened PHP session handling:
 *  - strict mode, HttpOnly, SameSite=Lax, Secure (when configured / HTTPS)
 *  - ID regeneration on privilege change (login)
 *  - idle timeout + absolute lifetime
 *  - user-agent fingerprint binding
 */
final class Session
{
    private static bool $started = false;

    public static function start(?Request $request = null): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }
        if (PHP_SAPI === 'cli' && !defined('LIMS_HTTP_TEST')) {
            // CLI (unit tests / scripts): in-memory session array
            $_SESSION = $_SESSION ?? [];
            self::$started = true;
            return;
        }
        $cfg = App::config('app.session');
        $secure = (bool) $cfg['secure'] || ($request?->isSecure() ?? false);
        if (!is_dir($cfg['path'])) {
            @mkdir($cfg['path'], 0700, true);
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.sid_length', '48');
        ini_set('session.sid_bits_per_character', '6');
        ini_set('session.gc_maxlifetime', (string) (12 * 3600));
        session_save_path($cfg['path']);
        session_name($cfg['name']);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        self::$started = true;

        $now = time();
        $fingerprint = hash('sha256', (string) ($request?->userAgent() ?? ''));
        if (isset($_SESSION['_fp']) && !hash_equals($_SESSION['_fp'], $fingerprint)) {
            self::destroy();
            session_start();
        }
        $_SESSION['_fp'] = $fingerprint;
        $_SESSION['_created'] ??= $now;

        $absolute = (int) $cfg['absolute_lifetime_hours'] * 3600;
        if ($now - (int) $_SESSION['_created'] > $absolute) {
            self::destroy();
            session_start();
            $_SESSION['_created'] = $now;
            $_SESSION['_fp'] = $fingerprint;
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['_created'] = time();
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            if (!headers_sent()) {
                setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
            }
            session_destroy();
        }
        self::$started = false;
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    public static function setOld(array $input): void
    {
        unset($input['_token'], $input['password'], $input['password_confirmation'], $input['current_password']);
        $_SESSION['_old'] = $input;
    }

    public static function pullOld(): array
    {
        $o = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
        return $o;
    }

    public static function reset(): void
    {
        $_SESSION = [];
        self::$started = false;
    }
}
