<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Application kernel: configuration, tiny service container and bootstrap.
 * Services can be swapped in tests via App::bind().
 */
final class App
{
    private static array $config = [];
    private static array $instances = [];
    private static array $factories = [];
    private static bool $booted = false;

    public static function boot(string $basePath, ?string $envFile = null): void
    {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', $basePath);
        }
        Env::load($envFile ?? $basePath . '/.env');
        self::$config = [
            'app'      => require $basePath . '/config/app.php',
            'database' => require $basePath . '/config/database.php',
        ];
        date_default_timezone_set((string) self::config('app.timezone', 'Asia/Kolkata'));
        mb_internal_encoding('UTF-8');

        $debug = (bool) self::config('app.debug');
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', $basePath . '/storage/logs/php-error.log');
        self::$booted = true;
    }

    public static function booted(): bool
    {
        return self::$booted;
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        $value = self::$config;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    public static function setConfig(string $key, mixed $value): void
    {
        $ref = &self::$config;
        foreach (explode('.', $key) as $part) {
            if (!isset($ref[$part]) || !is_array($ref[$part])) {
                $ref[$part] = [];
            }
            $ref = &$ref[$part];
        }
        $ref = $value;
    }

    /** Register a factory or concrete instance for an id. */
    public static function bind(string $id, callable|object $concrete): void
    {
        unset(self::$instances[$id]);
        if (is_callable($concrete) && !is_object($concrete) || $concrete instanceof \Closure) {
            self::$factories[$id] = $concrete;
        } else {
            self::$instances[$id] = $concrete;
        }
    }

    public static function get(string $id): mixed
    {
        if (isset(self::$instances[$id])) {
            return self::$instances[$id];
        }
        if (isset(self::$factories[$id])) {
            return self::$instances[$id] = (self::$factories[$id])();
        }
        if (class_exists($id)) {
            return self::$instances[$id] = new $id();
        }
        throw new \RuntimeException("Service not found: {$id}");
    }

    public static function forget(?string $id = null): void
    {
        if ($id === null) {
            self::$instances = [];
            return;
        }
        unset(self::$instances[$id]);
    }

    public static function isProduction(): bool
    {
        return self::config('app.env') === 'production';
    }

    public static function isTesting(): bool
    {
        return self::config('app.env') === 'testing';
    }
}
