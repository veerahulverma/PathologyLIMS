<?php
declare(strict_types=1);

/** Create a compressed database backup in storage/backups:  php bin/backup.php */
if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require dirname(__DIR__) . '/app/bootstrap.php';

$name = (new App\Services\BackupService())->create();
echo 'Backup created: storage/backups/' . $name . PHP_EOL;
