<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Services\DownloadTokenService;
use App\Services\PatientService;
use App\Services\Settings;
use PHPUnit\Framework\Attributes\TestDox;

final class HttpFlowTest extends HttpTestCase
{
    #[TestDox('Login page is served with security headers (CSP, X-Frame-Options, nosniff, no-store)')]
    public function testSecurityHeaders(): void
    {
        $r = $this->get('/login');
        self::assertSame(200, $r['status']);
        self::assertStringContainsString("default-src 'self'", $r['headers']['content-security-policy']);
        self::assertSame('SAMEORIGIN', $r['headers']['x-frame-options']);
        self::assertSame('nosniff', $r['headers']['x-content-type-options']);
        self::assertStringContainsString('no-store', $r['headers']['cache-control']);
        self::assertStringContainsString('HttpOnly', implode(' ', [$r['headers']['set-cookie'] ?? '']), 'session cookie HttpOnly');
    }

    #[TestDox('State-changing requests without a valid CSRF token are rejected with 419')]
    public function testCsrf(): void
    {
        $this->get('/login');
        $r = $this->request('POST', '/login', ['email' => 'admin@test.local', 'password' => 'Admin@12345', '_token' => str_repeat('a', 64)]);
        self::assertSame(419, $r['status']);
    }

    #[TestDox('2. Staff login over HTTP redirects to the dashboard; unauthenticated access redirects to /login')]
    public function testLoginAndRedirects(): void
    {
        $r = $this->get('/patients');
        self::assertSame(302, $r['status']);
        self::assertSame('/login', $this->location($r));
        $bad = $this->staffLogin('admin@test.local', 'wrong-password');
        self::assertSame('/login', $this->location($bad));
        $ok = $this->staffLogin('admin@test.local', 'Admin@12345');
        self::assertSame(302, $ok['status']);
        self::assertSame('/patients', $this->location($ok), 'returns to the originally requested page');
        $dash = $this->get('/dashboard');
        self::assertSame(200, $dash['status']);
        self::assertStringContainsString('Total Patients', $dash['body']);
        $logout = $this->post('/logout', [], '/dashboard');
        self::assertSame('/login', $this->location($logout));
        self::assertSame(302, $this->get('/dashboard')['status']);
    }

    #[TestDox('3. RBAC over HTTP: technician gets 403 on billing, 200 on reports; accountant cannot open reports')]
    public function testRbacHttp(): void
    {
        $tech = $this->makeUser('technician');
        $this->staffLogin($tech['email'], $tech['password']);
        self::assertSame(403, $this->get('/invoices')['status']);
        self::assertSame(403, $this->get('/settings/lab')['status']);
        self::assertSame(200, $this->get('/reports')['status']);
        $acc = $this->makeUser('accountant');
        $this->cookiesReset();
        $this->staffLogin($acc['email'], $acc['password']);
        self::assertSame(403, $this->get('/reports')['status']);
        self::assertSame(200, $this->get('/invoices')['status']);
    }

    #[TestDox('Patient registration over HTTP stores the record and escapes HTML in output (XSS)')]
    public function testPatientHttpAndXss(): void
    {
        $this->staffLogin('admin@test.local', 'Admin@12345');
        $r = $this->post('/patients', ['name' => '<script>alert(1)</script> Xss', 'gender' => 'female', 'age_years' => '29', 'mobile' => '9800000101',
            'consent_given' => '1', 'notify_whatsapp' => '1', 'notify_sms' => '1', 'notify_email' => '1'], '/patients/create');
        self::assertSame(302, $r['status']);
        self::assertMatchesRegularExpression('#^/patients/\d+$#', $this->location($r));
        $page = $this->get($this->location($r));
        self::assertStringNotContainsString('<script>alert(1)</script>', $page['body']);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $page['body']);
    }

    #[TestDox('13/14. Report PDF (application/pdf) and print view are served to authorised staff and access is logged')]
    public function testPdfAndPrintHttp(): void
    {
        $rid = $this->finalizedCbcReport();
        $this->staffLogin('admin@test.local', 'Admin@12345');
        $pdf = $this->get('/reports/' . $rid . '/pdf');
        self::assertSame(200, $pdf['status']);
        self::assertSame('application/pdf', $pdf['headers']['content-type']);
        self::assertStringStartsWith('%PDF-', $pdf['body']);
        $print = $this->get('/reports/' . $rid . '/print');
        self::assertSame(200, $print['status']);
        self::assertStringContainsString('data-action="print"', $print['body']);
        self::assertGreaterThanOrEqual(2, (int) $this->db->value("SELECT COUNT(*) FROM report_access_logs WHERE report_id = ? AND access_type IN ('staff_pdf','staff_print')", [$rid]));
    }

    #[TestDox('18. Patient portal: login with mobile + password, list own reports, download own PDF')]
    public function testPatientPortal(): void
    {
        $pid = $this->makePatient(['mobile' => '9700000201']);
        (new PatientService())->enablePortal($pid, 'Portal123', $this->adminId());
        $this->db->query('UPDATE users SET must_change_password = 0 WHERE patient_id = ?', [$pid]);
        $rid = $this->finalizedCbcReport($pid);
        $uid = (string) $this->db->value('SELECT public_uid FROM reports WHERE id = ?', [$rid]);
        $number = (string) $this->db->value('SELECT report_number FROM reports WHERE id = ?', [$rid]);

        $login = $this->post('/portal/login', ['identifier' => '9700000201', 'password' => 'Portal123'], '/portal/login');
        self::assertSame('/portal', $this->location($login));
        $home = $this->get('/portal');
        self::assertSame(200, $home['status']);
        self::assertStringContainsString($number, $home['body']);
        $dl = $this->get('/portal/reports/' . $uid . '/download');
        self::assertSame(200, $dl['status']);
        self::assertStringStartsWith('%PDF-', $dl['body']);
        self::assertSame(302, $this->get('/dashboard')['status'], 'patient session cannot open staff dashboard');
    }

    #[TestDox('19. Unauthorized report access is blocked: other patient\'s report (404), staff PDF without login, sequential ids')]
    public function testUnauthorizedAccess(): void
    {
        $a = $this->makePatient(['mobile' => '9700000301']);
        $b = $this->makePatient(['mobile' => '9700000302']);
        (new PatientService())->enablePortal($a, 'Portal123', $this->adminId());
        $this->db->query('UPDATE users SET must_change_password = 0 WHERE patient_id = ?', [$a]);
        $ridB = $this->finalizedCbcReport($b);
        $uidB = (string) $this->db->value('SELECT public_uid FROM reports WHERE id = ?', [$ridB]);

        self::assertSame(302, $this->get('/reports/' . $ridB . '/pdf')['status'], 'anonymous staff PDF -> login');
        $this->post('/portal/login', ['identifier' => '9700000301', 'password' => 'Portal123'], '/portal/login');
        self::assertSame(404, $this->get('/portal/reports/' . $uidB . '/download')['status']);
        self::assertSame(404, $this->get('/portal/reports/' . $uidB)['status']);
        self::assertSame(404, $this->get('/portal/reports/' . $ridB . '/download')['status'], 'sequential ids are not accepted');
        self::assertSame(302, $this->get('/reports/' . $ridB)['status'], 'patient cannot reach staff report page');
        self::assertNotNull($this->db->value("SELECT id FROM report_access_logs WHERE report_id = ? AND access_type = 'portal_denied'", [$ridB]));
    }

    #[TestDox('15/16/17. One-time link over HTTP: landing page (GET does not consume), verified download, reuse and expiry refused')]
    public function testOneTimeLinkHttp(): void
    {
        $rid = $this->finalizedCbcReport($this->makePatient(['mobile' => '9700000401']));
        $link = (new DownloadTokenService())->create($rid, 'manual', $this->adminId());
        $path = '/r/' . $link['token'];
        $landing = $this->get($path);
        self::assertSame(200, $landing['status']);
        self::assertSame('no-referrer', $landing['headers']['referrer-policy']);
        self::assertStringContainsString('last 4 digits', $landing['body']);
        self::assertSame(200, $this->get($path)['status'], 'GET twice still valid (link previews do not burn it)');

        $wrong = $this->post($path, ['mobile_last4' => '1111'], $path);
        self::assertSame(302, $wrong['status']);
        $pdf = $this->post($path, ['mobile_last4' => '0401'], $path);
        self::assertSame(200, $pdf['status']);
        self::assertSame('application/pdf', $pdf['headers']['content-type']);
        self::assertStringStartsWith('%PDF-', $pdf['body']);

        $again = $this->get($path);
        self::assertSame(410, $again['status']);
        self::assertStringContainsString('already been used', $again['body']);

        $exp = (new DownloadTokenService())->create($rid, 'manual', $this->adminId());
        $this->db->query('UPDATE download_tokens SET expires_at = (NOW() - INTERVAL 1 HOUR) WHERE id = ?', [$exp['id']]);
        $r = $this->get('/r/' . $exp['token']);
        self::assertSame(410, $r['status']);
        self::assertStringContainsString('expired', $r['body']);
        self::assertSame(404, $this->get('/r/not-a-valid-token!')['status']);
    }

    #[TestDox('QR verification page confirms authenticity without exposing results or full name')]
    public function testQrVerification(): void
    {
        $pid = $this->makePatient(['name' => 'Meera Joshi']);
        $rid = $this->finalizedCbcReport($pid);
        $uid = (string) $this->db->value('SELECT public_uid FROM reports WHERE id = ?', [$rid]);
        $r = $this->get('/verify/' . $uid);
        self::assertSame(200, $r['status']);
        self::assertStringContainsString('genuine', $r['body']);
        self::assertStringNotContainsString('Meera Joshi', $r['body']);
        self::assertStringContainsString('M**** J****', $r['body']);
        self::assertStringNotContainsString('14.2', $r['body']);
    }

    #[TestDox('WhatsApp webhook: verify-token handshake and HMAC-SHA256 signature check')]
    public function testWebhook(): void
    {
        Settings::set('wa_webhook_verify_token', 'verify-me');
        Settings::set('wa_app_secret', 'app-secret');
        $ok = $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=verify-me&hub.challenge=12345');
        self::assertSame(200, $ok['status']);
        self::assertSame('12345', $ok['body']);
        self::assertSame(403, $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=nope&hub.challenge=1')['status']);
        $payload = ['entry' => [['changes' => [['value' => ['statuses' => [['id' => 'wamid.unknown', 'status' => 'delivered']]]]]]]];
        $bad = $this->request('POST', '/webhooks/whatsapp', $payload, ['Content-Type' => 'application/json', 'X-Hub-Signature-256' => 'sha256=bad']);
        self::assertSame(403, $bad['status']);
        $sig = 'sha256=' . hash_hmac('sha256', (string) json_encode($payload), 'app-secret');
        $good = $this->request('POST', '/webhooks/whatsapp', $payload, ['Content-Type' => 'application/json', 'X-Hub-Signature-256' => $sig]);
        self::assertSame(200, $good['status']);
        Settings::set('wa_webhook_verify_token', '');
        Settings::set('wa_app_secret', '');
    }

    #[TestDox('25. Mobile responsiveness: viewport meta, collapsible sidebar, responsive tables and breakpoints are present')]
    public function testResponsiveMarkup(): void
    {
        $this->staffLogin('admin@test.local', 'Admin@12345');
        $pages = ['/dashboard', '/patients', '/reports', '/reports/create', '/invoices', '/samples'];
        foreach ($pages as $p) {
            $r = $this->get($p);
            self::assertSame(200, $r['status'], $p);
            self::assertStringContainsString('<meta name="viewport" content="width=device-width, initial-scale=1">', $r['body'], $p);
            self::assertStringContainsString('data-sidebar-toggle', $r['body'], $p);
        }
        self::assertStringContainsString('table-responsive', $this->get('/patients')['body']);
        $css = (string) file_get_contents(dirname(__DIR__, 2) . '/public/assets/css/app.css');
        self::assertStringContainsString('@media (max-width: 991.98px)', $css);
        self::assertStringContainsString('<meta name="viewport"', $this->get('/portal/login')['body']);
    }

    #[TestDox('Full registration flow over HTTP: report + invoice + payment in one transaction')]
    public function testRegistrationFlowHttp(): void
    {
        $this->staffLogin('admin@test.local', 'Admin@12345');
        $pid = $this->makePatient();
        $r = $this->post('/reports', ['patient_id' => $pid, 'test_ids' => [$this->testId('CBC'), $this->testId('TFT')], 'collected_now' => '1',
            'create_invoice' => '1', 'discount_type' => 'fixed', 'discount_value' => '50', 'payment_amount' => '900', 'payment_method' => 'upi'], '/reports/create');
        self::assertSame(302, $r['status']);
        self::assertMatchesRegularExpression('#^/reports/\d+/edit$#', $this->location($r));
        $rid = (int) preg_replace('#\D#', '', $this->location($r));
        $inv = $this->db->fetch('SELECT i.* FROM invoices i JOIN reports r ON r.invoice_id = i.id WHERE r.id = ?', [$rid]);
        self::assertSame('900.00', $inv['total']);
        self::assertSame('paid', $inv['status']);
        $edit = $this->get('/reports/' . $rid . '/edit');
        self::assertSame(200, $edit['status']);
        self::assertStringContainsString('Hemoglobin', $edit['body']);
    }

    #[TestDox('Smoke test: every staff screen renders (HTTP 200, no PHP errors) for a super admin')]
    public function testAllPagesRender(): void
    {
        $pid = $this->makePatient(['email' => 'smoke@example.test']);
        $rid = $this->finalizedCbcReport($pid);
        $draft = $this->makeReport(['LFT', 'URM'], $pid);
        $inv = (new \App\Services\BillingService())->createInvoice(['patient_id' => $pid, 'test_ids' => [$this->testId('CBC')], 'payment_amount' => 100, 'payment_method' => 'cash'], $this->adminId());
        $pay = (int) $this->db->value('SELECT id FROM payments WHERE invoice_id = ?', [$inv]);
        $docId = $this->db->insert('doctors', ['name' => 'Dr. Smoke']);
        $userId = $this->makeUser('pathologist')['id'];
        $sample = (int) $this->db->value('SELECT id FROM samples WHERE report_id = ?', [$draft]);
        $notif = (new \App\Services\Notifications\NotificationService())->queue('sms', 'report_ready', '9800000000', ['patient_name' => 'X'], ['report_id' => $rid, 'needs_link' => true]);
        $ver = (int) $this->db->value('SELECT id FROM report_versions WHERE report_id = ?', [$rid]);
        $tpl = (int) $this->db->value('SELECT id FROM report_templates ORDER BY id LIMIT 1');
        $this->staffLogin('admin@test.local', 'Admin@12345');
        $pages = ['/dashboard', '/profile', '/profile/password', '/users', '/users/create', "/users/{$userId}/edit", '/roles',
            '/patients', '/patients?archived=1', '/patients/create', "/patients/{$pid}", "/patients/{$pid}/edit", "/patients/{$pid}/print",
            '/doctors', '/doctors/create', "/doctors/{$docId}", "/doctors/{$docId}/edit", '/test-categories', '/tests', '/tests/create',
            '/tests/' . $this->testId('CBC'), '/tests/' . $this->testId('CBC') . '/edit', '/packages', '/packages/create', '/packages/1/edit',
            '/reports', '/reports?status=pending', '/reports/create', "/reports/create?patient_id={$pid}", "/reports/{$rid}", "/reports/{$rid}/history",
            "/reports/{$draft}", "/reports/{$draft}/edit", '/samples', '/samples?status=all', "/samples/{$sample}/label",
            '/invoices', '/invoices/create', "/invoices/{$inv}", "/invoices/{$inv}/print", "/invoices/{$inv}/receipts/{$pay}",
            '/billing/daily', '/billing/monthly', '/billing/doctors', '/notifications', "/notifications/{$notif}", '/notification-templates',
            '/settings/lab', '/settings/general', '/settings/report', '/settings/invoice', '/settings/whatsapp', '/settings/sms', '/settings/email', '/settings/security',
            '/report-templates', '/report-templates/create', "/report-templates/{$tpl}/edit", "/report-templates/{$tpl}/preview",
            '/audit-logs', '/login-logs', '/access-logs', '/backups'];
        foreach ($pages as $p) {
            $r = $this->get($p);
            self::assertSame(200, $r['status'], "GET {$p} returned {$r['status']}: " . mb_substr(strip_tags($r['body']), 0, 300));
            self::assertStringNotContainsString('Fatal error', $r['body'], $p);
            self::assertStringNotContainsString('Warning:', $r['body'], $p);
            self::assertStringNotContainsString('Notice:', $r['body'], $p);
        }
        foreach (["/reports/{$rid}/pdf", "/reports/{$rid}/pdf?letterhead=1", "/reports/{$rid}/versions/{$ver}/pdf", "/invoices/{$inv}/pdf", "/report-templates/{$tpl}/preview?format=pdf"] as $p) {
            $r = $this->get($p);
            self::assertSame(200, $r['status'], $p);
            self::assertStringStartsWith('%PDF-', $r['body'], $p);
        }
        self::assertSame(200, $this->get('/billing/monthly?export=csv')['status']);
    }

    private function cookiesReset(): void
    {
        $this->setUp();
    }
}
