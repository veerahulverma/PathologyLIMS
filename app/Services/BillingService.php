<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;

/** Invoices, payments, refunds and collection reports. All money maths is done in paise-safe rounding. */
final class BillingService
{
    public const METHODS = ['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card', 'bank_transfer' => 'Bank Transfer', 'other' => 'Other'];

    public function __construct(private ?Database $db = null)
    {
        $this->db ??= Database::instance();
    }

    /**
     * @param array $data patient_id, doctor_id, report_id, test_ids[], package_ids[], extra_items[[description, price]],
     *                    discount_type, discount_value, notes, payment_amount, payment_method, payment_reference
     */
    public function createInvoice(array $data, int $userId): int
    {
        $patientId = (int) ($data['patient_id'] ?? 0);
        if (!$this->db->value('SELECT id FROM patients WHERE id = ? AND archived_at IS NULL', [$patientId])) {
            throw new ValidationException('Please select a valid patient.');
        }
        $items = $this->buildItems($data['test_ids'] ?? [], $data['package_ids'] ?? [], $data['extra_items'] ?? []);
        if (!$items) {
            throw new ValidationException('Add at least one test, package or item to the invoice.');
        }
        $totals = $this->calculate($items, (string) ($data['discount_type'] ?? 'fixed'), (float) ($data['discount_value'] ?? 0));

        return $this->db->transaction(function () use ($data, $userId, $patientId, $items, $totals) {
            $invoiceId = $this->db->insert('invoices', [
                'invoice_number'  => NumberGenerator::invoice(),
                'patient_id'      => $patientId,
                'doctor_id'       => !empty($data['doctor_id']) ? (int) $data['doctor_id'] : null,
                'report_id'       => !empty($data['report_id']) ? (int) $data['report_id'] : null,
                'subtotal'        => $totals['subtotal'],
                'discount_type'   => $totals['discount_type'],
                'discount_value'  => $totals['discount_value'],
                'discount_amount' => $totals['discount_amount'],
                'tax_rate'        => $totals['tax_rate'],
                'tax_amount'      => $totals['tax_amount'],
                'total'           => $totals['total'],
                'due_amount'      => $totals['total'],
                'status'          => $totals['total'] > 0 ? 'unpaid' : 'paid',
                'notes'           => $data['notes'] ?? null,
                'created_by'      => $userId,
            ]);
            foreach ($items as $it) {
                $this->db->insert('invoice_items', [
                    'invoice_id' => $invoiceId, 'test_id' => $it['test_id'], 'package_id' => $it['package_id'],
                    'description' => mb_substr($it['description'], 0, 255), 'quantity' => 1, 'unit_price' => $it['price'], 'amount' => $it['price'],
                ]);
            }
            AuditService::log('invoice.create', 'invoice', $invoiceId, 'Invoice created, total ' . $totals['total'], null, $totals, $userId);
            $amount = round((float) ($data['payment_amount'] ?? 0), 2);
            if ($amount > 0) {
                $this->recordPayment($invoiceId, $amount, (string) ($data['payment_method'] ?? 'cash'), $data['payment_reference'] ?? null, null, $userId);
            }
            return $invoiceId;
        });
    }

    /** Line items: packages at package price, individual tests not covered by a selected package at test price. */
    public function buildItems(array $testIds, array $packageIds, array $extra = []): array
    {
        $items = [];
        $covered = [];
        foreach (array_unique(array_map('intval', $packageIds)) as $pid) {
            $pkg = $this->db->fetch('SELECT * FROM test_packages WHERE id = ? AND is_active = 1', [$pid]);
            if ($pkg) {
                $items[] = ['test_id' => null, 'package_id' => (int) $pkg['id'], 'description' => $pkg['name'] . ' (Package)', 'price' => round((float) $pkg['price'], 2)];
                foreach ($this->db->column('SELECT test_id FROM test_package_items WHERE package_id = ?', [$pid]) as $tid) {
                    $covered[(int) $tid] = true;
                }
            }
        }
        foreach (array_unique(array_map('intval', $testIds)) as $tid) {
            if (isset($covered[$tid])) {
                continue;
            }
            $t = $this->db->fetch('SELECT id, name, code, price FROM tests WHERE id = ? AND is_active = 1 AND deleted_at IS NULL', [$tid]);
            if ($t) {
                $items[] = ['test_id' => (int) $t['id'], 'package_id' => null, 'description' => $t['name'] . ' [' . $t['code'] . ']', 'price' => round((float) $t['price'], 2)];
            }
        }
        foreach ($extra as $x) {
            $desc = trim((string) ($x['description'] ?? ''));
            $price = (float) ($x['price'] ?? 0);
            if ($desc !== '' && $price > 0) {
                $items[] = ['test_id' => null, 'package_id' => null, 'description' => $desc, 'price' => round($price, 2)];
            }
        }
        return $items;
    }

    public function calculate(array $items, string $discountType, float $discountValue): array
    {
        $subtotal = round(array_sum(array_column($items, 'price')), 2);
        $discountType = $discountType === 'percent' ? 'percent' : 'fixed';
        $discountValue = max(0.0, $discountValue);
        if ($discountType === 'percent' && $discountValue > 100) {
            throw new ValidationException('Discount percentage cannot exceed 100%.');
        }
        $discount = $discountType === 'percent' ? round($subtotal * $discountValue / 100, 2) : round($discountValue, 2);
        if ($discount > $subtotal) {
            throw new ValidationException('Discount cannot be greater than the subtotal.');
        }
        $taxRate = Settings::bool('tax_enabled') ? (float) Settings::get('tax_rate', 0) : 0.0;
        $taxable = $subtotal - $discount;
        $tax = round($taxable * $taxRate / 100, 2);
        return [
            'subtotal' => $subtotal, 'discount_type' => $discountType, 'discount_value' => round($discountValue, 2), 'discount_amount' => $discount,
            'tax_rate' => $taxRate, 'tax_amount' => $tax, 'total' => round($taxable + $tax, 2),
        ];
    }

    public function recordPayment(int $invoiceId, float $amount, string $method, ?string $reference, ?string $notes, int $userId): int
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new ValidationException('Payment amount must be greater than zero.');
        }
        if (!isset(self::METHODS[$method])) {
            throw new ValidationException('Invalid payment method.');
        }
        return $this->db->transaction(function () use ($invoiceId, $amount, $method, $reference, $notes, $userId) {
            $inv = $this->lock($invoiceId);
            if ($inv['status'] === 'cancelled') {
                throw new ValidationException('Cannot record payments on a cancelled invoice.');
            }
            if ($amount > (float) $inv['due_amount'] + 0.001) {
                throw new ValidationException('Payment (' . money($amount) . ') exceeds the due amount (' . money($inv['due_amount']) . ').');
            }
            $pid = $this->db->insert('payments', [
                'invoice_id' => $invoiceId, 'receipt_number' => NumberGenerator::receipt(), 'type' => 'payment', 'amount' => $amount,
                'method' => $method, 'reference_no' => $reference ?: null, 'notes' => $notes ?: null, 'received_by' => $userId,
            ]);
            $this->recalculate($invoiceId);
            AuditService::log('payment.create', 'invoice', $invoiceId, 'Payment ' . money($amount) . ' via ' . self::METHODS[$method], null, ['payment_id' => $pid], $userId);
            return $pid;
        });
    }

    public function refund(int $invoiceId, float $amount, string $method, string $reason, int $userId): int
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new ValidationException('Refund amount must be greater than zero.');
        }
        if (trim($reason) === '') {
            throw new ValidationException('A refund reason is required.');
        }
        return $this->db->transaction(function () use ($invoiceId, $amount, $method, $reason, $userId) {
            $inv = $this->lock($invoiceId);
            $refundable = round((float) $inv['paid_amount'] - (float) $inv['refunded_amount'], 2);
            if ($amount > $refundable + 0.001) {
                throw new ValidationException('Refund exceeds the refundable amount (' . money($refundable) . ').');
            }
            $pid = $this->db->insert('payments', [
                'invoice_id' => $invoiceId, 'receipt_number' => NumberGenerator::receipt(), 'type' => 'refund', 'amount' => $amount,
                'method' => isset(self::METHODS[$method]) ? $method : 'cash', 'notes' => mb_substr($reason, 0, 255), 'received_by' => $userId,
            ]);
            $this->recalculate($invoiceId);
            AuditService::log('payment.refund', 'invoice', $invoiceId, 'Refund ' . money($amount) . ': ' . $reason, null, ['payment_id' => $pid], $userId);
            return $pid;
        });
    }

    public function cancel(int $invoiceId, string $reason, int $userId): void
    {
        if (trim($reason) === '') {
            throw new ValidationException('A cancellation reason is required.');
        }
        $this->db->transaction(function () use ($invoiceId, $reason, $userId) {
            $inv = $this->lock($invoiceId);
            if ($inv['status'] === 'cancelled') {
                throw new ValidationException('Invoice already cancelled.');
            }
            if (round((float) $inv['paid_amount'] - (float) $inv['refunded_amount'], 2) > 0) {
                throw new ValidationException('Refund the collected amount before cancelling this invoice.');
            }
            $this->db->update('invoices', ['status' => 'cancelled', 'cancelled_at' => date('Y-m-d H:i:s'), 'cancel_reason' => mb_substr($reason, 0, 255), 'due_amount' => 0],
                'id = :id', ['id' => $invoiceId]);
            AuditService::log('invoice.cancel', 'invoice', $invoiceId, 'Invoice cancelled: ' . $reason, ['status' => $inv['status']], ['status' => 'cancelled'], $userId);
        });
    }

    public function recalculate(int $invoiceId): void
    {
        $inv = $this->db->fetch('SELECT * FROM invoices WHERE id = ?', [$invoiceId]);
        $paid = (float) $this->db->value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id = ? AND type = 'payment'", [$invoiceId]);
        $refunded = (float) $this->db->value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id = ? AND type = 'refund'", [$invoiceId]);
        $total = (float) $inv['total'];
        $due = max(0, round($total - $paid, 2));
        $status = match (true) {
            $inv['status'] === 'cancelled'            => 'cancelled',
            $refunded > 0 && $refunded >= $paid - 0.001 && $paid > 0 => 'refunded',
            $due <= 0.001                             => 'paid',
            $paid > 0                                 => 'partial',
            default                                   => 'unpaid',
        };
        $this->db->update('invoices', ['paid_amount' => round($paid, 2), 'refunded_amount' => round($refunded, 2), 'due_amount' => $status === 'cancelled' ? 0 : $due, 'status' => $status],
            'id = :id', ['id' => $invoiceId]);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetch(
            'SELECT i.*, p.name AS patient_name, p.title AS patient_title, p.patient_code, p.mobile, p.address, p.age_years, p.gender,
                    d.name AS doctor_name, u.name AS created_by_name, r.report_number
             FROM invoices i JOIN patients p ON p.id = i.patient_id LEFT JOIN doctors d ON d.id = i.doctor_id
             LEFT JOIN users u ON u.id = i.created_by LEFT JOIN reports r ON r.id = i.report_id WHERE i.id = ?', [$id]);
    }

    public function items(int $id): array
    {
        return $this->db->fetchAll('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id', [$id]);
    }

    public function payments(int $id): array
    {
        return $this->db->fetchAll('SELECT p.*, u.name AS received_by_name FROM payments p LEFT JOIN users u ON u.id = p.received_by WHERE p.invoice_id = ? ORDER BY p.id', [$id]);
    }

    /** Daily collection: payments/refunds by method for one date. */
    public function dailyCollection(string $date): array
    {
        $rows = $this->db->fetchAll(
            "SELECT p.*, i.invoice_number, pt.name AS patient_name, u.name AS received_by_name
             FROM payments p JOIN invoices i ON i.id = p.invoice_id JOIN patients pt ON pt.id = i.patient_id LEFT JOIN users u ON u.id = p.received_by
             WHERE DATE(p.paid_at) = ? ORDER BY p.paid_at", [$date]);
        $byMethod = array_fill_keys(array_keys(self::METHODS), ['payment' => 0.0, 'refund' => 0.0]);
        foreach ($rows as $r) {
            $byMethod[$r['method']][$r['type']] += (float) $r['amount'];
        }
        $collected = array_sum(array_map(fn ($m) => $m['payment'], $byMethod));
        $refunded = array_sum(array_map(fn ($m) => $m['refund'], $byMethod));
        $billed = (float) $this->db->value("SELECT COALESCE(SUM(total),0) FROM invoices WHERE DATE(invoice_date) = ? AND status <> 'cancelled'", [$date]);
        return ['rows' => $rows, 'by_method' => $byMethod, 'collected' => $collected, 'refunded' => $refunded, 'net' => $collected - $refunded, 'billed' => $billed];
    }

    /** Monthly collection: per-day totals for a YYYY-MM month. */
    public function monthlyCollection(string $month): array
    {
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));
        $pay = $this->db->fetchAll(
            "SELECT DATE(paid_at) d, SUM(CASE WHEN type='payment' THEN amount ELSE 0 END) collected, SUM(CASE WHEN type='refund' THEN amount ELSE 0 END) refunded
             FROM payments WHERE DATE(paid_at) BETWEEN ? AND ? GROUP BY DATE(paid_at)", [$start, $end]);
        $bill = $this->db->fetchAll(
            "SELECT DATE(invoice_date) d, COUNT(*) invoices, SUM(total) billed, SUM(discount_amount) discount
             FROM invoices WHERE status <> 'cancelled' AND DATE(invoice_date) BETWEEN ? AND ? GROUP BY DATE(invoice_date)", [$start, $end]);
        $days = [];
        for ($d = strtotime($start); $d <= strtotime($end); $d += 86400) {
            $k = date('Y-m-d', $d);
            $days[$k] = ['date' => $k, 'invoices' => 0, 'billed' => 0.0, 'discount' => 0.0, 'collected' => 0.0, 'refunded' => 0.0];
        }
        foreach ($pay as $p) {
            $days[$p['d']]['collected'] = (float) $p['collected'];
            $days[$p['d']]['refunded'] = (float) $p['refunded'];
        }
        foreach ($bill as $b) {
            $days[$b['d']]['invoices'] = (int) $b['invoices'];
            $days[$b['d']]['billed'] = (float) $b['billed'];
            $days[$b['d']]['discount'] = (float) $b['discount'];
        }
        $totals = ['invoices' => 0, 'billed' => 0.0, 'discount' => 0.0, 'collected' => 0.0, 'refunded' => 0.0];
        foreach ($days as $row) {
            foreach ($totals as $k => $_) {
                $totals[$k] += $row[$k];
            }
        }
        $totals['net'] = $totals['collected'] - $totals['refunded'];
        $totals['outstanding'] = (float) $this->db->value("SELECT COALESCE(SUM(due_amount),0) FROM invoices WHERE status IN ('unpaid','partial') AND DATE(invoice_date) BETWEEN ? AND ?", [$start, $end]);
        return ['days' => array_values($days), 'totals' => $totals];
    }

    private function lock(int $invoiceId): array
    {
        $inv = $this->db->fetch('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
        if (!$inv) {
            throw new ValidationException('Invoice not found.');
        }
        return $inv;
    }
}
