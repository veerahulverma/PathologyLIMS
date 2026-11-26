<?php
declare(strict_types=1);

/**
 * Shared bootstrap for web (public/index.php), CLI scripts (bin/*) and tests.
 */
$basePath = dirname(__DIR__);

if (!is_file($basePath . '/vendor/autoload.php')) {
    http_response_code(500);
    exit("Dependencies missing. Run 'composer install' in {$basePath}\n");
}
require_once $basePath . '/vendor/autoload.php';

App\Core\App::boot($basePath, getenv('LIMS_ENV_FILE') ?: null);

App\Services\Notifications\NotificationService::registerDefaults();
