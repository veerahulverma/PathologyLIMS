<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ValidationException;
use App\Services\AuditService;
use App\Services\Notifications\NotificationService;
use App\Services\PatientService;

final class PatientController extends Controller
{
    public function index(Request $r): Response
    {
        $where = [];
        $params = [];
        $q = $r->str('q');
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(p.name LIKE ? OR p.mobile LIKE ? OR p.patient_code LIKE ? OR p.email LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        $where[] = $r->str('archived') === '1' ? 'p.archived_at IS NOT NULL' : 'p.archived_at IS NULL';
        if ($from = $r->str('from')) {
            $where[] = 'p.registered_at >= ?';
            $params[] = $from;
        }
        if ($to = $r->str('to')) {
            $where[] = 'p.registered_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $to;
        }
        if ($doc = $r->int('doctor_id')) {
            $where[] = 'p.referring_doctor_id = ?';
            $params[] = $doc;
        }
        $w = implode(' AND ', $where);
        $p = Paginator::query(
            "SELECT p.*, d.name AS doctor_name, (SELECT COUNT(*) FROM reports r WHERE r.patient_id = p.id) AS reports_count
             FROM patients p LEFT JOIN doctors d ON d.id = p.referring_doctor_id WHERE {$w} ORDER BY p.id DESC",
            "SELECT COUNT(*) FROM patients p WHERE {$w}", $params, $this->page(), $this->perPage());
        return $this->view('patients/index', ['title' => 'Patients', 'p' => $p, 'doctors' => $this->doctors()]);
    }

    public function create(Request $r): Response
    {
        return $this->view('patients/form', ['title' => 'Register Patient', 'patient' => null, 'doctors' => $this->doctors()]);
    }

    public function store(Request $r): Response
    {
        return $this->attempt(function () use ($r) {
            $id = (new PatientService())->create($r->post, (int) Auth::id());
            $this->sendRegistration($id);
            $this->flash('success', 'Patient registered successfully.');
            if ($r->str('next') === 'report' && Auth::can('reports.create')) {
                return $this->redirect('/reports/create?patient_id=' . $id);
            }
            return $this->redirect('/patients/' . $id);
        }, '/patients/create');
    }

    /** AJAX quick-add used by the report builder modal. */
    public function quickStore(Request $r): Response
    {
        try {
            $id = (new PatientService())->create($r->post + $r->json(), (int) Auth::id());
        } catch (ValidationException $e) {
            return $this->json(['ok' => false, 'message' => $e->getMessage(), 'errors' => $e->errors], 422);
        }
        $this->sendRegistration($id);
        $p = $this->db()->fetch('SELECT id, patient_code, title, name, gender, age_years, age_months, age_days, mobile, referring_doctor_id FROM patients WHERE id = ?', [$id]);
        return $this->json(['ok' => true, 'message' => 'Patient registered: ' . $p['patient_code'], 'patient' => $p]);
    }

    public function show(Request $r, string $id): Response
    {
        $patient = $this->patient((int) $id);
        $reports = $this->db()->fetchAll('SELECT r.*, (SELECT GROUP_CONCAT(test_code SEPARATOR ", ") FROM report_tests WHERE report_id = r.id) AS tests FROM reports r WHERE r.patient_id = ? ORDER BY r.id DESC', [$patient['id']]);
        $invoices = Auth::can('billing.view') ? $this->db()->fetchAll('SELECT * FROM invoices WHERE patient_id = ? ORDER BY id DESC', [$patient['id']]) : [];
        $portal = $this->db()->fetch('SELECT id, is_active, last_login_at FROM users WHERE patient_id = ?', [$patient['id']]);
        $trend = $this->db()->fetchAll(
            "SELECT rr.parameter_code, rr.parameter_name, rr.value, rr.unit, rr.flag, r.report_number, r.finalized_at
             FROM report_results rr JOIN reports r ON r.id = rr.report_id
             WHERE r.patient_id = ? AND r.status = 'finalized' AND rr.result_type IN ('numeric','calculated') AND rr.value IS NOT NULL
             ORDER BY rr.parameter_code, r.finalized_at", [$patient['id']]);
        $history = [];
        foreach ($trend as $t) {
            $history[$t['parameter_code'] . '|' . $t['parameter_name']][] = $t;
        }
        $history = array_filter($history, fn ($rows) => count($rows) > 1);
        return $this->view('patients/show', ['title' => $patient['name'], 'patient' => $patient, 'reports' => $reports, 'invoices' => $invoices,
            'portal' => $portal, 'history' => $history, 'newPassword' => $this->pullPortalPassword()]);
    }

    private function pullPortalPassword(): ?string
    {
        $pw = Session::get('_portal_pw');
        Session::forget('_portal_pw');
        return $pw;
    }

    public function edit(Request $r, string $id): Response
    {
        $patient = $this->patient((int) $id);
        if ($patient['anonymized_at']) {
            throw new HttpException(403, 'Anonymized patients cannot be edited.');
        }
        return $this->view('patients/form', ['title' => 'Edit Patient', 'patient' => $patient, 'doctors' => $this->doctors()]);
    }

    public function update(Request $r, string $id): Response
    {
        return $this->attempt(function () use ($r, $id) {
            (new PatientService())->update((int) $id, $r->post, (int) Auth::id());
            $this->flash('success', 'Patient updated.');
            return $this->redirect('/patients/' . (int) $id);
        }, '/patients/' . $id . '/edit');
    }

    public function archive(Request $r, string $id): Response
    {
        $this->patient((int) $id);
        (new PatientService())->archive((int) $id, (int) Auth::id());
        $this->flash('success', 'Patient archived. Their records are retained but hidden from active lists.');
        return $this->redirect('/patients');
    }

    public function restore(Request $r, string $id): Response
    {
        (new PatientService())->restore((int) $id, (int) Auth::id());
        $this->flash('success', 'Patient restored.');
        return $this->redirect('/patients/' . (int) $id);
    }

    public function anonymize(Request $r, string $id): Response
    {
        if (!Auth::isSuperAdmin()) {
            throw new HttpException(403, 'Only a Super Admin can anonymize patient data.');
        }
        return $this->attempt(function () use ($r, $id) {
            if (strtoupper($r->str('confirm')) !== 'ANONYMIZE') {
                throw new ValidationException('Type ANONYMIZE to confirm this irreversible action.');
            }
            (new PatientService())->anonymize((int) $id, (int) Auth::id());
            $this->flash('success', 'Patient personal data has been anonymized.');
            return $this->redirect('/patients/' . (int) $id);
        }, '/patients/' . $id);
    }

    public function print(Request $r, string $id): Response
    {
        $patient = $this->patient((int) $id);
        AuditService::log('patient.print', 'patient', (int) $id, 'Patient details printed');
        return $this->view('patients/print', ['title' => 'Patient ' . $patient['patient_code'], 'patient' => $patient,
            'reports' => $this->db()->fetchAll('SELECT report_number, status, created_at FROM reports WHERE patient_id = ? ORDER BY id DESC', [$patient['id']])], 'layouts/print');
    }

    /** DPDP right of access - JSON export of the patient's personal data. */
    public function export(Request $r, string $id): Response
    {
        $patient = $this->patient((int) $id);
        AuditService::log('patient.export', 'patient', (int) $id, 'Personal data exported');
        $json = json_encode((new PatientService())->export((int) $id), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        return Response::download((string) $json, $patient['patient_code'] . '-data.json', 'application/json');
    }

    public function enablePortal(Request $r, string $id): Response
    {
        return $this->attempt(function () use ($r, $id) {
            $pw = (new PatientService())->enablePortal((int) $id, $r->str('password') ?: null, (int) Auth::id());
            Session::set('_portal_pw', $pw);
            $this->flash('success', 'Portal access enabled. Share the temporary password with the patient securely; they must change it at first login.');
            return $this->redirect('/patients/' . (int) $id);
        }, '/patients/' . $id);
    }

    public function disablePortal(Request $r, string $id): Response
    {
        (new PatientService())->disablePortal((int) $id, (int) Auth::id());
        $this->flash('success', 'Portal access disabled.');
        return $this->redirect('/patients/' . (int) $id);
    }

    public function search(Request $r): Response
    {
        $rows = (new PatientService())->search($r->str('q'), 12);
        foreach ($rows as &$row) {
            $row['age_text'] = \App\Services\ReferenceRangeService::ageText($row['dob'], (int) $row['age_years'], (int) $row['age_months'], (int) $row['age_days']);
            $row['mobile_masked'] = $row['mobile'];
        }
        return $this->json(['ok' => true, 'data' => $rows]);
    }

    private function sendRegistration(int $id): void
    {
        try {
            (new NotificationService())->sendRegistration($id, Auth::id());
        } catch (\Throwable $e) {
            \App\Core\Logger::error('Registration notification failed: ' . $e->getMessage());
        }
    }

    private function patient(int $id): array
    {
        $p = $this->db()->fetch('SELECT p.*, d.name AS doctor_name, u.name AS created_by_name FROM patients p LEFT JOIN doctors d ON d.id = p.referring_doctor_id LEFT JOIN users u ON u.id = p.created_by WHERE p.id = ?', [$id]);
        if (!$p) {
            throw new HttpException(404);
        }
        return $p;
    }

    private function doctors(): array
    {
        return $this->db()->fetchAll('SELECT id, name, qualification FROM doctors WHERE is_active = 1 ORDER BY name');
    }
}
