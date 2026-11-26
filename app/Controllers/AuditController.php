<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;

final class AuditController extends Controller
{
    public function audit(Request $r): Response
    {
        [$w, $params] = $this->filters($r, 'a', ['action' => 'a.action LIKE ?', 'entity_type' => 'a.entity_type = ?', 'user_id' => 'a.user_id = ?']);
        if ($id = $r->int('entity_id')) {
            $w .= ' AND a.entity_id = ?';
            $params[] = $id;
        }
        $p = Paginator::query("SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE {$w} ORDER BY a.id DESC",
            "SELECT COUNT(*) FROM audit_logs a WHERE {$w}", $params, $this->page(), $this->perPage());
        return $this->view('audit/index', ['title' => 'Audit Trail', 'p' => $p,
            'users' => $this->db()->fetchAll("SELECT u.id, u.name FROM users u JOIN roles r ON r.id=u.role_id WHERE r.slug <> 'patient' ORDER BY u.name"),
            'entities' => $this->db()->column('SELECT DISTINCT entity_type FROM audit_logs WHERE entity_type IS NOT NULL ORDER BY entity_type')]);
    }

    public function logins(Request $r): Response
    {
        [$w, $params] = $this->filters($r, 'l', ['identifier' => 'l.identifier LIKE ?', 'guard' => 'l.guard = ?']);
        if (($s = $r->str('success')) !== '') {
            $w .= ' AND l.success = ?';
            $params[] = (int) $s;
        }
        $p = Paginator::query("SELECT l.*, u.name AS user_name FROM login_logs l LEFT JOIN users u ON u.id = l.user_id WHERE {$w} ORDER BY l.id DESC",
            "SELECT COUNT(*) FROM login_logs l WHERE {$w}", $params, $this->page(), $this->perPage());
        return $this->view('audit/logins', ['title' => 'Login Activity', 'p' => $p]);
    }

    public function access(Request $r): Response
    {
        [$w, $params] = $this->filters($r, 'l', ['access_type' => 'l.access_type = ?']);
        if (($s = $r->str('success')) !== '') {
            $w .= ' AND l.success = ?';
            $params[] = (int) $s;
        }
        $p = Paginator::query("SELECT l.*, r.report_number, u.name AS user_name FROM report_access_logs l LEFT JOIN reports r ON r.id = l.report_id LEFT JOIN users u ON u.id = l.user_id WHERE {$w} ORDER BY l.id DESC",
            "SELECT COUNT(*) FROM report_access_logs l WHERE {$w}", $params, $this->page(), $this->perPage());
        return $this->view('audit/access', ['title' => 'Report Access Logs', 'p' => $p]);
    }

    private function filters(Request $r, string $alias, array $map): array
    {
        $where = ['1=1'];
        $params = [];
        foreach ($map as $key => $sql) {
            $v = $r->str($key);
            if ($v !== '') {
                $where[] = $sql;
                $params[] = str_contains($sql, 'LIKE') ? '%' . addcslashes($v, '%_\\') . '%' : $v;
            }
        }
        if ($from = $r->str('from')) {
            $where[] = "{$alias}.created_at >= ?";
            $params[] = $from;
        }
        if ($to = $r->str('to')) {
            $where[] = "{$alias}.created_at < DATE_ADD(?, INTERVAL 1 DAY)";
            $params[] = $to;
        }
        return [implode(' AND ', $where), $params];
    }
}
