<?php
declare(strict_types=1);

namespace App\Core;

/** Plain-PHP templates with layouts and named sections. Always escape output with e(). */
final class View
{
    private static array $sections = [];
    private static array $stack = [];
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function render(string $view, array $data = [], ?string $layout = null): string
    {
        $content = self::renderFile($view, $data);
        if ($layout === null) {
            return $content;
        }
        self::$sections['content'] = $content;
        $html = self::renderFile($layout, $data);
        self::$sections = [];
        return $html;
    }

    public static function renderFile(string $view, array $data = []): string
    {
        if (str_contains($view, '..') || !preg_match('#^[A-Za-z0-9_/\-]+$#', $view)) {
            throw new \RuntimeException("Invalid view name: {$view}");
        }
        $path = BASE_PATH . '/resources/views/' . $view . '.php';
        if (!is_file($path)) {
            throw new \RuntimeException("View not found: {$view}");
        }
        return self::evaluate($path, array_merge(self::$shared, $data));
    }

    /** Isolated scope: only the template variables (and $__path / $__vars) exist inside the template. */
    private static function evaluate(string $__path, array $__vars): string
    {
        extract($__vars, EXTR_SKIP);
        ob_start();
        try {
            include $__path;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public static function partial(string $view, array $data = []): string
    {
        return self::renderFile($view, $data);
    }

    public static function start(string $name): void
    {
        self::$stack[] = $name;
        ob_start();
    }

    public static function stop(): void
    {
        $name = array_pop(self::$stack);
        self::$sections[$name] = (self::$sections[$name] ?? '') . ob_get_clean();
    }

    public static function section(string $name, string $default = ''): string
    {
        return self::$sections[$name] ?? $default;
    }
}
