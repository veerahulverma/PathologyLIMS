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
use App\Services\AuditService;
use App\Services\Notifications\NotificationService;
use App\Services\Notifications\TemplateRenderer;

final class NotificationController extends Controller
{
    public function index(Request $r): Response
    {
        $where = ['1=1'];
        $params = [];
        foreach (['channel', 'status', 'event'] as $f) {
            if ($v = $r->str($f)) {
                $where[] = "n.{$f} = ?";
                $params[] = $v;
            }
        }
        if ($q = $r->str('q')) {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(n.recipient LIKE ? OR r.report_number LIKE ? OR p.name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $w = implode(' AND ', $where);
        $p = Paginator::query(
            "SELECT n.*, r.report_number, p.name AS patient_name FROM notifications n LEFT JOIN reports r ON r.id = n.report_id LEFT JOIN patients p ON p.id = n.patient_id WHERE {$w} ORDER BY n.id DESC",
            "SELECT COUNT(*) FROM notifications n LEFT JOIN reports r ON r.id = n.report_id LEFT JOIN patients p ON p.id = n.patient_id WHERE {$w}", $params, $this->page(), $this->perPage());
        return $this->view('notifications/index', ['title' => 'Notification History', 'p' => $p]);
    }

    public function show(Request $r, string $id): Response
    {
        $n = $this->db()->fetch('SELECT n.*, r.report_number, p.name AS patient_name FROM notifications n LEFT JOIN reports r ON r.id = n.report_id LEFT JOIN patients p ON p.id = n.patient_id WHERE n.id = ?', [(int) $id]);
        if (!$n) {
            throw new HttpException(404);
        }
        $logs = $this->db()->fetchAll('SELECT * FROM notification_logs WHERE notification_id = ? ORDER BY id', [$n['id']]);
        return $this->view('notifications/show', ['title' => 'Notification #' . $n['id'], 'n' => $n, 'logs' => $logs, 'retryable' => in_array($n['event'], NotificationService::RETRYABLE_EVENTS, true)]);
    }

    public function retry(Request $r, string $id): Response
    {
        try {
            $ok = (new NotificationService())->retry((int) $id, Auth::id());
            $msg = $ok ? 'Notification re-sent successfully.' : 'Retry failed - see the delivery log for the provider error.';
            $type = $ok ? 'success' : 'danger';
        } catch (ValidationException $e) {
            [$ok, $msg, $type] = [false, $e->getMessage(), 'danger'];
        }
        if ($r->isAjax()) {
            return $this->json(['ok' => $ok, 'message' => $msg], $ok ? 200 : 422);
        }
        $this->flash($type, $msg);
        return $this->back('/notifications/' . (int) $id);
    }

    public function templates(Request $r): Response
    {
        $rows = $this->db()->fetchAll('SELECT * FROM notification_templates ORDER BY event, channel');
        return $this->view('notifications/templates', ['title' => 'Message Templates', 'templates' => $rows]);
    }

    public function updateTemplate(Request $r, string $id): Response
    {
        $tpl = $this->findOr404('notification_templates', (int) $id);
        return $this->attempt(function () use ($r, $tpl) {
            $v = $this->validate(['subject' => 'nullable|max:255', 'body' => 'required|max:4000', 'wa_template_name' => 'nullable|max:120|regex:/^[a-z0-9_]+$/',
                'wa_language' => 'nullable|max:10', 'wa_params' => 'nullable|max:500', 'dlt_template_id' => 'nullable|max:40', 'is_active' => 'nullable|in:0,1'],
                ['wa_template_name' => 'WhatsApp template name', 'dlt_template_id' => 'DLT template ID']);
            $params = $v['wa_params'] !== null ? array_values(array_filter(array_map('trim', explode(',', $v['wa_params'])))) : [];
            foreach ($params as $p) {
                if (!preg_match('/^[a-z0-9_]+$/', $p)) {
                    throw new ValidationException('WhatsApp parameter names may only contain lowercase letters, digits and underscores.');
                }
            }
            $data = ['subject' => $v['subject'], 'body' => $v['body'], 'wa_template_name' => $v['wa_template_name'], 'wa_language' => $v['wa_language'],
                'wa_params' => $params ? json_encode($params) : null, 'dlt_template_id' => $v['dlt_template_id'], 'is_active' => (int) ($v['is_active'] ?? 0)];
            $this->db()->update('notification_templates', $data, 'id = :id', ['id' => $tpl['id']]);
            [$o, $n] = AuditService::diff($tpl, $data);
            AuditService::log('notification_template.update', 'notification_template', (int) $tpl['id'], 'Template updated: ' . $tpl['name'], $o, $n);
            $this->flash('success', 'Template saved. Placeholders: ' . implode(', ', array_map(fn ($x) => '{' . $x . '}', TemplateRenderer::placeholders($data['body']))));
            return $this->redirect('/notification-templates');
        }, '/notification-templates');
    }
}
