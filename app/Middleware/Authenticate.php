<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\Settings;

/** Requires an authenticated, active staff user. Enforces idle timeout and forced password change. */
final class Authenticate
{
    public function handle(Request $request, callable $next): Response
    {
        $user = Auth::user();
        if (!$user) {
            return $this->deny($request, 'Please log in to continue.');
        }
        $timeout = Settings::int('session_timeout_minutes', 30) * 60;
        $last = (int) Session::get('_last_activity', time());
        if ($timeout > 0 && time() - $last > $timeout) {
            Auth::logout();
            \App\Core\Session::start($request);
            return $this->deny($request, 'Your session expired due to inactivity. Please log in again.');
        }
        Session::set('_last_activity', time());

        if ((int) $user['must_change_password'] === 1 && !in_array($request->path, ['/profile/password', '/logout'], true)) {
            if ($request->isAjax()) {
                return Response::json(['ok' => false, 'message' => 'You must change your password first.'], 403);
            }
            Session::flash('warning', 'Please change your temporary password before continuing.');
            return Response::redirect(url('/profile/password'));
        }
        return $next($request);
    }

    private function deny(Request $request, string $message): Response
    {
        if ($request->isAjax()) {
            return Response::json(['ok' => false, 'message' => $message], 401);
        }
        Session::flash('warning', $message);
        if ($request->method === 'GET') {
            Session::set('_intended', $request->path);
        }
        return Response::redirect(url('/login'));
    }
}
