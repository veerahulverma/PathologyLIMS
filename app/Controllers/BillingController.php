<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Services\BillingService;
use App\Services\PdfService;
use App\Services\Settings;

final class BillingController extends Controller
{
    public function index(Request $r): Response
    {
        $where = ['1=1'];
        $params = [];
        if ($q = $r->str('q')) {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(i.invoice_number LIKE ? OR p.name LIKE ? OR p.mobile LIKE ? OR p.patient_code LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if ($s = $r->str('status')) {
            $where[] = 'i.status = ?';
            $params[] = $s;
        }
        if ($from = $r->str('from')) {
            $where[] = 'i.invoice_date >= ?';
            $params[] = $from;
        }
        if ($to = $r->str('to')) {
            $where[] = 'i.invoice_date < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $to;
        }
        $w = implode(' AND ', $where);
        $p = Paginator::query("SELECT i.*, p.name AS patient_name, p.patient_code FROM invoices i JOIN patients p ON p.id = i.patient_id WHERE {$w} ORDER BY i.id DESC",
            "SELECT COUNT(*) FROM invoices i JOIN patients p ON p.id = i.patient_id WHERE {$w}", $params, $this->page(), $this->perPage());
        $sum = $this->db()->fetch("SELECT COALESCE(SUM(i.total),0) total, COALESCE(SUM(i.paid_amount - i.refunded_amount),0) paid, COALESCE(SUM(i.due_amount),0) due
            FROM invoices i JOIN patients p ON p.id = i.patient_id WHERE {$w} AND i.status <> 'cancelled'", $params);
        return $this->view('billing/index', ['title' => 'Invoices', 'p' => $p, 'sum' => $sum]);
    }

    public function create(Request $r): Response
    {
        $patient = $r->int('patient_id') ? $this->db()->fetch('SELECT id, patient_code, name, mobile, referring_doctor_id FROM patients WHERE id = ?', [$r->int('patient_id')]) : null;
        return $this->view('billing/create', [
            'title' => 'New Invoice', 'patient' => $patient,
            'tests' => $this->db()->fetchAll('SELECT t.id, t.code, t.name, t.price, c.name AS category FROM tests t JOIN test_categories c ON c.id = t.category_id WHERE t.is_active = 1 AND t.deleted_at IS NULL ORDER BY c.sort_order, t.name'),
            'packages' => $this->db()->fetchAll('SELECT * FROM test_packages WHERE is_active = 1 ORDER BY name'),
            'doctors' => $this->db()->fetchAll('SELECT id, name FROM doctors WHERE is_active = 1 ORDER BY name'),
            'taxRate' => Settings::bool('tax_enabled') ? (float) Settings::get('tax_rate', 0) : 0,
        ]);
    }

    public function store(Request $r): Response
    {
        return $this->attempt(function () use ($r) {
            $extra = [];
            foreach ($r->arr('extra_desc') as $i => $desc) {
                $extra[] = ['description' => (string) $desc, 'price' => (float) ($r->arr('extra_price')[$i] ?? 0)];
            }
            $id = (new BillingService())->createInvoice([
                'patient_id' => $r->int('patient_id'), 'doctor_id' => $r->int('doctor_id') ?: null, 'test_ids' => $r->arr('test_ids'),
                'package_ids' => $r->arr('package_ids'), 'extra_items' => $extra, 'discount_type' => $r->str('discount_type'),
                'discount_value' => (float) $r->input('discount_value', 0), 'notes' => $r->str('notes') ?: null,
                'payment_amount' => Auth::can('billing.payment') ? (float) $r->input('payment_amount', 0) : 0,
                'payment_method' => $r->str('payment_method') ?: 'cash', 'payment_reference' => $r->str('payment_reference') ?: null,
            ], (int) Auth::id());
            $this->flash('success', 'Invoice created.');
            return $this->redirect('/invoices/' . $id);
        }, '/invoices/create');
    }

    public function show(Request $r, string $id): Response
    {
        $svc = new BillingService();
        $inv = $svc->find((int) $id) ?? throw new HttpException(404);
        return $this->view('billing/show', ['title' => 'Invoice ' . $inv['invoice_number'], 'invoice' => $inv, 'items' => $svc->items((int) $id),
            'payments' => $svc->payments((int) $id), 'methods' => BillingService::METHODS]);
    }

    public function pay(Request $r, string $id): Response
    {
        return $this->attempt(function () use ($r, $id) {
            $pid = (new BillingService())->recordPayment((int) $id, (float) $r->input('amount', 0), $r->str('method'), $r->str('reference_no') ?: null, $r->str('notes') ?: null, (int) Auth::id());
            \App\Core\Session::set('_receipt_id', $pid);
            $this->flash('success', 'Payment recorded. You can print the receipt from the payments list below.');
            return $this->redirect('/invoices/' . (int) $id);
        }, '/invoices/' . $id);
    }

    public function refund(Request $r, string $id): Response
    {
        return $this->attempt(function () use ($r, $id) {
            (new BillingService())->refund((int) $id, (float) $r->input('amount', 0), $r->str('method'), $r->str('reason'), (int) Auth::id());
            $this->flash('success', 'Refund recorded.');
            return $this->redirect('/invoices/' . (int) $id);
        }, '/invoices/' . $id);
    }

    public function cancel(Request $r, string $id): Response
    {
        return $this->attempt(function () use ($r, $id) {
            (new BillingService())->cancel((int) $id, $r->str('reason'), (int) Auth::id());
            $this->flash('success', 'Invoice cancelled.');
            return $this->redirect('/invoices/' . (int) $id);
        }, '/invoices/' . $id);
    }

    public function print(Request $r, string $id): Response
    {
        (new BillingService())->find((int) $id) ?? throw new HttpException(404);
        return Response::html((new PdfService())->invoiceHtml((int) $id, 'invoice') . '<script src="' . e(asset('js/print.js')) . '"></script>');
    }

    public function pdf(Request $r, string $id): Response
    {
        $inv = (new BillingService())->find((int) $id) ?? throw new HttpException(404);
        return Response::download((new PdfService())->renderInvoice((int) $id), $inv['invoice_number'] . '.pdf', 'application/pdf', !$r->has('download'));
    }

    public function receipt(Request $r, string $id, string $paymentId): Response
    {
        $exists = $this->db()->value('SELECT id FROM payments WHERE id = ? AND invoice_id = ?', [(int) $paymentId, (int) $id]);
        if (!$exists) {
            throw new HttpException(404);
        }
        return Response::html((new PdfService())->invoiceHtml((int) $id, 'receipt', (int) $paymentId) . '<script src="' . e(asset('js/print.js')) . '"></script>');
    }

    public function daily(Request $r): Response
    {
        $date = $r->str('date') ?: date('Y-m-d');
        if (!\App\Core\Validator::parseDate($date, 'Y-m-d')) {
            $date = date('Y-m-d');
        }
        return $this->view('billing/daily', ['title' => 'Daily Collection', 'date' => $date, 'data' => (new BillingService())->dailyCollection($date), 'methods' => BillingService::METHODS]);
    }

    public function monthly(Request $r): Response
    {
        $month = preg_match('/^\d{4}-\d{2}$/', $r->str('month')) ? $r->str('month') : date('Y-m');
        $data = (new BillingService())->monthlyCollection($month);
        if ($r->str('export') === 'csv') {
            $csv = "Date,Invoices,Billed,Discount,Collected,Refunded,Net\n";
            foreach ($data['days'] as $d) {
                $csv .= sprintf("%s,%d,%.2f,%.2f,%.2f,%.2f,%.2f\n", $d['date'], $d['invoices'], $d['billed'], $d['discount'], $d['collected'], $d['refunded'], $d['collected'] - $d['refunded']);
            }
            return Response::download($csv, 'collection-' . $month . '.csv', 'text/csv');
        }
        return $this->view('billing/monthly', ['title' => 'Monthly Collection', 'month' => $month, 'data' => $data]);
    }

    public function doctors(Request $r): Response
    {
        $from = $r->str('from') ?: date('Y-m-01');
        $to = $r->str('to') ?: date('Y-m-d');
        $rows = $this->db()->fetchAll(
            "SELECT d.id, d.name, d.commission_type, d.commission_value, COUNT(i.id) invoices, COALESCE(SUM(i.total),0) billed,
                    COALESCE(SUM(i.paid_amount - i.refunded_amount),0) collected, COALESCE(SUM(i.due_amount),0) due
             FROM doctors d LEFT JOIN invoices i ON i.doctor_id = d.id AND i.status <> 'cancelled' AND i.invoice_date >= ? AND i.invoice_date < DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY d.id ORDER BY collected DESC", [$from, $to]);
        return $this->view('billing/doctors', ['title' => 'Doctor-wise Revenue', 'rows' => $rows, 'from' => $from, 'to' => $to, 'commission' => Settings::bool('doctor_commission_enabled')]);
    }
}
