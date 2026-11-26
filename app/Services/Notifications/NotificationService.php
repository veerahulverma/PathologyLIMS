<?php
declare(strict_types=1);

namespace App\Services\Notifications;

use App\Core\App;
use App\Core\Database;
use App\Core\Logger;
use App\Services\AuditService;
use App\Services\DownloadTokenService;
use App\Services\PdfService;
use App\Services\Settings;

/**
 * Orchestrates WhatsApp / SMS / Email notifications with full logging and retry.
 * Secrets (OTP codes, reset links, one-time download links) are NEVER stored in the
 * notifications table: bodies are saved redacted and download links are re-issued on retry.
 */
final class NotificationService
{
    public const CHANNELS = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'];
    public const RETRYABLE_EVENTS = ['report_ready', 'registration'];
    public const MAX_AUTO_ATTEMPTS = 3;

    public function __construct(private ?Database $db = null)
    {
        $this->db ??= Database::instance();
    }

    public static function http(): HttpClient
    {
        return App::get(HttpClient::class);
    }

    public static function mailer(): MailTransport
    {
        return App::get(MailTransport::class);
    }

    /** Register default transports according to NOTIFICATION_DRIVER / MAIL_DRIVER. */
    public static function registerDefaults(): void
    {
        App::bind(HttpClient::class, fn () => App::config('app.notification_driver') === 'live' ? new CurlHttpClient() : new LogHttpClient());
        App::bind(MailTransport::class, fn () => App::config('app.mail_driver') === 'smtp' ? new SmtpMailTransport() : new LogMailTransport());
    }

    public static function channelConfigured(string $channel): bool
    {
        return match ($channel) {
            'whatsapp' => WhatsAppChannel::isConfigured(),
            'sms'      => SmsChannel::isConfigured(),
            'email'    => Settings::bool('mail_enabled') && (App::config('app.mail_driver') !== 'smtp' || Settings::get('smtp_host')),
            default    => false,
        };
    }

    // ------------------------------------------------------------- events
    /** @return array<string, array{status:string, message:string, id?:int}> per channel */
    public function sendReportReady(int $reportId, ?array $channels = null, ?int $userId = null): array
    {
        $r = $this->db->fetch(
            'SELECT r.id, r.report_number, r.status, r.patient_id, p.name, p.title, p.mobile, p.whatsapp, p.email,
                    p.notify_whatsapp, p.notify_sms, p.notify_email, p.anonymized_at
             FROM reports r JOIN patients p ON p.id = r.patient_id WHERE r.id = ?', [$reportId]);
        if (!$r || $r['status'] !== 'finalized') {
            return ['_' => ['status' => 'skipped', 'message' => 'Report is not finalized.']];
        }
        $channels ??= array_filter(array_map('trim', explode(',', (string) Settings::get('notify_channels', 'whatsapp,sms,email'))));
        $vars = [
            'patient_name'  => trim(($r['title'] ? $r['title'] . ' ' : '') . $r['name']),
            'report_number' => $r['report_number'],
            'lab_name'      => (string) Settings::get('lab_name', ''),
            'lab_phone'     => (string) Settings::get('lab_phone', ''),
            'portal_url'    => url('/portal'),
        ];
        $out = [];
        foreach ($channels as $ch) {
            if (!isset(self::CHANNELS[$ch])) {
                continue;
            }
            $recipient = match ($ch) { 'whatsapp' => $r['whatsapp'] ?: $r['mobile'], 'sms' => $r['mobile'], 'email' => $r['email'] };
            $optIn = (int) $r['notify_' . $ch] === 1;
            if (!$optIn || !$recipient || $r['anonymized_at']) {
                $out[$ch] = ['status' => 'skipped', 'message' => !$optIn ? 'Patient opted out' : 'No ' . self::CHANNELS[$ch] . ' contact on file'];
                continue;
            }
            if (!self::channelConfigured($ch)) {
                $out[$ch] = ['status' => 'skipped', 'message' => self::CHANNELS[$ch] . ' is not enabled/configured in Settings'];
                continue;
            }
            $id = $this->queue($ch, 'report_ready', (string) $recipient, $vars, ['patient_id' => (int) $r['patient_id'], 'report_id' => $reportId, 'created_by' => $userId, 'needs_link' => true]);
            if (!$id) {
                $out[$ch] = ['status' => 'skipped', 'message' => 'No active template for ' . self::CHANNELS[$ch]];
                continue;
            }
            $ok = $this->attempt($id);
            $out[$ch] = ['status' => $ok ? 'sent' : 'failed', 'message' => $ok ? 'Sent' : (string) $this->db->value('SELECT last_error FROM notifications WHERE id = ?', [$id]), 'id' => $id];
        }
        if (array_filter($out, fn ($o) => $o['status'] === 'sent')) {
            $this->db->query('UPDATE reports SET delivered_at = COALESCE(delivered_at, NOW()) WHERE id = ?', [$reportId]);
        }
        AuditService::log('notification.report_ready', 'report', $reportId, 'Report notification: ' . json_encode(array_map(fn ($o) => $o['status'], $out)), null, null, $userId);
        return $out;
    }

    public function sendRegistration(int $patientId, ?int $userId = null): array
    {
        $p = $this->db->fetch('SELECT * FROM patients WHERE id = ?', [$patientId]);
        if (!$p) {
            return [];
        }
        $vars = ['patient_name' => trim(($p['title'] ? $p['title'] . ' ' : '') . $p['name']), 'patient_code' => $p['patient_code'],
                 'lab_name' => (string) Settings::get('lab_name', ''), 'portal_url' => url('/portal')];
        $out = [];
        if (Settings::bool('sms_notify_registration', true) && (int) $p['notify_sms'] === 1 && $p['mobile'] && self::channelConfigured('sms')) {
            if ($id = $this->queue('sms', 'registration', $p['mobile'], $vars, ['patient_id' => $patientId, 'created_by' => $userId])) {
                $out['sms'] = $this->attempt($id) ? 'sent' : 'failed';
            }
        }
        if ((int) $p['notify_email'] === 1 && $p['email'] && self::channelConfigured('email')) {
            if ($id = $this->queue('email', 'registration', $p['email'], $vars, ['patient_id' => $patientId, 'created_by' => $userId])) {
                $out['email'] = $this->attempt($id) ? 'sent' : 'failed';
            }
        }
        return $out;
    }

    /** OTP over SMS. The code is passed at runtime only; the stored body is redacted. */
    public function sendOtp(int $userId, string $mobile, string $otp, ?int $patientId = null): bool
    {
        if (!self::channelConfigured('sms')) {
            Logger::info('OTP requested but SMS is not configured', ['user_id' => $userId], 'notifications');
            return false;
        }
        $id = $this->queue('sms', 'otp', $mobile, ['lab_name' => (string) Settings::get('lab_name', '')], ['user_id' => $userId, 'patient_id' => $patientId, 'secret' => ['otp']]);
        return $id ? $this->attempt($id, ['otp' => $otp]) : false;
    }

    public function sendPasswordReset(array $user, string $link): bool
    {
        if (!self::channelConfigured('email') || empty($user['email'])) {
            return false;
        }
        $id = $this->queue('email', 'password_reset', $user['email'], ['user_name' => $user['name'], 'lab_name' => (string) Settings::get('lab_name', '')],
            ['user_id' => (int) $user['id'], 'secret' => ['reset_link']]);
        return $id ? $this->attempt($id, ['reset_link' => $link]) : false;
    }

    /** Send a test message from the Settings screen. */
    public function sendTest(string $channel, string $recipient, ?int $userId = null): array
    {
        $lab = (string) Settings::get('lab_name', 'Lab');
        $text = 'Test message from ' . $lab . ' LIMS. Your ' . (self::CHANNELS[$channel] ?? $channel) . ' integration is working.';
        $result = match ($channel) {
            'whatsapp' => (new WhatsAppChannel(self::http()))->send($recipient, ['wa_template_name' => Settings::bool('wa_use_template', true) ? 'hello_world' : null, 'wa_language' => 'en_US', 'wa_params' => '[]'], [], $text),
            'sms'      => (new SmsChannel(self::http()))->send($recipient, $text, ['dlt_template_id' => '', 'vars' => []]),
            'email'    => self::mailer()->send($recipient, '', 'Test email - ' . $lab, '<p>' . e($text) . '</p>', $text),
            default    => ['ok' => false, 'error' => 'Unknown channel'],
        };
        AuditService::log('notification.test', 'settings', null, 'Test ' . $channel . ' -> ' . ($result['ok'] ? 'OK' : 'FAILED'), null, null, $userId);
        return $result;
    }

    // ------------------------------------------------------- queue / attempt
    /** Create a pending notification row. Returns id or null when no active template exists. */
    public function queue(string $channel, string $event, string $recipient, array $vars, array $context = []): ?int
    {
        $tpl = $this->db->fetch('SELECT * FROM notification_templates WHERE channel = ? AND event = ? AND is_active = 1', [$channel, $event]);
        if (!$tpl) {
            return null;
        }
        $secretKeys = array_merge($context['secret'] ?? [], !empty($context['needs_link']) ? ['secure_download_link'] : []);
        $redactedVars = $vars;
        foreach ($secretKeys as $k) {
            $redactedVars[$k] = '[hidden]';
        }
        $redactedVars['link_expires_at'] ??= '';
        return $this->db->insert('notifications', [
            'channel'    => $channel,
            'event'      => $event,
            'recipient'  => mb_substr($recipient, 0, 190),
            'patient_id' => $context['patient_id'] ?? null,
            'report_id'  => $context['report_id'] ?? null,
            'user_id'    => $context['user_id'] ?? null,
            'subject'    => $tpl['subject'] ? TemplateRenderer::render($tpl['subject'], $redactedVars, false) : null,
            'body'       => TemplateRenderer::render($tpl['body'], $redactedVars, false),
            'payload'    => json_encode(['vars' => $vars, 'needs_link' => !empty($context['needs_link']), 'secret' => $context['secret'] ?? []], JSON_UNESCAPED_UNICODE),
            'status'     => 'pending',
            'created_by' => $context['created_by'] ?? null,
        ]);
    }

    /** Perform one delivery attempt. $runtimeVars carry secrets that are never persisted. */
    public function attempt(int $id, array $runtimeVars = []): bool
    {
        $n = $this->db->fetch('SELECT * FROM notifications WHERE id = ?', [$id]);
        if (!$n) {
            return false;
        }
        $tpl = $this->db->fetch('SELECT * FROM notification_templates WHERE channel = ? AND event = ?', [$n['channel'], $n['event']]);
        $payload = json_decode((string) $n['payload'], true) ?: [];
        $vars = array_merge($payload['vars'] ?? [], $runtimeVars);
        $tokenId = null;
        $attemptNo = (int) $n['attempts'] + 1;

        try {
            if (!$tpl) {
                throw new \RuntimeException('Template not found');
            }
            foreach ($payload['secret'] ?? [] as $k) {
                if (!isset($runtimeVars[$k])) {
                    throw new \RuntimeException('This message contains a one-time secret and cannot be re-sent. Request a new one instead.');
                }
            }
            if (!empty($payload['needs_link'])) {
                $link = (new DownloadTokenService($this->db))->create((int) $n['report_id'], $n['channel'], $n['created_by'] ? (int) $n['created_by'] : null);
                $tokenId = $link['id'];
                $vars['secure_download_link'] = $link['url'];
                $vars['link_expires_at'] = fmt_datetime($link['expires_at']);
            }
            $text = TemplateRenderer::render($tpl['body'], $vars, false);
            $result = match ($n['channel']) {
                'whatsapp' => (new WhatsAppChannel(self::http()))->send($n['recipient'], $tpl, $vars, $text),
                'sms'      => (new SmsChannel(self::http()))->send($n['recipient'], $text, [
                    'dlt_template_id' => $tpl['dlt_template_id'], 'vars' => TemplateRenderer::orderedValues($tpl['body'], $vars)]),
                'email'    => $this->sendEmail($n, $tpl, $vars),
            };
        } catch (\Throwable $e) {
            $result = ['ok' => false, 'provider_id' => null, 'status' => 0, 'response' => '', 'error' => $e->getMessage()];
        }

        if (!$result['ok'] && $tokenId) {
            (new DownloadTokenService($this->db))->revoke($tokenId);
        }
        $this->db->insert('notification_logs', [
            'notification_id' => $id, 'attempt_no' => min(255, $attemptNo), 'status' => $result['ok'] ? 'sent' : 'failed',
            'http_code' => $result['status'] ?: null, 'response' => self::redactResponse((string) $result['response']),
            'error' => $result['error'] ? mb_substr((string) $result['error'], 0, 1000) : null,
        ]);
        $this->db->update('notifications', [
            'status'              => $result['ok'] ? 'sent' : 'failed',
            'attempts'            => min(255, $attemptNo),
            'provider'            => $n['channel'] === 'sms' ? (string) Settings::get('sms_provider') : ($n['channel'] === 'email' ? App::config('app.mail_driver') : 'whatsapp_cloud'),
            'provider_message_id' => $result['provider_id'] ? mb_substr((string) $result['provider_id'], 0, 190) : $n['provider_message_id'],
            'last_error'          => $result['ok'] ? null : mb_substr((string) $result['error'], 0, 1000),
            'sent_at'             => $result['ok'] ? date('Y-m-d H:i:s') : $n['sent_at'],
        ], 'id = :id', ['id' => $id]);
        return (bool) $result['ok'];
    }

    private function sendEmail(array $n, array $tpl, array $vars): array
    {
        $subject = TemplateRenderer::render((string) $tpl['subject'], $vars, false);
        $html = TemplateRenderer::render($tpl['body'], $vars, true);
        $text = trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>'], ["\n", "\n\n"], $html))));
        $attachments = [];
        if ($n['event'] === 'report_ready' && Settings::bool('mail_attach_pdf') && $n['report_id']) {
            $number = (string) $this->db->value('SELECT report_number FROM reports WHERE id = ?', [$n['report_id']]);
            $attachments[] = ['name' => $number . '.pdf', 'content' => (new PdfService($this->db))->finalizedPdf((int) $n['report_id']), 'mime' => 'application/pdf'];
        }
        $layout = \App\Core\View::renderFile('emails/layout', ['subject' => $subject, 'content' => $html]);
        return self::mailer()->send($n['recipient'], (string) ($vars['patient_name'] ?? $vars['user_name'] ?? ''), $subject, $layout, $text, $attachments);
    }

    public function retry(int $id, ?int $userId = null): bool
    {
        $n = $this->db->fetch('SELECT * FROM notifications WHERE id = ?', [$id]);
        if (!$n || !in_array($n['event'], self::RETRYABLE_EVENTS, true)) {
            throw new \App\Core\ValidationException('This notification cannot be retried (it contained a one-time secret).');
        }
        if ($n['report_id'] && $this->db->value('SELECT status FROM reports WHERE id = ?', [$n['report_id']]) !== 'finalized') {
            throw new \App\Core\ValidationException('The report is no longer finalized; notification not re-sent.');
        }
        $ok = $this->attempt($id);
        AuditService::log('notification.retry', 'notification', $id, 'Manual retry: ' . ($ok ? 'sent' : 'failed'), null, null, $userId);
        if ($ok && $n['report_id']) {
            $this->db->query('UPDATE reports SET delivered_at = COALESCE(delivered_at, NOW()) WHERE id = ?', [$n['report_id']]);
        }
        return $ok;
    }

    /** Cron: retry failed retryable notifications from the last 24h (max 3 attempts each). */
    public function processRetries(): int
    {
        $rows = $this->db->fetchAll(
            "SELECT n.id FROM notifications n LEFT JOIN reports r ON r.id = n.report_id
             WHERE n.status = 'failed' AND n.attempts < ? AND n.event IN ('report_ready','registration')
               AND n.created_at >= (NOW() - INTERVAL 1 DAY) AND (n.report_id IS NULL OR r.status = 'finalized')
             ORDER BY n.id LIMIT 50", [self::MAX_AUTO_ATTEMPTS]);
        $sent = 0;
        foreach ($rows as $row) {
            $sent += $this->attempt((int) $row['id']) ? 1 : 0;
        }
        return $sent;
    }

    /** WhatsApp webhook delivery receipts: sent / delivered / read / failed. */
    public function handleWhatsAppStatuses(array $payload): int
    {
        $updated = 0;
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                foreach ($change['value']['statuses'] ?? [] as $st) {
                    $map = ['sent' => 'sent', 'delivered' => 'delivered', 'read' => 'read', 'failed' => 'failed'];
                    $status = $map[$st['status'] ?? ''] ?? null;
                    if (!$status || empty($st['id'])) {
                        continue;
                    }
                    $n = $this->db->fetch('SELECT id, status FROM notifications WHERE provider_message_id = ?', [(string) $st['id']]);
                    if (!$n) {
                        continue;
                    }
                    $rank = ['pending' => 0, 'failed' => 1, 'sent' => 2, 'delivered' => 3, 'read' => 4];
                    if ($status !== 'failed' && $rank[$status] <= $rank[$n['status']]) {
                        continue;
                    }
                    $err = $status === 'failed' ? mb_substr((string) ($st['errors'][0]['title'] ?? $st['errors'][0]['message'] ?? 'Delivery failed'), 0, 1000) : null;
                    $this->db->update('notifications', ['status' => $status, 'delivered_at' => in_array($status, ['delivered', 'read'], true) ? date('Y-m-d H:i:s') : null, 'last_error' => $err],
                        'id = :id', ['id' => $n['id']]);
                    $this->db->insert('notification_logs', ['notification_id' => $n['id'], 'attempt_no' => 0, 'status' => $status, 'response' => 'webhook', 'error' => $err]);
                    $updated++;
                }
            }
        }
        return $updated;
    }

    private static function redactResponse(string $response): string
    {
        return mb_substr((string) preg_replace('#/r/[A-Za-z0-9_-]{20,}#', '/r/[token]', $response), 0, 2000);
    }
}
