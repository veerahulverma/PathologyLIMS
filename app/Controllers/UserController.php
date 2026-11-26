<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Services\AuditService;
use App\Services\PasswordService;
use App\Services\UploadService;

final class UserController extends Controller
{
    public function index(Request $r): Response
    {
        $where = ["ro.slug <> 'patient'"];
        $params = [];
        if ($q = $r->str('q')) {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.mobile LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        if ($role = $r->int('role_id')) {
            $where[] = 'u.role_id = ?';
            $params[] = $role;
        }
        $w = implode(' AND ', $where);
        $p = Paginator::query("SELECT u.*, ro.name AS role_name, ro.slug AS role_slug FROM users u JOIN roles ro ON ro.id = u.role_id WHERE {$w} ORDER BY u.name",
            "SELECT COUNT(*) FROM users u JOIN roles ro ON ro.id = u.role_id WHERE {$w}", $params, $this->page(), $this->perPage());
        return $this->view('users/index', ['title' => 'Users', 'p' => $p, 'roles' => $this->roles()]);
    }

    public function create(Request $r): Response
    {
        return $this->view('users/form', ['title' => 'Add User', 'user' => null, 'roles' => $this->roles()]);
    }

    public function store(Request $r): Response
    {
        return $this->attempt(function () use ($r) {
            $v = $this->validate($this->rules(), ['role_id' => 'Role']);
            $this->assertRoleAllowed((int) $v['role_id']);
            PasswordService::assertStrong((string) ($r->post['password'] ?? ''));
            if (($r->post['password'] ?? '') !== ($r->post['password_confirmation'] ?? '')) {
                throw new ValidationException('Password confirmation does not match.');
            }
            if ($this->db()->value('SELECT id FROM users WHERE email = ?', [mb_strtolower($v['email'])])) {
                throw new ValidationException('Email is already in use.');
            }
            $data = $this->data($v) + [
                'password_hash' => password_hash((string) $r->post['password'], PASSWORD_DEFAULT), 'must_change_password' => $r->has('must_change_password') ? 1 : 0,
                'created_by' => Auth::id(), 'password_changed_at' => date('Y-m-d H:i:s'),
            ];
            if ($file = $r->file('signature')) {
                $data['signature_path'] = UploadService::storeImage($file, 'signatures', 600);
            }
            $id = $this->db()->insert('users', $data);
            AuditService::log('user.create', 'user', $id, 'User created: ' . $data['email'], null, array_diff_key($data, ['password_hash' => 1]));
            $this->flash('success', 'User created.');
            return $this->redirect('/users');
        }, '/users/create');
    }

    public function edit(Request $r, string $id): Response
    {
        $user = $this->staffUser((int) $id);
        return $this->view('users/form', ['title' => 'Edit User', 'user' => $user, 'roles' => $this->roles()]);
    }

    public function update(Request $r, string $id): Response
    {
        $user = $this->staffUser((int) $id);
        return $this->attempt(function () use ($r, $user) {
            $v = $this->validate($this->rules(false), ['role_id' => 'Role']);
            $this->assertRoleAllowed((int) $v['role_id']);
            if ($this->db()->value('SELECT id FROM users WHERE email = ? AND id <> ?', [mb_strtolower($v['email']), $user['id']])) {
                throw new ValidationException('Email is already in use.');
            }
            if ((int) $user['id'] === Auth::id() && (int) $v['role_id'] !== (int) $user['role_id']) {
                throw new ValidationException('You cannot change your own role.');
            }
            $data = $this->data($v);
            if ((int) $user['id'] === Auth::id()) {
                $data['is_active'] = 1;
            }
            if ($file = $r->file('signature')) {
                $data['signature_path'] = UploadService::storeImage($file, 'signatures', 600);
                UploadService::delete($user['signature_path']);
            }
            $this->db()->update('users', $data, 'id = :id', ['id' => $user['id']]);
            [$o, $n] = AuditService::diff($user, $data);
            AuditService::log('user.update', 'user', (int) $user['id'], 'User updated: ' . $data['email'], $o, $n);
            Auth::flush();
            $this->flash('success', 'User updated.');
            return $this->redirect('/users');
        }, '/users/' . $id . '/edit');
    }

    public function toggle(Request $r, string $id): Response
    {
        $user = $this->staffUser((int) $id);
        if ((int) $user['id'] === Auth::id()) {
            $this->flash('danger', 'You cannot deactivate your own account.');
            return $this->redirect('/users');
        }
        $this->assertRoleAllowed((int) $user['role_id']);
        $new = (int) $user['is_active'] ? 0 : 1;
        $this->db()->update('users', ['is_active' => $new], 'id = :id', ['id' => $user['id']]);
        AuditService::log($new ? 'user.activated' : 'user.deactivated', 'user', (int) $user['id'], ($new ? 'Activated ' : 'Deactivated ') . $user['email']);
        $this->flash('success', 'User ' . ($new ? 'activated' : 'deactivated') . '.');
        return $this->redirect('/users');
    }

    public function resetPassword(Request $r, string $id): Response
    {
        $user = $this->staffUser((int) $id);
        $this->assertRoleAllowed((int) $user['role_id']);
        return $this->attempt(function () use ($r, $user) {
            $pw = (string) ($r->post['password'] ?? '');
            PasswordService::assertStrong($pw);
            $this->db()->update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'must_change_password' => 1, 'locked_until' => null,
                'password_changed_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $user['id']]);
            AuditService::log('user.password_reset_by_admin', 'user', (int) $user['id'], 'Password reset by administrator');
            $this->flash('success', 'Temporary password set. The user must change it at next login.');
            return $this->redirect('/users');
        }, '/users');
    }

    private function rules(bool $creating = true): array
    {
        return ['name' => 'required|max:150', 'email' => 'required|email', 'mobile' => 'nullable|mobile', 'role_id' => 'required|integer',
                'designation' => 'nullable|max:120', 'qualification' => 'nullable|max:190', 'registration_no' => 'nullable|max:80', 'is_active' => 'nullable|in:0,1'];
    }

    private function data(array $v): array
    {
        return ['name' => $v['name'], 'email' => mb_strtolower($v['email']), 'mobile' => $v['mobile'], 'role_id' => (int) $v['role_id'],
                'designation' => $v['designation'], 'qualification' => $v['qualification'], 'registration_no' => $v['registration_no'],
                'is_active' => (int) ($v['is_active'] ?? 0)];
    }

    private function roles(): array
    {
        $rows = $this->db()->fetchAll("SELECT * FROM roles WHERE slug <> 'patient' ORDER BY id");
        if (!Auth::isSuperAdmin()) {
            $rows = array_values(array_filter($rows, fn ($x) => $x['slug'] !== 'super_admin'));
        }
        return $rows;
    }

    /** Only a super admin may create / modify super admins. Patient role is managed from the patient screen. */
    private function assertRoleAllowed(int $roleId): void
    {
        $slug = $this->db()->value('SELECT slug FROM roles WHERE id = ?', [$roleId]);
        if (!$slug || $slug === 'patient' || ($slug === 'super_admin' && !Auth::isSuperAdmin())) {
            throw new ValidationException('You are not allowed to assign this role.');
        }
    }

    private function staffUser(int $id): array
    {
        $u = $this->db()->fetch("SELECT u.*, ro.slug AS role_slug FROM users u JOIN roles ro ON ro.id=u.role_id WHERE u.id = ? AND ro.slug <> 'patient'", [$id]);
        if (!$u) {
            throw new HttpException(404);
        }
        if ($u['role_slug'] === 'super_admin' && !Auth::isSuperAdmin()) {
            throw new HttpException(403);
        }
        return $u;
    }
}
