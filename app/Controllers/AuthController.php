<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ValidationException;
use App\Services\PasswordService;

final class AuthController extends Controller
{
    public function showLogin(Request $r): Response
    {
        return $this->view('auth/login', ['title' => 'Staff Login'], 'layouts/auth');
    }

    public function login(Request $r): Response
    {
        $email = $r->str('email');
        $password = (string) ($r->post['password'] ?? '');
        if ($email === '' || $password === '') {
            $this->flash('danger', 'Please enter your email and password.');
            Session::setOld(['email' => $email]);
            return $this->redirect('/login');
        }
        $result = Auth::attemptStaff($email, $password, $r->ip(), $r->userAgent());
        if (!$result['ok']) {
            $this->flash('danger', $result['message']);
            Session::setOld(['email' => $email]);
            return $this->redirect('/login');
        }
        $intended = (string) Session::get('_intended', '');
        Session::forget('_intended');
        if ((int) $result['user']['must_change_password'] === 1) {
            return $this->redirect('/profile/password');
        }
        return $this->redirect($intended && str_starts_with($intended, '/') && !str_starts_with($intended, '//') ? $intended : '/dashboard');
    }

    public function logout(Request $r): Response
    {
        Auth::logout();
        Session::start($r);
        $this->flash('success', 'You have been logged out.');
        return $this->redirect('/login');
    }

    public function showForgot(Request $r): Response
    {
        return $this->view('auth/forgot', ['title' => 'Forgot Password'], 'layouts/auth');
    }

    public function forgot(Request $r): Response
    {
        $email = $r->str('email');
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            (new PasswordService())->requestStaffReset($email, $r->ip());
        }
        $this->flash('success', 'If an active account exists for that email, a password reset link has been sent.');
        return $this->redirect('/login');
    }

    public function showReset(Request $r, string $token): Response
    {
        $valid = (new PasswordService())->findResetToken($token) !== null;
        return Response::html(\App\Core\View::render('auth/reset', ['title' => 'Reset Password', 'token' => $token, 'valid' => $valid], 'layouts/auth'))
            ->withHeader('Referrer-Policy', 'no-referrer');
    }

    public function reset(Request $r, string $token): Response
    {
        try {
            (new PasswordService())->resetWithToken($token, (string) ($r->post['password'] ?? ''), (string) ($r->post['password_confirmation'] ?? ''));
        } catch (ValidationException $e) {
            $this->flash('danger', $e->getMessage());
            return $this->redirect('/reset-password/' . $token);
        }
        $this->flash('success', 'Your password has been reset. Please log in.');
        return $this->redirect('/login');
    }
}
