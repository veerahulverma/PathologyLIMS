<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

final class VerifyCsrfToken
{
    public function handle(Request $request, callable $next): Response
    {
        $token = $request->post['_token'] ?? $request->header('X-CSRF-Token') ?? ($request->json()['_token'] ?? null);
        if (!Csrf::verify(is_string($token) ? $token : null)) {
            throw new HttpException(419);
        }
        return $next($request);
    }
}
