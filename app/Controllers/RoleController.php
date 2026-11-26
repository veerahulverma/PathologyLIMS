<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;

/** Role & permission matrix. Super admin always has all permissions; the patient role has none. */
final class RoleController extends Controller
{
    public function index(Request $r): Response
    {
        $roles = $this->db()->fetchAll("SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS users_count FROM roles r WHERE slug <> 'patient' ORDER BY id");
        $perms = $this->db()->fetchAll('SELECT * FROM permissions ORDER BY module, id');
        $grouped = [];
        foreach ($perms as $p) {
            $grouped[$p['module']][] = $p;
        }
        $assigned = [];
        foreach ($this->db()->fetchAll('SELECT role_id, permission_id FROM role_permissions') as $rp) {
            $assigned[(int) $rp['role_id']][(int) $rp['permission_id']] = true;
        }
        return $this->view('roles/index', ['title' => 'Roles & Permissions', 'roles' => $roles, 'grouped' => $grouped, 'assigned' => $assigned]);
    }

    public function store(Request $r): Response
    {
        return $this->attempt(function () {
            $v = $this->validate(['name' => 'required|max:60', 'description' => 'nullable|max:255']);
            $slug = trim((string) preg_replace('/[^a-z0-9]+/', '_', mb_strtolower($v['name'])), '_');
            if ($slug === '' || $this->db()->value('SELECT id FROM roles WHERE slug = ?', [$slug])) {
                throw new \App\Core\ValidationException('A role with this name already exists.');
            }
            $id = $this->db()->insert('roles', ['name' => $v['name'], 'slug' => $slug, 'description' => $v['description'], 'is_system' => 0]);
            AuditService::log('role.create', 'role', $id, 'Role created: ' . $v['name']);
            $this->flash('success', 'Role created. Now assign its permissions.');
            return $this->redirect('/roles');
        }, '/roles');
    }

    public function update(Request $r, string $id): Response
    {
        $role = $this->findOr404('roles', (int) $id);
        if (in_array($role['slug'], ['super_admin', 'patient'], true)) {
            throw new HttpException(403, 'This role\'s permissions are fixed.');
        }
        $ids = array_map('intval', $r->arr('permissions'));
        $valid = array_map('intval', $this->db()->column('SELECT id FROM permissions'));
        $ids = array_values(array_intersect($ids, $valid));
        $old = $this->db()->column('SELECT p.slug FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id = ?', [$role['id']]);
        $this->db()->transaction(function () use ($role, $ids) {
            $this->db()->query('DELETE FROM role_permissions WHERE role_id = ?', [$role['id']]);
            foreach ($ids as $pid) {
                $this->db()->insert('role_permissions', ['role_id' => $role['id'], 'permission_id' => $pid]);
            }
        });
        $new = $this->db()->column('SELECT p.slug FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id = ?', [$role['id']]);
        AuditService::log('role.permissions', 'role', (int) $role['id'], 'Permissions updated for ' . $role['name'], ['permissions' => $old], ['permissions' => $new]);
        Auth::flush();
        $this->flash('success', 'Permissions saved for ' . $role['name'] . '.');
        return $this->redirect('/roles');
    }
}
