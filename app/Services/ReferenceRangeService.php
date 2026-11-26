<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Resolves configured reference intervals (never hardcoded) for a patient and flags results.
 * Selection priority: exact gender over "any", then the narrowest matching age band, then sort order.
 */
final class ReferenceRangeService
{
    public const AGE_UNIT_DAYS = ['days' => 1, 'months' => 30.4375, 'years' => 365.25];

    public static function toDays(?float $value, string $unit): ?int
    {
        if ($value === null) {
            return null;
        }
        return (int) round($value * (self::AGE_UNIT_DAYS[$unit] ?? 365.25));
    }

    public static function fromDays(?int $days, string $unit): ?float
    {
        if ($days === null) {
            return null;
        }
        return round($days / (self::AGE_UNIT_DAYS[$unit] ?? 365.25), 2);
    }

    /** Age in days from a DOB, or from y/m/d components. */
    public static function ageInDays(?string $dob, int $years = 0, int $months = 0, int $days = 0, ?string $at = null): int
    {
        if ($dob) {
            $diff = (new \DateTimeImmutable($dob))->diff(new \DateTimeImmutable($at ?? 'today'));
            return max(0, (int) $diff->days);
        }
        return (int) round($years * 365.25 + $months * 30.4375 + $days);
    }

    public static function ageText(?string $dob, int $years = 0, int $months = 0, int $days = 0): string
    {
        if ($dob) {
            $diff = (new \DateTimeImmutable($dob))->diff(new \DateTimeImmutable('today'));
            return age_text($diff->y, $diff->m, $diff->d);
        }
        return age_text($years, $months, $days);
    }

    public static function resolve(int $parameterId, string $gender, int $ageDays): ?array
    {
        $ranges = Database::instance()->fetchAll('SELECT * FROM reference_ranges WHERE parameter_id = ? ORDER BY sort_order, id', [$parameterId]);
        return self::pick($ranges, $gender, $ageDays);
    }

    public static function pick(array $ranges, string $gender, int $ageDays): ?array
    {
        $candidates = array_filter($ranges, function ($r) use ($gender, $ageDays) {
            if ($r['gender'] !== 'any' && $r['gender'] !== $gender) {
                return false;
            }
            if ($r['age_min_days'] !== null && $ageDays < (int) $r['age_min_days']) {
                return false;
            }
            if ($r['age_max_days'] !== null && $ageDays >= (int) $r['age_max_days']) {
                return false;
            }
            return true;
        });
        if (!$candidates) {
            return null;
        }
        usort($candidates, function ($a, $b) {
            $ga = $a['gender'] === 'any' ? 1 : 0;
            $gb = $b['gender'] === 'any' ? 1 : 0;
            if ($ga !== $gb) {
                return $ga <=> $gb;
            }
            $wa = self::bandWidth($a);
            $wb = self::bandWidth($b);
            if ($wa !== $wb) {
                return $wa <=> $wb;
            }
            return [(int) $a['sort_order'], (int) $a['id']] <=> [(int) $b['sort_order'], (int) $b['id']];
        });
        return $candidates[0];
    }

    private static function bandWidth(array $r): float
    {
        $min = $r['age_min_days'] !== null ? (int) $r['age_min_days'] : 0;
        $max = $r['age_max_days'] !== null ? (int) $r['age_max_days'] : 100000;
        return (float) ($max - $min);
    }

    /** Human readable interval text for printing. */
    public static function displayText(?array $r, int $decimals = 2): string
    {
        if (!$r) {
            return '';
        }
        if (!empty($r['display_text'])) {
            return (string) $r['display_text'];
        }
        $min = $r['min_value'] ?? null;
        $max = $r['max_value'] ?? null;
        // Use the precision actually present in the configured limits (min 1 decimal for decimal parameters)
        $places = 0;
        foreach ([$min, $max] as $v) {
            if ($v !== null) {
                $t = self::trimNumber((float) $v);
                $places = max($places, str_contains($t, '.') ? strlen(substr($t, strpos($t, '.') + 1)) : 0);
            }
        }
        if ($decimals > 0 && $places === 0) {
            $places = 1;
        }
        $places = min($places, 4);
        $fmt = fn ($v) => number_format((float) $v, $places, '.', '');
        if ($min !== null && $max !== null) {
            return $fmt($min) . ' - ' . $fmt($max);
        }
        if ($max !== null) {
            return '< ' . $fmt($max);
        }
        if ($min !== null) {
            return '> ' . $fmt($min);
        }
        return (string) ($r['normal_text'] ?? '');
    }

    public static function trimNumber(float $v): string
    {
        $s = rtrim(rtrim(number_format($v, 4, '.', ''), '0'), '.');
        return $s === '-0' ? '0' : $s;
    }

    /**
     * Flag a result against the stored range.
     * Numeric: LL / L / H / HH. Qualitative: A when value differs from the expected normal text.
     */
    public static function flag(string $resultType, ?string $value, ?array $range): ?string
    {
        if ($value === null || trim($value) === '' || !$range) {
            return null;
        }
        if (in_array($resultType, ['numeric', 'calculated'], true)) {
            if (!is_numeric($value)) {
                return null;
            }
            $v = (float) $value;
            $cmin = $range['critical_min'] ?? null;
            $cmax = $range['critical_max'] ?? null;
            $min = $range['min_value'] ?? $range['ref_min'] ?? null;
            $max = $range['max_value'] ?? $range['ref_max'] ?? null;
            if ($cmin !== null && $v < (float) $cmin) {
                return 'LL';
            }
            if ($cmax !== null && $v > (float) $cmax) {
                return 'HH';
            }
            if ($min !== null && $v < (float) $min) {
                return 'L';
            }
            if ($max !== null && $v > (float) $max) {
                return 'H';
            }
            return null;
        }
        $normal = trim((string) ($range['normal_text'] ?? ''));
        if ($normal !== '' && strcasecmp(trim($value), $normal) !== 0) {
            return 'A';
        }
        return null;
    }
}
