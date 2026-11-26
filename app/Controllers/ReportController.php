<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ValidationException;
use App\Core\View;
use App\Services\AuditService;
use App\Services\BillingService;
use App\Services\DownloadTokenService;
use App\Services\Notifications\NotificationService;
use App\Services\PdfService;
use App\Services\ReportService;
use App\Services\SampleService;

final class ReportController extends Controller
{
    private function svc(): ReportService
    {
        return new ReportService();
    }

    public function index(Request $r): Response
    {
        $where = ['1=1'];
        $params = [];
        if ($q = $r->str('q')) {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(r.report_number LIKE ? OR r.patient_name LIKE ? OR p.mobile LIKE ? OR p.patient_code LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if ($s = $r->str('status')) {
            if ($s === 'delivered') {
                $where[] = "r.status = 'finalized' AND r.delivered_at IS NOT NULL";
            } elseif ($s === 'pending') {
                $where[] = "r.status IN ('draft','pending_verification','verified')";
            } else {
                $where[] = 'r.status = ?';
                $params[] = $s;
            }
        }
        if ($t = $r->int('test_id')) {
            $where[] = 'EXISTS (SELECT 1 FROM report_tests rt WHERE rt.report_id = r.id AND rt.test_id = ?)';
            $params[] = $t;
        }
        if ($d = $r->int('doctor_id')) {
            $where[] = 'r.doctor_id = ?';
            $params[] = $d;
        }
        if ($from = $r->str('from')) {
            $where[] = 'r.created_at >= ?';
            $params[] = $from;
        }
        if ($to = $r->str('to')) {
            $where[] = 'r.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $to;
        }
        if ($pid = $r->int('patient_id')) {
            $where[] = 'r.patient_id = ?';
            $params[] = $pid;
        }
        $w = implode(' AND ', $where);
        $p = Paginator::query(
            "SELECT r.*, p.patient_code, p.mobile, d.name AS doctor_name,
                    (SELECT GROUP_CONCAT(rt.test_code ORDER BY rt.sort_order SEPARATOR ', ') FROM report_tests rt WHERE rt.report_id = r.id) AS tests
             FROM reports r JOIN patients p ON p.id = r.patient_id LEFT JOIN doctors d ON d.id = r.doctor_id WHERE {$w} ORDER BY r.id DESC",
            "SELECT COUNT(*) FROM reports r JOIN patients p ON p.id = r.patient_id WHERE {$w}", $params, $this->page(), $this->perPage());
        return $this->view('reports/index', [
            'title' => 'Reports', 'p' => $p,
            'tests' => $this->db()->fetchAll('SELECT id, code, name FROM tests WHERE deleted_at IS NULL ORDER BY name'),
            'doctors' => $this->db()->fetchAll('SELECT id, name FROM doctors ORDER BY name'),
        ]);
    }

    public function create(Request $r): Response
    {
        $patient = null;
        if ($pid = $r->int('patient_id')) {
            $patient = $this->db()->fetch('SELECT id, patient_code, title, name, gender, age_years, age_months, age_days, dob, mobile, referring_doctor_id FROM patients WHERE id = ? AND archived_at IS NULL', [$pid]);
        }
        $tests = $this->db()->fetchAll('SELECT t.id, t.code, t.name, t.price, t.sample_type, t.container_type, c.name AS category FROM tests t JOIN test_categories c ON c.id = t.category_id
            WHERE t.is_active = 1 AND t.deleted_at IS NULL AND c.is_active = 1 ORDER BY c.sort_order, t.sort_order, t.name');
        $grouped = [];
        foreach ($tests as $t) {
            $grouped[$t['category']][] = $t;
        }
        $packages = $this->db()->fetchAll('SELECT p.*, (SELECT GROUP_CONCAT(test_id) FROM test_package_items WHERE package_id = p.id) AS test_ids FROM test_packages p WHERE p.is_active = 1 ORDER BY p.name');
        return $this->view('reports/create', [
            'title' => 'New Registration / Report', 'patient' => $patient, 'grouped' => $grouped, 'packages' => $packages,
            'doctors' => $this->db()->fetchAll('SELECT id, name, qualification FROM doctors WHERE is_active = 1 ORDER BY name'),
            'templates' => $this->db()->fetchAll('SELECT id, name FROM report_templates ORDER BY is_default DESC, name'),
            'technicians' => $this->staffWith('reports.edit'),
            'taxRate' => \App\Services\Settings::bool('tax_enabled') ? (float) \App\Services\Settings::get('tax_rate', 0) : 0,
        ]);
    }

    /** Registration: report + samples (+ invoice & payment) in ONE transaction. */
    public function store(Request $r): Response
    {
        return $this->attempt(function () use ($r) {
            $userId = (int) Auth::id();
            $data = [
                'patient_id' => $r->int('patient_id'), 'doctor_id' => $r->int('doctor_id') ?: null, 'template_id' => $r->int('template_id') ?: null,
                'test_ids' => $r->arr('test_ids'), 'package_ids' => $r->arr('package_ids'), 'clinical_notes' => $r->str('clinical_notes') ?: null,
                'sample_collected_at' => $r->has('collected_now') ? date('Y-m-d H:i') : ($r->str('sample_collected_at') ?: null),
                'technician_id' => $r->int('technician_id') ?: null,
            ];
            $wantInvoice = Auth::can('billing.create') && $r->has('create_invoice');
            $reportId = Database::instance()->transaction(function () use ($data, $r, $userId, $wantInvoice) {
                $reportId = $this->svc()->create($data, $userId);
                if ($wantInvoice) {
                    $pay = Auth::can('billing.payment') ? (float) $r->input('payment_amount', 0) : 0;
                    $invoiceId = (new BillingService())->createInvoice([
                        'patient_id' => $data['patient_id'], 'doctor_id' => $data['doctor_id'], 'report_id' => $reportId,
                        'test_ids' => $data['test_ids'], 'package_ids' => $data['package_ids'],
                        'discount_type' => $r->str('discount_type') ?: 'fixed', 'discount_value' => (float) $r->input('discount_value', 0),
                        'payment_amount' => $pay, 'payment_method' => $r->str('payment_method') ?: 'cash', 'payment_reference' => $r->str('payment_reference') ?: null,
                    ], $userId);
                    $this->db()->update('reports', ['invoice_id' => $invoiceId], 'id = :id', ['id' => $reportId]);
                }
                return $reportId;
            });
            $number = $this->db()->value('SELECT report_number FROM reports WHERE id = ?', [$reportId]);
            $this->flash('success', 'Report ' . $number . ' created.' . ($wantInvoice ? ' Invoice generated.' : ''));
            return $this->redirect(Auth::can('reports.edit') ? '/reports/' . $reportId . '/edit' : '/reports/' . $reportId);
        }, '/reports/create' . ($r->int('patient_id') ? '?patient_id=' . $r->int('patient_id') : ''));
    }

    public function show(Request $r, string $id): Response
    {
        $report = $this->report((int) $id);
        $db = $this->db();
        return $this->view('reports/show', [
            'title' => 'Report ' . $report['report_number'], 'report' => $report,
            'tests' => $this->svc()->testsWithResults((int) $report['id']),
            'samples' => $db->fetchAll('SELECT s.*, u.name AS collected_by_name FROM samples s LEFT JOIN users u ON u.id = s.collected_by WHERE s.report_id = ? ORDER BY s.id', [$report['id']]),
            'versions' => $db->fetchAll('SELECT v.id, v.version_no, v.finalized_at, v.change_reason, v.superseded_at, u.name AS finalized_by_name FROM report_versions v LEFT JOIN users u ON u.id = v.finalized_by WHERE v.report_id = ? ORDER BY v.version_no DESC', [$report['id']]),
            'notifications' => Auth::can('notifications.view|reports.notify') ? $db->fetchAll('SELECT * FROM notifications WHERE report_id = ? ORDER BY id DESC LIMIT 20', [$report['id']]) : [],
            'newLink' => $this->pullLink(),
            'channels' => array_filter(NotificationService::CHANNELS, fn ($k) => NotificationService::channelConfigured($k), ARRAY_FILTER_USE_KEY),
        ]);
    }

    public function edit(Request $r, string $id): Response
    {
        $report = $this->report((int) $id);
        if ($locked = $this->lockedResponse($report)) {
            return $locked;
        }
        $existing = array_map('intval', $this->db()->column('SELECT test_id FROM report_tests WHERE report_id = ? AND test_id IS NOT NULL', [$report['id']]));
        $allTests = $this->db()->fetchAll('SELECT t.id, t.code, t.name, c.name AS category FROM tests t JOIN test_categories c ON c.id=t.category_id WHERE t.is_active = 1 AND t.deleted_at IS NULL ORDER BY c.sort_order, t.name');
        return $this->view('reports/edit', [
            'title' => 'Enter Results - ' . $report['report_number'], 'report' => $report,
            'tests' => $this->svc()->testsWithResults((int) $report['id']),
            'templates' => $this->db()->fetchAll('SELECT id, name FROM report_templates ORDER BY name'),
            'technicians' => $this->staffWith('reports.edit'),
            'addable' => array_values(array_filter($allTests, fn ($t) => !in_array((int) $t['id'], $existing, true))),
        ]);
    }

    public function saveResults(Request $r, string $id): Response
    {
        $report = $this->report((int) $id);
        if ($locked = $this->lockedResponse($report)) {
            return $locked;
        }
        $input = ['results' => $r->arr('results'), 'tests' => $r->arr('tests')];
        foreach (['clinical_notes', 'remarks', 'interpretation', 'sample_collected_at', 'sample_received_at', 'technician_id', 'template_id'] as $f) {
            if ($r->has($f)) {
                $input[$f] = $r->str($f);
            }
        }
        try {
            $res = $this->svc()->saveResults((int) $report['id'], $input, (int) Auth::id());
            if ($r->str('action') === 'submit') {
                $this->svc()->submit((int) $report['id'], (int) Auth::id());
            } elseif ($r->str('action') === 'approve' && Auth::can('reports.finalize') && $report['status'] === 'pending_verification') {
                $this->svc()->approve((int) $report['id'], (int) Auth::id());
            }
        } catch (ValidationException $e) {
            if ($r->isAjax()) {
                return $this->json(['ok' => false, 'message' => $e->getMessage(), 'errors' => $e->errors], 422);
            }
            $this->flash('danger', $e->getMessage());
            return $this->redirect('/reports/' . $report['id'] . '/edit');
        }
        if ($r->isAjax()) {
            $rows = $this->db()->fetchAll('SELECT id, value, flag FROM report_results WHERE report_id = ?', [$report['id']]);
            return $this->json(['ok' => true, 'message' => 'Saved (' . $res['changed'] . ' change' . ($res['changed'] === 1 ? '' : 's') . ')', 'results' => $rows]);
        }
        $msg = match ($r->str('action')) {
            'submit'  => 'Results saved and submitted for verification.',
            'approve' => 'Report verified and finalized.',
            default   => 'Results saved as draft.',
        };
        $this->flash('success', $msg);
        return $this->redirect(in_array($r->str('action'), ['submit', 'approve'], true) ? '/reports/' . $report['id'] : '/reports/' . $report['id'] . '/edit');
    }

    public function addTests(Request $r, string $id): Response
    {
        return $this->action($id, fn ($rid) => $this->svc()->addTests($rid, $r->arr('test_ids'), (int) Auth::id()), 'Tests added to the report.', '/reports/' . (int) $id . '/edit');
    }

    public function removeTest(Request $r, string $id, string $rtId): Response
    {
        return $this->action($id, fn ($rid) => $this->svc()->removeTest($rid, (int) $rtId, (int) Auth::id()), 'Test removed from the report.', '/reports/' . (int) $id . '/edit');
    }

    public function submit(Request $r, string $id): Response
    {
        return $this->action($id, fn ($rid) => $this->svc()->submit($rid, (int) Auth::id()), 'Report submitted for verification.');
    }

    public function verify(Request $r, string $id): Response
    {
        return $this->action($id, fn ($rid) => $this->svc()->verify($rid, (int) Auth::id()), 'Report verified.');
    }

    public function finalize(Request $r, string $id): Response
    {
        return $this->action($id, fn ($rid) => $this->svc()->finalize($rid, (int) Auth::id()), 'Report finalized and locked. Notifications have been processed.');
    }

    public function approve(Request $r, string $id): Response
    {
        if (!Auth::can('reports.verify')) {
            throw new HttpException(403);
        }
        return $this->action($id, fn ($rid) => $this->svc()->approve($rid, (int) Auth::id()), 'Report approved and finalized.');
    }

    public function reject(Request $r, string $id): Response
    {
        return $this->action($id, fn ($rid) => $this->svc()->reject($rid, $r->str('reason'), (int) Auth::id()), 'Report sent back to draft for correction.');
    }

    public function amend(Request $r, string $id): Response
    {
        return $this->action($id, function ($rid) use ($r) {
            $v = $this->svc()->amend($rid, $r->str('reason'), (int) Auth::id());
            $this->flash('info', 'Amendment version ' . $v . ' opened. The previous version is preserved in the report history.');
        }, null, '/reports/' . (int) $id . '/edit');
    }

    public function cancel(Request $r, string $id): Response
    {
        return $this->action($id, fn ($rid) => $this->svc()->cancel($rid, $r->str('reason'), (int) Auth::id()), 'Report cancelled.');
    }

    public function notify(Request $r, string $id): Response
    {
        $report = $this->report((int) $id);
        if ($report['status'] !== 'finalized') {
            $this->flash('danger', 'Only finalized reports can be sent.');
            return $this->redirect('/reports/' . $report['id']);
        }
        $channels = array_values(array_intersect($r->arr('channels'), array_keys(NotificationService::CHANNELS)));
        $out = (new NotificationService())->sendReportReady((int) $report['id'], $channels ?: null, Auth::id());
        $parts = [];
        $anyFail = false;
        foreach ($out as $ch => $res) {
            $parts[] = (NotificationService::CHANNELS[$ch] ?? $ch) . ': ' . $res['status'] . ($res['status'] !== 'sent' ? ' (' . $res['message'] . ')' : '');
            $anyFail = $anyFail || $res['status'] === 'failed';
        }
        $this->flash($anyFail ? 'warning' : 'success', 'Notification result - ' . implode('; ', $parts));
        return $this->redirect('/reports/' . $report['id']);
    }

    /** Manually create a one-time link (e.g. to share by phone). Shown once, never stored in clear. */
    public function createLink(Request $r, string $id): Response
    {
        $report = $this->report((int) $id);
        try {
            $hours = $r->int('hours') ?: null;
            $link = (new DownloadTokenService())->create((int) $report['id'], 'manual', Auth::id(), $hours);
        } catch (ValidationException $e) {
            $this->flash('danger', $e->getMessage());
            return $this->redirect('/reports/' . $report['id']);
        }
        AuditService::log('report.link_created', 'report', (int) $report['id'], 'One-time download link created (expires ' . $link['expires_at'] . ')');
        Session::set('_new_link', ['url' => $link['url'], 'expires_at' => $link['expires_at'], 'report' => (int) $report['id']]);
        return $this->redirect('/reports/' . $report['id']);
    }

    public function deliver(Request $r, string $id): Response
    {
        return $this->action($id, function ($rid) {
            (new ReportService())->markDelivered($rid);
            AuditService::log('report.delivered', 'report', $rid, 'Marked as delivered (hand-over / print)');
        }, 'Report marked as delivered.');
    }

    public function pdf(Request $r, string $id): Response
    {
        $report = $this->report((int) $id);
        $pdfSvc = new PdfService();
        $testIds = $r->arr('tests') ?: ($r->int('test') ? [$r->int('test')] : null);
        $options = array_filter(['tests' => $testIds, 'letterhead' => $r->has('letterhead')]);
        if ($report['status'] === 'finalized' && !$options) {
            $pdf = $pdfSvc->finalizedPdf((int) $report['id']);
        } else {
            $pdf = $pdfSvc->renderReport((int) $report['id'], $options);
        }
        DownloadTokenService::logAccess((int) $report['id'], null, Auth::id(), 'staff_pdf', true, $testIds ? 'individual tests' : null, $r->ip(), $r->userAgent());
        $name = $report['report_number'] . ($report['status'] !== 'finalized' ? '-DRAFT' : '') . '.pdf';
        return Response::download($pdf, $name, 'application/pdf', !$r->has('download'));
    }

    public function print(Request $r, string $id): Response
    {
        $report = $this->report((int) $id);
        $testIds = $r->arr('tests') ?: ($r->int('test') ? [$r->int('test')] : null);
        DownloadTokenService::logAccess((int) $report['id'], null, Auth::id(), 'staff_print', true, null, $r->ip(), $r->userAgent());
        return Response::html((new PdfService())->reportHtml((int) $report['id'], array_filter(['print' => true, 'tests' => $testIds, 'letterhead' => $r->has('letterhead')])));
    }

    public function history(Request $r, string $id): Response
    {
        $report = $this->report((int) $id);
        $versions = $this->db()->fetchAll('SELECT v.*, u.name AS finalized_by_name FROM report_versions v LEFT JOIN users u ON u.id = v.finalized_by WHERE v.report_id = ? ORDER BY v.version_no DESC', [$report['id']]);
        foreach ($versions as &$v) {
            $v['data'] = json_decode((string) $v['snapshot'], true);
        }
        $audit = $this->db()->fetchAll("SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE a.entity_type = 'report' AND a.entity_id = ? ORDER BY a.id DESC", [$report['id']]);
        $access = Auth::can('audit.view') ? $this->db()->fetchAll('SELECT l.*, u.name AS user_name FROM report_access_logs l LEFT JOIN users u ON u.id = l.user_id WHERE l.report_id = ? ORDER BY l.id DESC LIMIT 100', [$report['id']]) : [];
        return $this->view('reports/history', ['title' => 'History - ' . $report['report_number'], 'report' => $report, 'versions' => $versions, 'audit' => $audit, 'access' => $access]);
    }

    public function versionPdf(Request $r, string $id, string $versionId): Response
    {
        $report = $this->report((int) $id);
        $v = $this->db()->fetch('SELECT * FROM report_versions WHERE id = ? AND report_id = ?', [(int) $versionId, $report['id']]);
        if (!$v) {
            throw new HttpException(404);
        }
        $pdf = (new PdfService())->finalizedPdf((int) $report['id'], (int) $v['version_no']);
        DownloadTokenService::logAccess((int) $report['id'], null, Auth::id(), 'staff_version_pdf', true, 'v' . $v['version_no'], $r->ip(), $r->userAgent());
        return Response::download($pdf, $report['report_number'] . '-v' . $v['version_no'] . '.pdf', 'application/pdf', true);
    }

    // ---------------------------------------------------------------- helpers
    private function action(string $id, callable $fn, ?string $success, ?string $redirect = null): Response
    {
        $report = $this->report((int) $id);
        try {
            $fn((int) $report['id']);
            if ($success) {
                $this->flash('success', $success);
            }
        } catch (ValidationException $e) {
            if ($this->request->isAjax()) {
                return $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
            $this->flash('danger', $e->getMessage());
            return $this->redirect('/reports/' . $report['id']);
        }
        if ($this->request->isAjax()) {
            return $this->json(['ok' => true, 'message' => $success]);
        }
        return $this->redirect($redirect ?? '/reports/' . $report['id']);
    }

    /** Returns a redirect / 409 JSON when results may not be edited, or null when editing is allowed. */
    private function lockedResponse(array $report): ?Response
    {
        if ($report['status'] === 'pending_verification' && !Auth::can('reports.verify')) {
            throw new HttpException(403, 'This report is awaiting verification. Only a verifier can change it now.');
        }
        if (in_array($report['status'], ReportService::EDITABLE, true)) {
            return null;
        }
        $msg = match ($report['status']) {
            'finalized' => 'This report is finalized and locked. Use "Amend report" to create an auditable new version.',
            'verified'  => 'This report is verified. Send it back to draft before changing results.',
            default     => 'This report cannot be edited in its current status.',
        };
        if ($this->request->isAjax()) {
            return $this->json(['ok' => false, 'message' => $msg], 409);
        }
        $this->flash('warning', $msg);
        return $this->redirect('/reports/' . $report['id']);
    }

    private function report(int $id): array
    {
        $report = $this->svc()->find($id);
        if (!$report) {
            throw new HttpException(404);
        }
        return $report;
    }

    private function pullLink(): ?array
    {
        $l = Session::get('_new_link');
        Session::forget('_new_link');
        return $l;
    }

    private function staffWith(string $perm): array
    {
        return $this->db()->fetchAll("SELECT DISTINCT u.id, u.name FROM users u JOIN roles r ON r.id = u.role_id
            LEFT JOIN role_permissions rp ON rp.role_id = r.id LEFT JOIN permissions p ON p.id = rp.permission_id
            WHERE u.is_active = 1 AND (r.slug = 'super_admin' OR p.slug = ?) ORDER BY u.name", [$perm]);
    }
}
