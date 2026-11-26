<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Database;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Dompdf\Dompdf;
use Dompdf\Options;

/** A4 PDF generation (Dompdf) for reports, invoices and receipts. Remote resources are disabled. */
final class PdfService
{
    public const FONTS = ['DejaVu Sans' => 'DejaVu Sans', 'DejaVu Serif' => 'DejaVu Serif', 'Helvetica' => 'Helvetica', 'Times' => 'Times New Roman', 'Courier' => 'Courier'];

    public function __construct(private ?Database $db = null)
    {
        $this->db ??= Database::instance();
    }

    public static function layout(?int $templateId): array
    {
        $base = require BASE_PATH . '/database/seeds/base.php';
        $default = $base['templates'][0]['layout'];
        $row = $templateId ? Database::instance()->fetch('SELECT layout FROM report_templates WHERE id = ?', [$templateId]) : null;
        $row ??= Database::instance()->fetch('SELECT layout FROM report_templates ORDER BY is_default DESC, id LIMIT 1');
        $layout = $row ? (json_decode((string) $row['layout'], true) ?: []) : [];
        return array_merge($default, $layout);
    }

    /** Collect everything the report template needs. */
    public function reportData(int $reportId, array $options = []): array
    {
        $svc = new ReportService($this->db);
        $report = $svc->find($reportId);
        if (!$report) {
            throw new \RuntimeException('Report not found');
        }
        $layout = array_merge(self::layout($options['template_id'] ?? ($report['template_id'] ? (int) $report['template_id'] : null)), $options['layout'] ?? []);
        if (!empty($options['letterhead'])) {
            $layout['show_header'] = 0;
            $layout['show_footer'] = 0;
            $layout['header_height'] = max(30, (int) $layout['header_height']);
        }
        $signer = $report['finalizer_name'] ? 'finalizer' : ($report['verifier_name'] ? 'verifier' : null);
        return [
            'report'     => $report,
            'tests'      => $svc->testsWithResults($reportId, $options['tests'] ?? null),
            'layout'     => $layout,
            'lab'        => self::labInfo(),
            'logo'       => self::imageDataUri(Settings::get('lab_logo')),
            'stamp'      => self::imageDataUri(Settings::get('lab_stamp')),
            'signature'  => $signer ? self::imageDataUri($report[$signer . '_signature']) : null,
            'signer'     => $signer ? [
                'name' => $report[$signer . '_name'], 'qualification' => $report[$signer . '_qualification'],
                'designation' => $report[$signer . '_designation'], 'registration_no' => $report[$signer . '_registration_no'],
            ] : null,
            'qr'         => !empty($layout['show_qr']) ? self::qrDataUri(url('/verify/' . $report['public_uid'])) : null,
            'watermark'  => $report['status'] === 'cancelled' ? 'CANCELLED' : ($report['status'] !== 'finalized' ? 'DRAFT - NOT VALID' : null),
            'isPrint'    => !empty($options['print']),
        ];
    }

    public function reportHtml(int $reportId, array $options = []): string
    {
        return self::renderTemplate('report', $this->reportData($reportId, $options));
    }

    public function renderReport(int $reportId, array $options = []): string
    {
        $data = $this->reportData($reportId, $options);
        return $this->toPdf(self::renderTemplate('report', $data), $data['layout'], (bool) $data['layout']['show_page_numbers'], $data['report']['report_number']);
    }

    /** Write the immutable PDF for a finalized version; returns [relative path, sha256]. */
    public function storeVersion(int $reportId, int $version): array
    {
        $number = (string) $this->db->value('SELECT report_number FROM reports WHERE id = ?', [$reportId]);
        $pdf = $this->renderReport($reportId);
        $dir = 'reports/' . date('Y/m');
        if (!is_dir(storage_path($dir))) {
            mkdir(storage_path($dir), 0750, true);
        }
        $rel = $dir . '/' . preg_replace('/[^A-Za-z0-9_-]/', '_', $number) . '_v' . $version . '_' . bin2hex(random_bytes(4)) . '.pdf';
        file_put_contents(storage_path($rel), $pdf, LOCK_EX);
        return [$rel, hash('sha256', $pdf)];
    }

    /**
     * PDF bytes for a finalized report: the archived file of the current (or requested) version.
     * Falls back to re-rendering from the locked data if the file is missing.
     */
    public function finalizedPdf(int $reportId, ?int $version = null): string
    {
        $report = $this->db->fetch('SELECT id, status, current_version FROM reports WHERE id = ?', [$reportId]);
        $v = $version ?? (int) $report['current_version'];
        $row = $this->db->fetch('SELECT pdf_path, pdf_sha256 FROM report_versions WHERE report_id = ? AND version_no = ?', [$reportId, $v]);
        if ($row && $row['pdf_path'] && is_file(storage_path($row['pdf_path']))) {
            $bytes = (string) file_get_contents(storage_path($row['pdf_path']));
            if (!$row['pdf_sha256'] || hash_equals($row['pdf_sha256'], hash('sha256', $bytes))) {
                return $bytes;
            }
            \App\Core\Logger::error('Archived PDF hash mismatch for report ' . $reportId . ' v' . $v);
        }
        if ($version !== null && $version !== (int) $report['current_version']) {
            throw new \RuntimeException('Archived PDF for this version is not available.');
        }
        return $this->renderReport($reportId);
    }

    public function invoiceHtml(int $invoiceId, string $kind = 'invoice', ?int $paymentId = null): string
    {
        $billing = new BillingService($this->db);
        $invoice = $billing->find($invoiceId);
        if (!$invoice) {
            throw new \RuntimeException('Invoice not found');
        }
        return self::renderTemplate($kind, [
            'invoice'  => $invoice,
            'items'    => $billing->items($invoiceId),
            'payments' => $billing->payments($invoiceId),
            'payment'  => $paymentId ? $this->db->fetch('SELECT p.*, u.name AS received_by_name FROM payments p LEFT JOIN users u ON u.id=p.received_by WHERE p.id = ? AND p.invoice_id = ?', [$paymentId, $invoiceId]) : null,
            'lab'      => self::labInfo(),
            'logo'     => self::imageDataUri(Settings::get('lab_logo')),
            'layout'   => self::layout(null),
        ]);
    }

    public function renderInvoice(int $invoiceId, string $kind = 'invoice', ?int $paymentId = null): string
    {
        $layout = self::layout(null);
        return $this->toPdf($this->invoiceHtml($invoiceId, $kind, $paymentId), $layout, true, $kind);
    }

    public function toPdf(string $html, array $layout, bool $pageNumbers = true, string $title = 'Document'): string
    {
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setChroot([BASE_PATH]);
        $options->setTempDir(storage_path('cache'));
        $options->setDefaultFont('DejaVu Sans');
        $options->setDefaultPaperSize('a4');
        $options->setDefaultMediaType('print');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->addInfo('Title', $title);
        $dompdf->addInfo('Creator', (string) Settings::get('lab_name', 'Pathology LIMS'));
        $dompdf->render();
        if ($pageNumbers) {
            $canvas = $dompdf->getCanvas();
            $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
            $canvas->page_text($canvas->get_width() - 95, $canvas->get_height() - 22, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 7, [0.35, 0.35, 0.35]);
        }
        return (string) $dompdf->output();
    }

    public static function renderTemplate(string $name, array $data): string
    {
        if (!preg_match('/^[a-z_]+$/', $name)) {
            throw new \InvalidArgumentException('Invalid template');
        }
        return (static function (string $__path, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            ob_start();
            try {
                include $__path;
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }
            return (string) ob_get_clean();
        })(BASE_PATH . '/resources/templates/' . $name . '.php', $data);
    }

    public static function labInfo(): array
    {
        $keys = ['lab_name', 'lab_tagline', 'lab_address', 'lab_phone', 'lab_email', 'lab_website', 'lab_registration_no', 'lab_gstin',
                 'report_footer_text', 'report_end_text', 'invoice_footer', 'tax_label'];
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = (string) Settings::get($k, '');
        }
        return $out;
    }

    /** Embed an uploaded image (relative storage path) as a data URI; null if missing. */
    public static function imageDataUri(?string $relPath): ?string
    {
        if (!$relPath) {
            return null;
        }
        $path = realpath(storage_path($relPath));
        $root = realpath(storage_path('uploads'));
        if (!$path || !$root || !str_starts_with($path, $root) || !is_file($path)) {
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['image/png', 'image/jpeg'], true)) {
            return null;
        }
        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
    }

    public static function qrDataUri(string $text): ?string
    {
        try {
            $options = new QROptions([
                'outputType'   => QROutputInterface::GDIMAGE_PNG,
                'scale'        => 4,
                'quietzoneSize' => 1,
                'outputBase64' => true,
            ]);
            return (new QRCode($options))->render($text);
        } catch (\Throwable $e) {
            \App\Core\Logger::error('QR generation failed: ' . $e->getMessage());
            return null;
        }
    }
}
