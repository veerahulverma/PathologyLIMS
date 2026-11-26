<?php
declare(strict_types=1);

/**
 * Pathology LIMS installer (CLI).
 *
 *   php bin/install.php                         interactive-free install using .env DB settings
 *   php bin/install.php --fresh                 DROP existing LIMS tables first (DESTROYS DATA)
 *   php bin/install.php --admin-email=a@b.com --admin-password=Secret123 --admin-name="Lab Admin"
 *   php bin/install.php --create-db             also CREATE DATABASE if it does not exist
 */
if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\App;
use App\Core\Database;
use App\Services\Seeder;

$opts = getopt('', ['fresh', 'create-db', 'admin-email:', 'admin-password:', 'admin-name:', 'no-demo']);
$cfg = App::config('database');

if (isset($opts['create-db'])) {
    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $cfg['host'], $cfg['port']), $cfg['username'], $cfg['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    if (!preg_match('/^[A-Za-z0-9_]+$/', $cfg['database'])) {
        exit("Invalid database name\n");
    }
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$cfg['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database `{$cfg['database']}` ready.\n";
}

if (!App::config('app.key')) {
    exit("APP_KEY is empty. Run: php bin/keygen.php  (then re-run the installer)\n");
}

$db = Database::instance();
$existing = (int) $db->value("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'");
if ($existing && !isset($opts['fresh'])) {
    exit("LIMS tables already exist. Use --fresh to drop and reinstall (THIS DELETES ALL DATA).\n");
}

$seeder = new Seeder($db);
echo "Installing schema and seed data...\n";
$seeder->install(BASE_PATH, isset($opts['fresh']));

$email = $opts['admin-email'] ?? 'admin@lims.local';
$password = $opts['admin-password'] ?? 'Admin@12345';
$name = $opts['admin-name'] ?? 'Super Admin';
$mustChange = !isset($opts['admin-password']);
$seeder->createAdmin($name, $email, $password, $mustChange);

foreach (['logs', 'uploads', 'reports', 'backups', 'cache', 'sessions'] as $dir) {
    if (!is_dir(BASE_PATH . "/storage/{$dir}")) {
        mkdir(BASE_PATH . "/storage/{$dir}", 0750, true);
    }
}

echo "Done.\n";
echo "Super admin: {$email}\n";
echo $mustChange ? "Password   : {$password}  (temporary - you will be asked to change it at first login)\n" : "Password   : (as provided)\n";
echo "Open: " . App::config('app.url') . "/login\n";
