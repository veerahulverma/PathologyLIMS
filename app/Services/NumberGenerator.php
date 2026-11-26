<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Concurrency-safe sequential document numbers using the atomic
 * INSERT ... ON DUPLICATE KEY UPDATE current_value = LAST_INSERT_ID(current_value + 1) pattern.
 * Inside a transaction the row lock is held until commit, so numbers stay gap-free on rollback.
 */
final class NumberGenerator
{
    public static function next(string $name, string $period): int
    {
        $db = Database::instance();
        $db->query(
            'INSERT INTO sequences (name, period, current_value) VALUES (?, ?, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE current_value = LAST_INSERT_ID(current_value + 1)',
            [$name, $period]
        );
        return (int) $db->value('SELECT LAST_INSERT_ID()');
    }

    public static function patient(): string
    {
        $y = date('Y');
        return sprintf('%s-%s-%06d', Settings::get('patient_prefix', 'PT'), $y, self::next('patient', $y));
    }

    public static function report(): string
    {
        $y = date('Y');
        return sprintf('%s-%s-%06d', Settings::get('report_prefix', 'RPT'), $y, self::next('report', $y));
    }

    public static function invoice(): string
    {
        $y = date('Y');
        return sprintf('%s-%s-%06d', Settings::get('invoice_prefix', 'INV'), $y, self::next('invoice', $y));
    }

    public static function receipt(): string
    {
        $y = date('Y');
        return sprintf('%s-%s-%06d', Settings::get('receipt_prefix', 'RCP'), $y, self::next('receipt', $y));
    }

    public static function sample(): string
    {
        $d = date('ymd');
        return sprintf('%s%s%04d', Settings::get('sample_prefix', 'S'), $d, self::next('sample', $d));
    }
}
