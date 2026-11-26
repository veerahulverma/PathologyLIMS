<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Services\BillingService;
use App\Services\Crypto;
use App\Services\DownloadTokenService;
use App\Services\PdfService;
use App\Services\ReportService;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

final class PdfAndDownloadTest extends TestCase
{
    #[TestDox('13. PDF generation produces a valid A4 PDF (combined, individual test, letterhead, draft watermark)')]
    public function testPdfGeneration(): void
    {
        $rid = $this->finalizedCbcReport();
        $svc = new PdfService();
        $pdf = $svc->finalizedPdf($rid);
        self::assertStringStartsWith('%PDF-', $pdf);
        self::assertMatchesRegularExpression('#/MediaBox \[0\.0+ 0\.0+ 595\.2#', $pdf, 'A4 page size');
        $draftId = $this->makeReport(['CBC', 'LFT']);
        $html = $svc->reportHtml($draftId);
        self::assertStringContainsString('DRAFT - NOT VALID', $html);
        self::assertStringContainsString('Complete Blood Count', $html);
        $rt = (int) $this->db->value("SELECT id FROM report_tests WHERE report_id = ? AND test_code='LFT'", [$draftId]);
        $single = $svc->reportHtml($draftId, ['tests' => [$rt]]);
        self::assertStringContainsString('Liver Function', $single);
        self::assertStringNotContainsString('Complete Blood Count', $single);
        self::assertStringStartsWith('%PDF-', $svc->renderReport($draftId, ['letterhead' => true]));
        self::assertStringNotContainsString('class="lab-header"', $svc->reportHtml($draftId, ['letterhead' => true]));
    }

    #[TestDox('14. Print view renders the same template with a print button and print-friendly CSS')]
    public function testPrintView(): void
    {
        $rid = $this->finalizedCbcReport();
        $html = (new PdfService())->reportHtml($rid, ['print' => true]);
        self::assertStringContainsString('data-action="print"', $html);
        self::assertStringContainsString('@media print', $html);
        self::assertStringContainsString('js/print.js', $html);
        self::assertStringNotContainsString('DRAFT', $html);
        self::assertStringContainsString('<img src="data:image/png;base64,', $html, 'QR code embedded');
    }

    #[TestDox('Invoice and receipt PDFs render')]
    public function testInvoicePdf(): void
    {
        $pid = $this->makePatient();
        $inv = (new BillingService())->createInvoice(['patient_id' => $pid, 'test_ids' => [$this->testId('CBC')], 'payment_amount' => 100, 'payment_method' => 'cash'], $this->adminId());
        self::assertStringStartsWith('%PDF-', (new PdfService())->renderInvoice($inv));
        $payId = (int) $this->db->value('SELECT id FROM payments WHERE invoice_id = ?', [$inv]);
        self::assertStringContainsString('PAYMENT RECEIPT', (new PdfService())->invoiceHtml($inv, 'receipt', $payId));
    }

    #[TestDox('15. One-time link: random token, only SHA-256 stored, downloads exactly once')]
    public function testOneTimeLink(): void
    {
        $rid = $this->finalizedCbcReport();
        $svc = new DownloadTokenService();
        $link = $svc->create($rid, 'manual', $this->adminId());
        self::assertSame(43, strlen($link['token']));
        self::assertNull($this->db->value('SELECT id FROM download_tokens WHERE token_hash = ?', [$link['token']]), 'raw token not stored');
        self::assertNotNull($this->db->value('SELECT id FROM download_tokens WHERE token_hash = ?', [Crypto::hashToken($link['token'])]));
        self::assertStringNotContainsString((string) $rid, substr($link['url'], strrpos($link['url'], '/') + 1), 'URL does not expose the sequential report id');
        self::assertTrue($svc->inspect($link['token'])['ok']);
        self::assertSame($rid, $svc->consume($link['token'], '127.0.0.1'));
        self::assertNotNull($this->db->value('SELECT used_at FROM download_tokens WHERE id = ?', [$link['id']]));
    }

    #[TestDox('16. Expired link is refused')]
    public function testExpiredLink(): void
    {
        $rid = $this->finalizedCbcReport();
        $svc = new DownloadTokenService();
        $link = $svc->create($rid, 'manual', $this->adminId(), 1);
        $this->db->query('UPDATE download_tokens SET expires_at = (NOW() - INTERVAL 1 MINUTE) WHERE id = ?', [$link['id']]);
        self::assertSame('expired', $svc->inspect($link['token'])['reason']);
        self::assertNull($svc->consume($link['token'], '127.0.0.1'));
    }

    #[TestDox('17. Reused link is refused; amendment/cancellation revokes outstanding links; wrong mobile digits revoke after 5 tries')]
    public function testReusedAndRevokedLink(): void
    {
        $rid = $this->finalizedCbcReport($this->makePatient(['mobile' => '9811122233']));
        $svc = new DownloadTokenService();
        $link = $svc->create($rid);
        self::assertSame($rid, $svc->consume($link['token'], '127.0.0.1'));
        self::assertNull($svc->consume($link['token'], '127.0.0.1'), 'second use denied');
        self::assertSame('used', $svc->inspect($link['token'])['reason']);

        $l2 = $svc->create($rid);
        $row = $svc->inspect($l2['token'])['token'];
        self::assertTrue($svc->checkVerification($row, '2233'));
        for ($i = 0; $i < 5; $i++) {
            self::assertFalse($svc->checkVerification($row, '0000'));
        }
        self::assertSame('revoked', $svc->inspect($l2['token'])['reason']);

        $l3 = $svc->create($rid);
        (new ReportService())->amend($rid, 'Correction of results', $this->adminId());
        self::assertFalse($svc->inspect($l3['token'])['ok'], 'links revoked when report re-opened');
        $this->expectException(\App\Core\ValidationException::class);
        $svc->create($rid);
    }

    #[TestDox('Invalid / forged tokens are rejected without database errors')]
    public function testForgedToken(): void
    {
        $svc = new DownloadTokenService();
        self::assertSame('invalid', $svc->inspect('short')['reason']);
        self::assertSame('invalid', $svc->inspect(Crypto::randomToken())['reason']);
        self::assertSame('invalid', $svc->inspect("' OR 1=1 --")['reason']);
    }
}
