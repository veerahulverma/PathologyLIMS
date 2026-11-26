<?php
declare(strict_types=1);

namespace App\Services\Notifications;

/** {placeholder} substitution for notification templates. */
final class TemplateRenderer
{
    public static function render(string $template, array $vars, bool $html): string
    {
        return (string) preg_replace_callback('/\{([a-z0-9_]+)\}/i', function ($m) use ($vars, $html) {
            if (!array_key_exists($m[1], $vars)) {
                return $m[0];
            }
            $v = (string) $vars[$m[1]];
            return $html ? htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : $v;
        }, $template);
    }

    /** Values in the order their placeholders appear (for DLT var1..varN gateways). */
    public static function orderedValues(string $template, array $vars): array
    {
        preg_match_all('/\{([a-z0-9_]+)\}/i', $template, $m);
        return array_map(fn ($k) => (string) ($vars[$k] ?? ''), $m[1]);
    }

    public static function placeholders(string $template): array
    {
        preg_match_all('/\{([a-z0-9_]+)\}/i', $template, $m);
        return array_values(array_unique($m[1]));
    }
}
