<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class DashboardService
{
    public function __construct(private ?Database $db = null)
    {
        $this->db ??= Database::instance();
    }

    public function stats(): array
    {
        $db = $this->db;
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $netSql = "SELECT COALESCE(SUM(CASE WHEN type='payment' THEN amount ELSE -amount END),0) FROM payments WHERE paid_at >= ? AND paid_at < ?";
        return [
            'total_patients'      => (int) $db->value('SELECT COUNT(*) FROM patients WHERE archived_at IS NULL'),
            'total_reports'       => (int) $db->value("SELECT COUNT(*) FROM reports WHERE status <> 'cancelled'"),
            'today_registrations' => (int) $db->value('SELECT COUNT(*) FROM patients WHERE registered_at >= ?', [$today]),
            'today_reports'       => (int) $db->value('SELECT COUNT(*) FROM reports WHERE created_at >= ?', [$today]),
            'pending_samples'     => (int) $db->value("SELECT COUNT(*) FROM samples WHERE status IN ('pending_collection','collected','received')"),
            'pending_reports'     => (int) $db->value("SELECT COUNT(*) FROM reports WHERE status IN ('draft','pending_verification','verified')"),
            'awaiting_verification' => (int) $db->value("SELECT COUNT(*) FROM reports WHERE status = 'pending_verification'"),
            'completed_reports'   => (int) $db->value("SELECT COUNT(*) FROM reports WHERE status = 'finalized'"),
            'delivered_reports'   => (int) $db->value("SELECT COUNT(*) FROM reports WHERE status = 'finalized' AND delivered_at IS NOT NULL"),
            'today_revenue'       => (float) $db->value($netSql, [$today, date('Y-m-d', strtotime('+1 day'))]),
            'monthly_revenue'     => (float) $db->value($netSql, [$monthStart, date('Y-m-01', strtotime('+1 month', strtotime($monthStart)))]),
            'outstanding'         => (float) $db->value("SELECT COALESCE(SUM(due_amount),0) FROM invoices WHERE status IN ('unpaid','partial')"),
            'failed_notifications' => (int) $db->value("SELECT COUNT(*) FROM notifications WHERE status = 'failed' AND created_at >= (NOW() - INTERVAL 7 DAY)"),
        ];
    }

    /** Last 12 months: reports created and net revenue. */
    public function monthlySeries(): array
    {
        $start = date('Y-m-01', strtotime('-11 months', strtotime(date('Y-m-01'))));
        $labels = [];
        $reports = [];
        $revenue = [];
        for ($i = 0; $i < 12; $i++) {
            $k = date('Y-m', strtotime("+{$i} months", strtotime($start)));
            $labels[$k] = date('M Y', strtotime($k . '-01'));
            $reports[$k] = 0;
            $revenue[$k] = 0.0;
        }
        foreach ($this->db->fetchAll("SELECT DATE_FORMAT(created_at, '%Y-%m') m, COUNT(*) c FROM reports WHERE created_at >= ? AND status <> 'cancelled' GROUP BY m", [$start]) as $r) {
            if (isset($reports[$r['m']])) {
                $reports[$r['m']] = (int) $r['c'];
            }
        }
        foreach ($this->db->fetchAll("SELECT DATE_FORMAT(paid_at, '%Y-%m') m, SUM(CASE WHEN type='payment' THEN amount ELSE -amount END) s FROM payments WHERE paid_at >= ? GROUP BY m", [$start]) as $r) {
            if (isset($revenue[$r['m']])) {
                $revenue[$r['m']] = round((float) $r['s'], 2);
            }
        }
        return ['labels' => array_values($labels), 'reports' => array_values($reports), 'revenue' => array_values($revenue)];
    }

    public function recentPatients(int $n = 6): array
    {
        return $this->db->fetchAll('SELECT id, patient_code, name, gender, age_years, mobile, registered_at FROM patients WHERE archived_at IS NULL ORDER BY id DESC LIMIT ' . $n);
    }

    public function recentReports(int $n = 8): array
    {
        return $this->db->fetchAll('SELECT id, report_number, patient_name, status, created_at FROM reports ORDER BY id DESC LIMIT ' . $n);
    }

    public function recentActivity(int $n = 10): array
    {
        return $this->db->fetchAll('SELECT a.action, a.description, a.created_at, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT ' . $n);
    }
}
