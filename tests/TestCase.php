<?php
declare(strict_types=1);

namespace Tests;

use App\Core\App;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Services\Notifications\ArrayMailTransport;
use App\Services\Notifications\FakeHttpClient;
use App\Services\Notifications\HttpClient;
use App\Services\Notifications\MailTransport;
use App\Services\PatientService;
use App\Services\ReportService;
use App\Services\Settings;
use PHPUnit\Framework\TestCase as Base;

abstract class TestCase extends Base
{
    protected Database $db;
    protected FakeHttpClient $http;
    protected ArrayMailTransport $mail;
    private static int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = Database::instance();
        $this->http = new FakeHttpClient();
        $this->mail = new ArrayMailTransport();
        App::bind(HttpClient::class, $this->http);
        App::bind(MailTransport::class, $this->mail);
        Session::reset();
        Auth::flush();
        Settings::flush();
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    }

    protected function tearDown(): void
    {
        $this->db->rollBack();
        Auth::flush();
        parent::tearDown();
    }

    protected static function uniq(): int
    {
        return ++self::$seq + random_int(1000, 99999);
    }

    protected function adminId(): int
    {
        return (int) $this->db->value("SELECT id FROM users WHERE email = 'admin@test.local'");
    }

    /** Create a staff user with the given role slug. */
    protected function makeUser(string $role, array $extra = []): array
    {
        $roleId = (int) $this->db->value('SELECT id FROM roles WHERE slug = ?', [$role]);
        $email = $role . self::uniq() . '@test.local';
        $id = $this->db->insert('users', array_merge([
            'role_id' => $roleId, 'name' => ucfirst($role) . ' User', 'email' => $email,
            'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT), 'is_active' => 1,
        ], $extra));
        return ['id' => $id, 'email' => $email, 'password' => 'Secret123'];
    }

    protected function loginAs(int $userId): void
    {
        Session::reset();
        $_SESSION = [];
        Session::set('staff_uid', $userId);
        Session::set('_last_activity', time());
        Auth::flush();
    }

    protected function makePatient(array $overrides = []): int
    {
        return (new PatientService())->create(array_merge([
            'name' => 'Test Patient ' . self::uniq(), 'gender' => 'male', 'age_years' => '35',
            'mobile' => '98' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT), 'consent_given' => '1',
        ], $overrides), $this->adminId());
    }

    protected function testId(string $code): int
    {
        return (int) $this->db->value('SELECT id FROM tests WHERE code = ?', [$code]);
    }

    protected function makeReport(array $testCodes, ?int $patientId = null): int
    {
        return (new ReportService())->create([
            'patient_id' => $patientId ?? $this->makePatient(),
            'test_ids' => array_map(fn ($c) => $this->testId($c), $testCodes),
            'sample_collected_at' => date('Y-m-d H:i'),
        ], $this->adminId());
    }

    /** Map of parameter_code => result id for a report (first occurrence). */
    protected function resultIds(int $reportId): array
    {
        $out = [];
        foreach ($this->db->fetchAll('SELECT id, parameter_code FROM report_results WHERE report_id = ? ORDER BY id', [$reportId]) as $r) {
            $out[$r['parameter_code']] ??= (int) $r['id'];
        }
        return $out;
    }

    protected function resultRow(int $reportId, string $code): array
    {
        return $this->db->fetch('SELECT * FROM report_results WHERE report_id = ? AND parameter_code = ? ORDER BY id LIMIT 1', [$reportId, $code]);
    }

    /** Enter CBC values and take the report all the way to finalized. */
    protected function finalizedCbcReport(?int $patientId = null): int
    {
        $rid = $this->makeReport(['CBC'], $patientId);
        $ids = $this->resultIds($rid);
        $vals = ['HB' => '14.2', 'WBC' => '7.5', 'RBC' => '5.0', 'PCV' => '44', 'PLT' => '250', 'NEUT' => '60', 'LYMPH' => '30', 'MONO' => '6', 'EOS' => '3', 'BASO' => '1'];
        $in = [];
        foreach ($vals as $code => $v) {
            $in[$ids[$code]] = $v;
        }
        $svc = new ReportService();
        $svc->saveResults($rid, ['results' => $in], $this->adminId());
        $svc->submit($rid, $this->adminId());
        $svc->verify($rid, $this->adminId());
        $svc->finalize($rid, $this->adminId(), false);
        return $rid;
    }

    protected function setSetting(string $key, string $value): void
    {
        Settings::set($key, $value);
        Settings::flush();
    }
}
