<?php
declare(strict_types=1);

namespace App\Services;

/** File-based fixed-window rate limiter (works on any shared hosting, no extensions needed). */
final class RateLimiter
{
    public static function hit(string $key, int $max, int $windowSeconds): bool
    {
        $dir = storage_path('cache/ratelimit');
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $file = $dir . '/' . sha1($key) . '.json';
        $fh = @fopen($file, 'c+');
        if (!$fh) {
            return true;
        }
        try {
            flock($fh, LOCK_EX);
            $data = json_decode((string) stream_get_contents($fh), true) ?: ['start' => time(), 'count' => 0];
            if (time() - (int) $data['start'] >= $windowSeconds) {
                $data = ['start' => time(), 'count' => 0];
            }
            $data['count']++;
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, (string) json_encode($data));
            return $data['count'] <= $max;
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    public static function clear(string $key): void
    {
        @unlink(storage_path('cache/ratelimit/' . sha1($key) . '.json'));
    }
}
