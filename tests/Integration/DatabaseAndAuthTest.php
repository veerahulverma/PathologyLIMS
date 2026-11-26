<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\PasswordService;
use App\Services\Seeder;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

final class DatabaseAndAuthTest extends TestCase
{
    #[TestDox('1. Database connection works (MySQL 8, utf8mb4) and all schema tables exist')]
    public function testDatabaseConnection(): void
    {
        self::assertMatchesRegularExpression('/^8\./', (string) $this->db->value('SELECT VERSION()'));
        $tables = $this->db->column('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()');
        foreach (Seeder::LIMS_TABLES as $t) {
            self::assertContains($t, $tables, "Missing table {$t}");
        }
        self::assertSame('utf8mb4', $this->db->value("SELECT @@character_set_connection"));
    }

    #[TestDox('Seed data: 7 roles, permissions, 40+ tests with parameters and configurable reference ranges')]
    public function testSeedData(): void
    {
        self::assertSame(7, (int) $this->db->value('SELECT COUNT(*) FROM roles'));
        self::assertGreaterThanOrEqual(30, (int) $this->db->value('SELECT COUNT(*) FROM permissions'));
        self::assertGreaterThanOrEqual(40, (int) $this->db->value('SELECT COUNT(*) FROM tests'));
        self::assertGreaterThanOrEqual(100, (int) $this->db->value('SELECT COUNT(*) FROM reference_ranges'));
        self::assertSame(20, (int) $this->db->value("SELECT COUNT(*) FROM test_parameters p JOIN tests t ON t.id=p.test_id WHERE t.code='CBC'"), '14 measured + 5 absolute counts + smear');
    }

    #[TestDox('2. Admin login succeeds with correct password (bcrypt hash) and is logged in login_logs')]
    public function testAdminLogin(): void
    {
        $hash = (string) $this->db->value("SELECT password_hash FROM users WHERE email='admin@test.local'");
        self::assertStringStartsWith('$2y$', $hash);
        $res = Auth::attemptStaff('ADMIN@test.local', 'Admin@12345', '10.0.0.1', 'phpunit');
        self::assertTrue($res['ok']);
        self::assertSame($this->adminId(), Auth::id());
        self::assertSame(1, (int) $this->db->value("SELECT success FROM login_logs WHERE identifier='admin@test.local' ORDER BY id DESC LIMIT 1"));
        self::assertTrue(Auth::isSuperAdmin());
    }

    #[TestDox('Login with wrong password or inactive account is rejected with a generic message')]
    public function testLoginFailures(): void
    {
        self::assertFalse(Auth::attemptStaff('admin@test.local', 'wrong', '10.0.0.2', 'phpunit')['ok']);
        self::assertFalse(Auth::attemptStaff('nobody@test.local', 'x', '10.0.0.2', 'phpunit')['ok']);
        $u = $this->makeUser('receptionist', ['is_active' => 0]);
        $r = Auth::attemptStaff($u['email'], $u['password'], '10.0.0.3', 'phpunit');
        self::assertFalse($r['ok']);
        self::assertStringContainsString('deactivated', $r['message']);
    }

    #[TestDox('Login rate limiting locks the account after the configured number of failures')]
    public function testRateLimiting(): void
    {
        $u = $this->makeUser('technician');
        for ($i = 0; $i < 5; $i++) {
            Auth::attemptStaff($u['email'], 'bad-' . $i, '10.9.9.' . $i, 'phpunit');
        }
        $res = Auth::attemptStaff($u['email'], $u['password'], '10.9.9.99', 'phpunit');
        self::assertFalse($res['ok'], 'correct password must still be refused while locked');
        self::assertStringContainsString('Too many failed attempts', $res['message']);
    }

    #[TestDox('Password change enforces current password, confirmation and strength; reset tokens are single-use')]
    public function testPasswordFlows(): void
    {
        $u = $this->makeUser('accountant');
        $svc = new PasswordService();
        try {
            $svc->change($u['id'], 'wrong', 'NewPass123', 'NewPass123');
            self::fail('expected exception');
        } catch (ValidationException) {
        }
        try {
            $svc->change($u['id'], 'Secret123', 'weak', 'weak');
            self::fail('expected exception');
        } catch (ValidationException) {
        }
        $svc->change($u['id'], 'Secret123', 'NewPass123', 'NewPass123');
        self::assertTrue(password_verify('NewPass123', (string) $this->db->value('SELECT password_hash FROM users WHERE id = ?', [$u['id']])));

        $this->setSetting('mail_enabled', '1');
        $svc->requestStaffReset($u['email'], '127.0.0.1');
        self::assertCount(1, $this->mail->sent, 'reset email sent via mocked SMTP transport');
        preg_match('#/reset-password/([A-Za-z0-9_-]+)#', $this->mail->sent[0]['html'], $m);
        $token = $m[1];
        self::assertNull($this->db->value('SELECT id FROM password_resets WHERE token_hash = ?', [$token]), 'raw token never stored');
        self::assertStringNotContainsString($token, (string) $this->db->value('SELECT body FROM notifications ORDER BY id DESC LIMIT 1'));
        $svc->resetWithToken($token, 'Another123', 'Another123');
        $this->expectException(ValidationException::class);
        $svc->resetWithToken($token, 'Third1234', 'Third1234');
    }
}
