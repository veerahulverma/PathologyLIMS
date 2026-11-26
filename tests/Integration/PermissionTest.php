<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Middleware\RequirePermission;
use App\Core\Response;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

final class PermissionTest extends TestCase
{
    #[TestDox('3. Role-based permissions: each role only gets its permitted modules')]
    public function testRoleMatrix(): void
    {
        $matrix = [
            'receptionist' => ['yes' => ['patients.create', 'reports.create', 'billing.payment', 'samples.manage'], 'no' => ['reports.verify', 'reports.finalize', 'settings.manage', 'billing.refund', 'users.manage']],
            'pathologist'  => ['yes' => ['reports.verify', 'reports.finalize', 'reports.amend', 'tests.manage'], 'no' => ['billing.view', 'users.manage', 'backup.manage']],
            'technician'   => ['yes' => ['reports.edit', 'samples.manage'], 'no' => ['reports.verify', 'reports.finalize', 'billing.view', 'patients.create']],
            'accountant'   => ['yes' => ['billing.view', 'billing.refund', 'billing.reports'], 'no' => ['reports.view', 'reports.edit', 'tests.manage']],
            'lab_admin'    => ['yes' => ['settings.manage', 'users.manage', 'reports.finalize'], 'no' => ['roles.manage', 'backup.manage']],
        ];
        foreach ($matrix as $role => $exp) {
            $u = $this->makeUser($role);
            $this->loginAs($u['id']);
            foreach ($exp['yes'] as $p) {
                self::assertTrue(Auth::can($p), "{$role} should have {$p}");
            }
            foreach ($exp['no'] as $p) {
                self::assertFalse(Auth::can($p), "{$role} must NOT have {$p}");
            }
        }
        $this->loginAs($this->adminId());
        self::assertTrue(Auth::can('anything.at.all'), 'super admin bypass');
    }

    #[TestDox('Patient accounts can never authenticate as staff (separate guard)')]
    public function testPatientCannotBeStaff(): void
    {
        $pid = $this->makePatient(['mobile' => '9123400001']);
        (new \App\Services\PatientService())->enablePortal($pid, 'Portal123', $this->adminId());
        $res = Auth::attemptStaff('9123400001', 'Portal123', '10.1.1.1', 'phpunit');
        self::assertFalse($res['ok']);
        $uid = (int) $this->db->value('SELECT id FROM users WHERE patient_id = ?', [$pid]);
        $this->loginAs($uid);
        self::assertNull(Auth::user(), 'patient session must not resolve to a staff user');
    }

    #[TestDox('Permission middleware returns 403 and writes a security audit entry when access is denied')]
    public function testMiddlewareDenies(): void
    {
        $u = $this->makeUser('technician');
        $this->loginAs($u['id']);
        $req = new Request('GET', '/invoices', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        try {
            (new RequirePermission())->handle($req, fn () => Response::html('ok'), 'billing.view');
            self::fail('expected 403');
        } catch (HttpException $e) {
            self::assertSame(403, $e->status);
        }
        self::assertSame('security.forbidden', $this->db->value('SELECT action FROM audit_logs ORDER BY id DESC LIMIT 1'));
        $ok = (new RequirePermission())->handle($req, fn () => Response::html('ok'), 'reports.edit');
        self::assertSame(200, $ok->status());
    }

    #[TestDox('Revoking a permission takes effect immediately (no stale session permissions)')]
    public function testRevocationImmediate(): void
    {
        $u = $this->makeUser('receptionist');
        $this->loginAs($u['id']);
        self::assertTrue(Auth::can('reports.create'));
        $roleId = (int) $this->db->value("SELECT id FROM roles WHERE slug='receptionist'");
        $permId = (int) $this->db->value("SELECT id FROM permissions WHERE slug='reports.create'");
        $this->db->query('DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?', [$roleId, $permId]);
        Auth::flush();
        self::assertFalse(Auth::can('reports.create'));
        $this->db->insert('role_permissions', ['role_id' => $roleId, 'permission_id' => $permId]);
    }
}
