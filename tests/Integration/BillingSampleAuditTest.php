<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\ValidationException;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\BillingService;
use App\Services\SampleService;
use App\Services\Settings;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

final class BillingSampleAuditTest extends TestCase
{
    #[TestDox('23. Billing: invoice totals with package pricing, % discount and tax; payments, receipts, dues')]
    public function testInvoiceAndPayments(): void
    {
        $this->setSetting('tax_enabled', '1');
        $this->setSetting('tax_rate', '18');
        $pid = $this->makePatient();
        $pkg = (int) $this->db->value("SELECT id FROM test_packages WHERE code='PKG-DIAB'");
        $svc = new BillingService();
        // Package (499) covers FBS - which must not be billed twice; plus CBC (350)
        $inv = $svc->createInvoice(['patient_id' => $pid, 'package_ids' => [$pkg], 'test_ids' => [$this->testId('FBS'), $this->testId('CBC')],
            'discount_type' => 'percent', 'discount_value' => 10], $this->adminId());
        $i = $this->db->fetch('SELECT * FROM invoices WHERE id = ?', [$inv]);
        self::assertMatchesRegularExpression('/^INV-\d{4}-\d{6}$/', $i['invoice_number']);
        self::assertSame('849.00', $i['subtotal']);
        self::assertSame('84.90', $i['discount_amount']);
        self::assertSame('137.54', $i['tax_amount']);
        self::assertSame('901.64', $i['total']);
        self::assertSame('unpaid', $i['status']);
        self::assertSame(2, (int) $this->db->value('SELECT COUNT(*) FROM invoice_items WHERE invoice_id = ?', [$inv]));

        $svc->recordPayment($inv, 500, 'upi', 'UTR123', null, $this->adminId());
        self::assertSame('partial', $this->db->value('SELECT status FROM invoices WHERE id = ?', [$inv]));
        self::assertSame('401.64', $this->db->value('SELECT due_amount FROM invoices WHERE id = ?', [$inv]));
        try {
            $svc->recordPayment($inv, 1000, 'cash', null, null, $this->adminId());
            self::fail('overpayment must be refused');
        } catch (ValidationException) {
        }
        $svc->recordPayment($inv, 401.64, 'card', null, null, $this->adminId());
        self::assertSame('paid', $this->db->value('SELECT status FROM invoices WHERE id = ?', [$inv]));
        self::assertMatchesRegularExpression('/^RCP-\d{4}-\d{6}$/', (string) $this->db->value('SELECT receipt_number FROM payments WHERE invoice_id = ? LIMIT 1', [$inv]));
        $this->setSetting('tax_enabled', '0');
    }

    #[TestDox('Refunds are capped at the amount collected; cancellation requires a full refund first')]
    public function testRefundAndCancel(): void
    {
        $svc = new BillingService();
        $inv = $svc->createInvoice(['patient_id' => $this->makePatient(), 'test_ids' => [$this->testId('CBC')], 'payment_amount' => 350, 'payment_method' => 'cash'], $this->adminId());
        try {
            $svc->cancel($inv, 'Test cancelled', $this->adminId());
            self::fail('cannot cancel a paid invoice');
        } catch (ValidationException) {
        }
        try {
            $svc->refund($inv, 400, 'cash', 'Too much', $this->adminId());
            self::fail('refund > paid must fail');
        } catch (ValidationException) {
        }
        $svc->refund($inv, 350, 'cash', 'Sample could not be collected', $this->adminId());
        self::assertSame('refunded', $this->db->value('SELECT status FROM invoices WHERE id = ?', [$inv]));
        $svc->cancel($inv, 'Patient left', $this->adminId());
        self::assertSame('cancelled', $this->db->value('SELECT status FROM invoices WHERE id = ?', [$inv]));
    }

    #[TestDox('Daily and monthly collection reports aggregate payments by method, net of refunds')]
    public function testCollectionReports(): void
    {
        $svc = new BillingService();
        $before = $svc->dailyCollection(date('Y-m-d'));
        $inv = $svc->createInvoice(['patient_id' => $this->makePatient(), 'test_ids' => [$this->testId('LFT')], 'payment_amount' => 600, 'payment_method' => 'upi'], $this->adminId());
        $svc->refund($inv, 100, 'upi', 'Discount after billing', $this->adminId());
        $after = $svc->dailyCollection(date('Y-m-d'));
        self::assertEqualsWithDelta(600, $after['by_method']['upi']['payment'] - $before['by_method']['upi']['payment'], 0.001);
        self::assertEqualsWithDelta(500, $after['net'] - $before['net'], 0.001);
        $month = $svc->monthlyCollection(date('Y-m'));
        self::assertCount((int) date('t'), $month['days']);
        self::assertGreaterThanOrEqual(500, $month['totals']['net']);
    }

    #[TestDox('Sample tracking enforces the status flow and requires a rejection reason')]
    public function testSampleFlow(): void
    {
        $rid = (new \App\Services\ReportService())->create(['patient_id' => $this->makePatient(), 'test_ids' => [$this->testId('URM')]], $this->adminId());
        $sid = (int) $this->db->value('SELECT id FROM samples WHERE report_id = ?', [$rid]);
        $svc = new SampleService();
        self::assertSame('pending_collection', $this->db->value('SELECT status FROM samples WHERE id = ?', [$sid]));
        try {
            $svc->transition($sid, 'completed', $this->adminId());
            self::fail('cannot jump to completed');
        } catch (ValidationException) {
        }
        $svc->transition($sid, 'collected', $this->adminId());
        $svc->transition($sid, 'received', $this->adminId());
        self::assertNotNull($this->db->value('SELECT sample_received_at FROM reports WHERE id = ?', [$rid]));
        try {
            $svc->transition($sid, 'rejected', $this->adminId());
            self::fail('reason required');
        } catch (ValidationException) {
        }
        $svc->transition($sid, 'rejected', $this->adminId(), ['reason' => 'Hemolysed sample']);
        self::assertSame('Hemolysed sample', $this->db->value('SELECT rejection_reason FROM samples WHERE id = ?', [$sid]));
        $svc->transition($sid, 'pending_collection', $this->adminId());
        self::assertSame('pending_collection', $this->db->value('SELECT status FROM samples WHERE id = ?', [$sid]));
    }

    #[TestDox('24. Audit logs record who did what, before/after values, and redact secrets')]
    public function testAuditLogs(): void
    {
        $rid = $this->finalizedCbcReport();
        $actions = $this->db->column("SELECT action FROM audit_logs WHERE entity_type='report' AND entity_id = ? ORDER BY id", [$rid]);
        self::assertSame(['report.create', 'report.results_saved', 'report.submitted', 'report.verified', 'report.finalized'], $actions);
        $row = $this->db->fetch("SELECT * FROM audit_logs WHERE action='report.results_saved' AND entity_id = ?", [$rid]);
        self::assertSame($this->adminId(), (int) $row['user_id']);
        self::assertStringContainsString('14.2', (string) $row['new_values']);

        AuditService::log('test.secret', 'settings', null, 'x', null, ['wa_access_token' => 'SHOULD-NOT-APPEAR', 'password' => 'p@ss', 'other' => 'ok'], $this->adminId());
        $nv = (string) $this->db->value("SELECT new_values FROM audit_logs WHERE action='test.secret' ORDER BY id DESC LIMIT 1");
        self::assertStringNotContainsString('SHOULD-NOT-APPEAR', $nv);
        self::assertStringNotContainsString('p@ss', $nv);
        self::assertStringContainsString('ok', $nv);
    }

    #[TestDox('API secrets are stored encrypted in laboratory_settings')]
    public function testSecretsEncrypted(): void
    {
        Settings::set('wa_access_token', 'EAAG-real-looking-token');
        Settings::flush();
        $raw = (string) $this->db->value("SELECT setting_value FROM laboratory_settings WHERE setting_key='wa_access_token'");
        self::assertStringStartsWith('enc:v1:', $raw);
        self::assertStringNotContainsString('EAAG', $raw);
        self::assertSame('EAAG-real-looking-token', Settings::get('wa_access_token'));
        Settings::set('wa_access_token', '');
    }

    #[TestDox('Database backup creates a gzip SQL dump that can be listed and contains the schema')]
    public function testBackup(): void
    {
        $svc = new BackupService();
        $name = $svc->create($this->adminId());
        $path = $svc->path($name);
        self::assertNotNull($path);
        $sql = (string) gzdecode((string) file_get_contents($path));
        self::assertStringContainsString('CREATE TABLE `reports`', $sql);
        self::assertStringContainsString('INSERT INTO `tests`', $sql);
        self::assertNull($svc->path('../../.env'), 'path traversal blocked');
        self::assertTrue($svc->delete($name));
    }
}
