<?php
use App\Core\Env;

return [
    'name'        => Env::get('APP_NAME', 'Pathology LIMS'),
    'env'         => Env::get('APP_ENV', 'production'),
    'debug'       => Env::bool('APP_DEBUG', false),
    'url'         => rtrim((string) Env::get('APP_URL', 'http://localhost'), '/'),
    'timezone'    => Env::get('APP_TIMEZONE', 'Asia/Kolkata'),
    'key'         => Env::get('APP_KEY', ''),
    'session'     => [
        'name'   => Env::get('SESSION_NAME', 'LIMSSESSID'),
        'secure' => Env::bool('SESSION_SECURE', false),
        'path'   => BASE_PATH . '/storage/sessions',
        'absolute_lifetime_hours' => 12,
    ],
    'notification_driver' => Env::get('NOTIFICATION_DRIVER', 'log'),
    'mail_driver'         => Env::get('MAIL_DRIVER', 'log'),
    'mysqldump_path'      => Env::get('MYSQLDUMP_PATH', ''),
    'upload_max_bytes'    => 2 * 1024 * 1024,
];
