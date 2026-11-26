<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Services\AuditService;
use App\Services\PasswordService;
use App\Services\UploadService;

final class ProfileController extends Controller
{
    public function show(Request $r): Response
    {
        $user = $this->db()->fetch('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id = ?', [Auth::id()]);
        $logins = $this->db()->fetchAll('SELECT * FROM login_logs WHERE user_id = ? ORDER BY id DESC LIMIT 10', [Auth::id()]);
        return $this->view('profile/show', ['title' => 'My Profile', 'user' => $user, 'logins' => $logins]);
    }

    public function update(Request $r): Response
    {
        return $this->attempt(function () use ($r) {
            $v = $this->validate(['name' => 'required|max:150', 'mobile' => 'nullable|mobile', 'qualification' => 'nullable|max:190',
                                  'designation' => 'nullable|max:120', 'registration_no' => 'nullable|max:80']);
            $data = ['name' => $v['name'], 'mobile' => $v['mobile'], 'qualification' => $v['qualification'], 'designation' => $v['designation'], 'registration_no' => $v['registration_no']];
            if ($file = $r->file('signature')) {
                $old = $this->db()->value('SELECT signature_path FROM users WHERE id = ?', [Auth::id()]);
                $data['signature_path'] = UploadService::storeImage($file, 'signatures', 600);
                UploadService::delete($old);
            }
            $this->db()->update('users', $data, 'id = :id', ['id' => Auth::id()]);
            AuditService::log('user.profile_updated', 'user', Auth::id(), 'Profile updated');
            $this->flash('success', 'Profile updated.');
            return $this->redirect('/profile');
        }, '/profile');
    }

    public function showPassword(Request $r): Response
    {
        return $this->view('profile/password', ['title' => 'Change Password', 'forced' => (int) Auth::user()['must_change_password'] === 1]);
    }

    public function password(Request $r): Response
    {
        try {
            (new PasswordService())->change((int) Auth::id(), (string) ($r->post['current_password'] ?? ''), (string) ($r->post['password'] ?? ''), (string) ($r->post['password_confirmation'] ?? ''));
        } catch (ValidationException $e) {
            $this->flash('danger', $e->getMessage());
            return $this->redirect('/profile/password');
        }
        Auth::flush();
        \App\Core\Session::regenerate();
        $this->flash('success', 'Password changed successfully.');
        return $this->redirect('/dashboard');
    }
}
