<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\Settings;

/** Patient portal guard. Patients can never reach staff routes (separate session key). */
final class PatientAuthenticate
{
    public function handle(Request $request, callable $next): Response
    {
        if (!Settings::bool('portal_enabled', true)) {
            return Response::html(\App\Core\View::render('errors/error', ['status' => 503, 'message' => 'The patient portal is currently disabled.'], 'layouts/blank'), 503);
        }
        if (!Auth::patientUser()) {
            if ($request->isAjax()) {
                return Response::json(['ok' => false, 'message' => 'Please log in.'], 401);
            }
            Session::flash('warning', 'Please log in to view your reports.');
            return Response::redirect(url('/portal/login'));
        }
        $timeout = Settings::int('session_timeout_minutes', 30) * 60;
        if ($timeout > 0 && time() - (int) Session::get('_last_activity', time()) > $timeout) {
            Auth::patientLogout();
            Session::start($request);
            Session::flash('warning', 'Your session expired. Please log in again.');
            return Response::redirect(url('/portal/login'));
        }
        Session::set('_last_activity', time());
        return $next($request);
    }
}
