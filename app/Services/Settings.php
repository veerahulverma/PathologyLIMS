<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Key/value laboratory settings stored in `laboratory_settings`, cached per request. */
final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                foreach (Database::instance()->fetchAll('SELECT setting_key, setting_value, is_encrypted FROM laboratory_settings') as $row) {
                    self::$cache[$row['setting_key']] = ['value' => $row['setting_value'], 'enc' => (int) $row['is_encrypted']];
                }
            } catch (\Throwable) {
                // database not installed yet
            }
        }
        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        if (!isset($all[$key])) {
            return $default;
        }
        $value = $all[$key]['value'];
        if ($all[$key]['enc'] && $value) {
            try {
                return Crypto::decrypt($value);
            } catch (\Throwable) {
                return $default;
            }
        }
        return $value ?? $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        $v = self::get($key);
        return is_numeric($v) ? (int) $v : $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $v = self::get($key);
        return $v === null || $v === '' ? $default : in_array((string) $v, ['1', 'true', 'yes', 'on'], true);
    }

    public static function isEncrypted(string $key): bool
    {
        return (bool) (self::all()[$key]['enc'] ?? false);
    }

    public static function hasValue(string $key): bool
    {
        return (string) (self::all()[$key]['value'] ?? '') !== '';
    }

    public static function set(string $key, mixed $value, ?int $userId = null, ?string $group = null): void
    {
        $enc = self::isEncrypted($key);
        $stored = $value === null ? null : (string) $value;
        if ($enc && $stored !== null && $stored !== '') {
            $stored = Crypto::encrypt($stored);
        }
        $db = Database::instance();
        $exists = $db->value('SELECT id FROM laboratory_settings WHERE setting_key = ?', [$key]);
        if ($exists) {
            $db->update('laboratory_settings', ['setting_value' => $stored, 'updated_by' => $userId], 'setting_key = :k', ['k' => $key]);
        } else {
            $db->insert('laboratory_settings', ['setting_group' => $group ?? 'general', 'setting_key' => $key, 'setting_value' => $stored, 'updated_by' => $userId]);
        }
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
