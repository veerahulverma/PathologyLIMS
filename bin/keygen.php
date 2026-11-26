<?php
declare(strict_types=1);

/** Generates APP_KEY and writes it into .env (creates .env from .env.example if missing). */
if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
$base = dirname(__DIR__);
$env = $base . '/.env';
if (!is_file($env)) {
    copy($base . '/.env.example', $env);
    echo "Created .env from .env.example\n";
}
$content = (string) file_get_contents($env);
if (preg_match('/^APP_KEY=(base64:)?[A-Za-z0-9+\/=]{40,}\s*$/m', $content) && !in_array('--force', $argv, true)) {
    exit("APP_KEY already set. Use --force to rotate (encrypted settings will need to be re-entered).\n");
}
$key = 'base64:' . base64_encode(random_bytes(32));
$content = preg_match('/^APP_KEY=.*$/m', $content)
    ? preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=' . $key, $content)
    : $content . "\nAPP_KEY={$key}\n";
file_put_contents($env, $content);
echo "APP_KEY generated.\n";
