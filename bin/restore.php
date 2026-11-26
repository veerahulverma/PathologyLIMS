<?php
declare(strict_types=1);

/**
 * Restore a backup (REPLACES all LIMS tables):
 *   php bin/restore.php storage/backups/lims-backup-YYYYmmdd-His-xxxxxx.sql.gz --force
 */
if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require dirname(__DIR__) . '/app/bootstrap.php';

$file = $argv[1] ?? '';
if ($file === '' || !is_file($file)) {
    exit("Usage: php bin/restore.php <backup.sql.gz> --force\n");
}
if (!in_array('--force', $argv, true)) {
    exit("This will overwrite ALL current LIMS data with the backup. Re-run with --force to continue.\n");
}
$n = (new App\Services\BackupService())->restore($file);
echo "Restore complete ({$n} statements executed).\n";
