<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;

/** Route-level RBAC: "perm:reports.view" or any-of "perm:reports.view|billing.view". */
final class RequirePermission
{
    public function handle(Request $request, callable $next, string $permission = ''): Response
    {
        if ($permission === '' || !Auth::can($permission)) {
            AuditService::log('security.forbidden', null, null, 'Denied ' . $request->method . ' ' . $request->path . ' (needs ' . $permission . ')');
            throw new HttpException(403);
        }
        return $next($request);
    }
}
