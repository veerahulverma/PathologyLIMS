<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\Settings;

final class DoctorController extends Controller
{
    public function index(Request $r): Response
    {
        $where = ['1=1'];
        $params = [];
        if ($q = $r->str('q')) {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(d.name LIKE ? OR d.mobile LIKE ? OR d.hospital LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $w = implode(' AND ', $where);
        $p = Paginator::query(
            "SELECT d.*, (SELECT COUNT(*) FROM reports r WHERE r.doctor_id = d.id AND r.status <> 'cancelled') AS reports_count,
                    (SELECT COUNT(*) FROM patients pt WHERE pt.referring_doctor_id = d.id) AS patients_count
             FROM doctors d WHERE {$w} ORDER BY d.name", "SELECT COUNT(*) FROM doctors d WHERE {$w}", $params, $this->page(), $this->perPage());
        return $this->view('doctors/index', ['title' => 'Referring Doctors', 'p' => $p]);
    }

    public function create(Request $r): Response
    {
        return $this->view('doctors/form', ['title' => 'Add Doctor', 'doctor' => null, 'commission' => Settings::bool('doctor_commission_enabled')]);
    }

    public function store(Request $r): Response
    {
        return $this->attempt(function () {
            $data = $this->data();
            $id = $this->db()->insert('doctors', $data);
            AuditService::log('doctor.create', 'doctor', $id, 'Doctor added: ' . $data['name'], null, $data);
            $this->flash('success', 'Doctor added.');
            return $this->redirect('/doctors');
        }, '/doctors/create');
    }

    public function show(Request $r, string $id): Response
    {
        $doctor = $this->findOr404('doctors', (int) $id);
        $from = $r->str('from') ?: date('Y-m-01');
        $to = $r->str('to') ?: date('Y-m-d');
        $reports = $this->db()->fetchAll(
            "SELECT r.id, r.report_number, r.patient_name, r.status, r.created_at, (SELECT GROUP_CONCAT(test_code SEPARATOR ', ') FROM report_tests WHERE report_id = r.id) tests
             FROM reports r WHERE r.doctor_id = ? AND r.created_at >= ? AND r.created_at < DATE_ADD(?, INTERVAL 1 DAY) ORDER BY r.id DESC LIMIT 500", [$doctor['id'], $from, $to]);
        $revenue = $this->db()->fetch(
            "SELECT COUNT(*) invoices, COALESCE(SUM(total),0) billed, COALESCE(SUM(paid_amount - refunded_amount),0) collected
             FROM invoices WHERE doctor_id = ? AND status <> 'cancelled' AND invoice_date >= ? AND invoice_date < DATE_ADD(?, INTERVAL 1 DAY)", [$doctor['id'], $from, $to]);
        $commission = null;
        if (Settings::bool('doctor_commission_enabled') && $doctor['commission_type'] !== 'none') {
            $commission = $doctor['commission_type'] === 'percent' ? round((float) $revenue['collected'] * (float) $doctor['commission_value'] / 100, 2)
                : round((float) $doctor['commission_value'] * (int) $revenue['invoices'], 2);
        }
        return $this->view('doctors/show', ['title' => $doctor['name'], 'doctor' => $doctor, 'reports' => $reports, 'revenue' => $revenue,
            'commission' => $commission, 'from' => $from, 'to' => $to]);
    }

    public function edit(Request $r, string $id): Response
    {
        return $this->view('doctors/form', ['title' => 'Edit Doctor', 'doctor' => $this->findOr404('doctors', (int) $id), 'commission' => Settings::bool('doctor_commission_enabled')]);
    }

    public function update(Request $r, string $id): Response
    {
        $old = $this->findOr404('doctors', (int) $id);
        return $this->attempt(function () use ($old) {
            $data = $this->data();
            $this->db()->update('doctors', $data, 'id = :id', ['id' => $old['id']]);
            [$o, $n] = AuditService::diff($old, $data);
            AuditService::log('doctor.update', 'doctor', (int) $old['id'], 'Doctor updated', $o, $n);
            $this->flash('success', 'Doctor updated.');
            return $this->redirect('/doctors');
        }, '/doctors/' . $id . '/edit');
    }

    public function toggle(Request $r, string $id): Response
    {
        $d = $this->findOr404('doctors', (int) $id);
        $this->db()->update('doctors', ['is_active' => (int) $d['is_active'] ? 0 : 1], 'id = :id', ['id' => $d['id']]);
        AuditService::log('doctor.toggle', 'doctor', (int) $d['id'], ((int) $d['is_active'] ? 'Deactivated ' : 'Activated ') . $d['name']);
        $this->flash('success', 'Doctor status updated.');
        return $this->redirect('/doctors');
    }

    private function data(): array
    {
        $v = $this->validate([
            'name' => 'required|max:150', 'qualification' => 'nullable|max:150', 'specialization' => 'nullable|max:150', 'hospital' => 'nullable|max:190',
            'mobile' => 'nullable|mobile', 'email' => 'nullable|email', 'address' => 'nullable|max:500',
            'commission_type' => 'nullable|in:none,percent,fixed', 'commission_value' => 'nullable|numeric|between:0,100000', 'is_active' => 'nullable|in:0,1',
        ]);
        $commissionAllowed = Settings::bool('doctor_commission_enabled');
        return [
            'name' => $v['name'], 'qualification' => $v['qualification'], 'specialization' => $v['specialization'], 'hospital' => $v['hospital'],
            'mobile' => $v['mobile'], 'email' => $v['email'], 'address' => $v['address'],
            'commission_type' => $commissionAllowed ? ($v['commission_type'] ?: 'none') : 'none',
            'commission_value' => $commissionAllowed ? (float) ($v['commission_value'] ?? 0) : 0,
            'is_active' => (int) ($v['is_active'] ?? 1),
        ];
    }
}
