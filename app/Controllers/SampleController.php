<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Services\PdfService;
use App\Services\SampleService;

final class SampleController extends Controller
{
    public function index(Request $r): Response
    {
        $where = ['1=1'];
        $params = [];
        $status = $r->str('status', 'open');
        if ($status === 'open') {
            $where[] = "s.status IN ('pending_collection','collected','received','processing')";
        } elseif (isset(SampleService::STATUSES[$status])) {
            $where[] = 's.status = ?';
            $params[] = $status;
        }
        if ($q = $r->str('q')) {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(s.sample_code LIKE ? OR p.name LIKE ? OR p.patient_code LIKE ? OR r.report_number LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if ($d = $r->str('date')) {
            $where[] = 'DATE(s.created_at) = ?';
            $params[] = $d;
        }
        $w = implode(' AND ', $where);
        $p = Paginator::query(
            "SELECT s.*, p.name AS patient_name, p.patient_code, r.report_number, uc.name AS collected_by_name, ur.name AS received_by_name
             FROM samples s JOIN patients p ON p.id = s.patient_id LEFT JOIN reports r ON r.id = s.report_id
             LEFT JOIN users uc ON uc.id = s.collected_by LEFT JOIN users ur ON ur.id = s.received_by WHERE {$w} ORDER BY s.id DESC",
            "SELECT COUNT(*) FROM samples s JOIN patients p ON p.id = s.patient_id LEFT JOIN reports r ON r.id = s.report_id WHERE {$w}", $params, $this->page(), $this->perPage());
        $counts = [];
        foreach ($this->db()->fetchAll('SELECT status, COUNT(*) c FROM samples GROUP BY status') as $c) {
            $counts[$c['status']] = (int) $c['c'];
        }
        return $this->view('samples/index', ['title' => 'Sample Tracking', 'p' => $p, 'status' => $status, 'counts' => $counts]);
    }

    public function status(Request $r, string $id): Response
    {
        $this->findOr404('samples', (int) $id);
        try {
            (new SampleService())->transition((int) $id, $r->str('status'), (int) Auth::id(), ['reason' => $r->str('reason'), 'at' => $r->str('at') ?: null, 'notes' => $r->has('notes') ? $r->str('notes') : null]);
        } catch (ValidationException $e) {
            if ($r->isAjax()) {
                return $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
            $this->flash('danger', $e->getMessage());
            return $this->back('/samples');
        }
        if ($r->isAjax()) {
            return $this->json(['ok' => true, 'message' => 'Sample updated: ' . SampleService::STATUSES[$r->str('status')]]);
        }
        $this->flash('success', 'Sample status updated to ' . SampleService::STATUSES[$r->str('status')] . '.');
        return $this->back('/samples');
    }

    /** Printable tube label with sample code QR. */
    public function label(Request $r, string $id): Response
    {
        $s = $this->db()->fetch('SELECT s.*, p.name AS patient_name, p.patient_code, p.gender, p.age_years, r.report_number FROM samples s
            JOIN patients p ON p.id = s.patient_id LEFT JOIN reports r ON r.id = s.report_id WHERE s.id = ?', [(int) $id]);
        if (!$s) {
            throw new \App\Core\HttpException(404);
        }
        return $this->view('samples/label', ['title' => 'Label ' . $s['sample_code'], 'sample' => $s, 'qr' => PdfService::qrDataUri($s['sample_code'])], 'layouts/print');
    }
}
