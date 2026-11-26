<?php
/**
 * Router script for PHP's built-in development server:
 *   php -S 127.0.0.1:8085 -t public public/router.php
 * Serves existing static files directly, everything else through index.php.
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file) && !str_ends_with($file, '.php')) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
