<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Services\Settings;

if (!function_exists('e')) {
    /** HTML-escape for output (XSS protection). */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

function url(string $path = '', array $query = []): string
{
    $base = rtrim((string) App::config('app.url', ''), '/');
    $u = $base . '/' . ltrim($path, '/');
    if ($path === '' || $path === '/') {
        $u = $base . '/';
    }
    return $query ? $u . '?' . http_build_query($query) : $u;
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function csrf_field(): string
{
    return Csrf::field();
}

function csrf_token(): string
{
    return Csrf::token();
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e($method) . '">';
}

function old(string $key, mixed $default = ''): mixed
{
    static $old = null;
    $old ??= Session::pullOld();
    return $old[$key] ?? $default;
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

function setting(string $key, mixed $default = null): mixed
{
    return Settings::get($key, $default);
}

function money(mixed $amount, bool $symbol = true): string
{
    $n = number_format((float) $amount, 2);
    return $symbol ? Settings::get('currency_symbol', '₹') . $n : $n;
}

function fmt_date(?string $value, bool $withTime = false): string
{
    if (!$value) {
        return '';
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return '';
    }
    $fmt = Settings::get('date_format', 'd-m-Y') . ($withTime ? ' ' . Settings::get('time_format', 'h:i A') : '');
    return date($fmt, $ts);
}

function fmt_datetime(?string $value): string
{
    return fmt_date($value, true);
}

/** Format a value for <input type="datetime-local"> */
function dt_local(?string $value): string
{
    return $value ? date('Y-m-d\TH:i', strtotime($value)) : '';
}

function status_badge(string $status): string
{
    $map = [
        'draft' => ['secondary', 'Draft'], 'pending_verification' => ['warning', 'Pending Verification'],
        'verified' => ['info', 'Verified'], 'finalized' => ['success', 'Finalized'], 'cancelled' => ['dark', 'Cancelled'],
        'pending_collection' => ['secondary', 'Pending Collection'], 'collected' => ['info', 'Collected'],
        'received' => ['primary', 'Received'], 'processing' => ['warning', 'Processing'], 'completed' => ['success', 'Completed'],
        'rejected' => ['danger', 'Rejected'], 'unpaid' => ['danger', 'Unpaid'], 'partial' => ['warning', 'Partially Paid'],
        'paid' => ['success', 'Paid'], 'refunded' => ['secondary', 'Refunded'], 'pending' => ['secondary', 'Pending'],
        'sent' => ['info', 'Sent'], 'delivered' => ['success', 'Delivered'], 'read' => ['success', 'Read'], 'failed' => ['danger', 'Failed'],
    ];
    [$cls, $label] = $map[$status] ?? ['secondary', ucwords(str_replace('_', ' ', $status))];
    $text = in_array($cls, ['warning', 'info'], true) ? ' text-dark' : '';
    return '<span class="badge bg-' . $cls . $text . '">' . e($label) . '</span>';
}

function flag_badge(?string $flag): string
{
    return match ($flag) {
        'H'  => '<span class="badge bg-danger">H</span>',
        'L'  => '<span class="badge bg-primary">L</span>',
        'HH' => '<span class="badge bg-danger">Critical H</span>',
        'LL' => '<span class="badge bg-danger">Critical L</span>',
        'A'  => '<span class="badge bg-warning text-dark">Abnormal</span>',
        default => '',
    };
}

function gender_label(?string $g): string
{
    return match ($g) { 'male' => 'Male', 'female' => 'Female', 'other' => 'Other', default => '' };
}

function age_text(int $years, int $months = 0, int $days = 0): string
{
    if ($years > 0) {
        return $years . ' Y' . ($years < 5 && $months ? ' ' . $months . ' M' : '');
    }
    if ($months > 0) {
        return $months . ' M' . ($days ? ' ' . $days . ' D' : '');
    }
    return $days . ' D';
}

/** Mask PII for logs / lists, e.g. 98******10 */
function mask_mobile(?string $mobile): string
{
    $m = (string) $mobile;
    $len = strlen($m);
    return $len <= 4 ? $m : substr($m, 0, 2) . str_repeat('*', max(0, $len - 4)) . substr($m, -2);
}

function active_nav(string $prefix): string
{
    $path = $GLOBALS['__request_path'] ?? '/';
    return ($prefix === '/' ? $path === '/' : str_starts_with($path, $prefix)) ? ' active' : '';
}

function storage_path(string $path = ''): string
{
    return BASE_PATH . '/storage/' . ltrim($path, '/');
}

function selected(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function checked(mixed $value): string
{
    return $value ? ' checked' : '';
}

/** Unit with exponent markup, e.g. "10^3/µL" -> "10<sup>3</sup>/µL" (escaped). */
function unit_html(?string $unit): string
{
    return (string) preg_replace('/\^(-?\d+)/', '<sup>$1</sup>', e($unit));
}
