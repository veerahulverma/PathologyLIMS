<?php
declare(strict_types=1);

/**
 * Test bootstrap: boots the app against a dedicated test database, re-creates it from
 * schema + seeds, and replaces all external transports with in-memory fakes.
 * No real WhatsApp / SMS / email is ever sent and no real patient data is used.
 */
$base = dirname(__DIR__);
require $base . '/vendor/autoload.php';

if (!getenv('APP_KEY')) {
    // Deterministic test-only key (never used outside the test database)
    putenv('APP_KEY=base64:' . base64_encode(str_repeat('T', 32)));
}
// The DB credentials come from .env (host/user/password); database name is forced by phpunit.xml.
App\Core\App::boot($base);

$cfg = App\Core\App::config('database');
if (!str_ends_with((string) $cfg['database'], '_test')) {
    fwrite(STDERR, "Refusing to run: test database name must end with _test\n");
    exit(1);
}
$pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $cfg['host'], $cfg['port']), $cfg['username'], $cfg['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("DROP DATABASE IF EXISTS `{$cfg['database']}`");
$pdo->exec("CREATE DATABASE `{$cfg['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

$db = App\Core\Database::instance();
(new App\Services\Seeder($db))->install($base);
(new App\Services\Seeder($db))->createAdmin('Test Admin', 'admin@test.local', 'Admin@12345');

// Test credentials are passed to the HTTP test server through the environment
putenv('LIMS_TEST_BOOTSTRAPPED=1');

App\Services\Notifications\NotificationService::registerDefaults();
