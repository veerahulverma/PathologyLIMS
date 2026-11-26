<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\RateLimiter;

/** "throttle:name,maxAttempts,decayMinutes" - per client IP. */
final class ThrottleRequests
{
    public function handle(Request $request, callable $next, string $args = 'default,60,1'): Response
    {
        [$name, $max, $minutes] = array_pad(explode(',', $args), 3, null);
        $key = $name . '|' . $request->ip();
        if (!RateLimiter::hit($key, (int) ($max ?: 60), (int) ($minutes ?: 1) * 60)) {
            throw new HttpException(429);
        }
        return $next($request);
    }
}
