<?php
declare(strict_types=1);

/**
 * Scheduled maintenance - run every 5-15 minutes from cron / Task Scheduler:
 *   php bin/cron.php
 * - retries failed report notifications (max 3 attempts, last 24h)
 * - purges expired download tokens, OTPs and password-reset tokens
 * - applies data-retention settings to logs and notification bodies
 */
if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\DownloadTokenService;
use App\Services\Notifications\NotificationService;
use App\Services\Settings;

$db = Database::instance();
$out = [];

$out['notifications_retried_ok'] = (new NotificationService($db))->processRetries();
$out['expired_tokens_purged'] = (new DownloadTokenService($db))->purgeExpired(30);
$out['otps_purged'] = $db->query('DELETE FROM otp_codes WHERE expires_at < (NOW() - INTERVAL 1 DAY)')->rowCount();
$out['password_resets_purged'] = $db->query('DELETE FROM password_resets WHERE expires_at < (NOW() - INTERVAL 7 DAY)')->rowCount();

$logDays = max(30, Settings::int('retention_logs_days', 365));
$out['login_logs_purged'] = $db->query('DELETE FROM login_logs WHERE created_at < (NOW() - INTERVAL ? DAY)', [$logDays])->rowCount();
$out['access_logs_purged'] = $db->query('DELETE FROM report_access_logs WHERE created_at < (NOW() - INTERVAL ? DAY)', [$logDays])->rowCount();

$notifDays = max(30, Settings::int('retention_notifications_days', 365));
$out['notification_bodies_cleared'] = $db->query("UPDATE notifications SET body = NULL, payload = NULL WHERE created_at < (NOW() - INTERVAL ? DAY) AND body IS NOT NULL", [$notifDays])->rowCount();

foreach (glob(storage_path('cache/ratelimit/*.json')) ?: [] as $f) {
    if (filemtime($f) < time() - 86400) {
        @unlink($f);
    }
}

echo date('c') . ' ' . json_encode($out) . PHP_EOL;
