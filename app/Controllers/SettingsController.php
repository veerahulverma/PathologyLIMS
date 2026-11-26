<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\Notifications\NotificationService;
use App\Services\Notifications\SmsChannel;
use App\Services\Settings;
use App\Services\UploadService;

/** All laboratory settings, grouped by section. Secret fields are encrypted and never echoed back. */
final class SettingsController extends Controller
{
    /** section => [label, icon, fields => [key => [label, type, rules, options/help]]] */
    public static function sections(): array
    {
        $tz = array_combine(\DateTimeZone::listIdentifiers(), \DateTimeZone::listIdentifiers());
        return [
            'lab' => ['Laboratory', 'fa-hospital', [
                'lab_name' => ['Laboratory name', 'text', 'required|max:150'],
                'lab_tagline' => ['Tagline', 'text', 'nullable|max:150'],
                'lab_address' => ['Address', 'textarea', 'nullable|max:500'],
                'lab_phone' => ['Phone', 'text', 'nullable|max:60'],
                'lab_email' => ['Email', 'text', 'nullable|email'],
                'lab_website' => ['Website', 'text', 'nullable|max:150'],
                'lab_registration_no' => ['Registration / NABL no.', 'text', 'nullable|max:120'],
                'lab_gstin' => ['GSTIN', 'text', 'nullable|max:20'],
                'lab_logo' => ['Logo (PNG/JPG, max 2 MB)', 'image', ''],
                'lab_stamp' => ['Lab stamp / seal image', 'image', ''],
            ]],
            'general' => ['General', 'fa-sliders', [
                'currency_symbol' => ['Currency symbol', 'text', 'required|max:5'],
                'currency_code' => ['Currency code', 'text', 'required|max:5'],
                'date_format' => ['Date format', 'select', 'required', ['d-m-Y' => '31-12-2026', 'd/m/Y' => '31/12/2026', 'Y-m-d' => '2026-12-31', 'd M Y' => '31 Dec 2026', 'm/d/Y' => '12/31/2026']],
                'time_format' => ['Time format', 'select', 'required', ['h:i A' => '02:30 PM', 'H:i' => '14:30']],
                'timezone' => ['Timezone', 'select', 'required', $tz],
                'items_per_page' => ['Rows per page', 'number', 'required|integer|between:5,100'],
                'patient_prefix' => ['Patient ID prefix', 'text', 'required|max:6|regex:/^[A-Z0-9]+$/'],
                'report_prefix' => ['Report number prefix', 'text', 'required|max:6|regex:/^[A-Z0-9]+$/'],
                'invoice_prefix' => ['Invoice number prefix', 'text', 'required|max:6|regex:/^[A-Z0-9]+$/'],
                'receipt_prefix' => ['Receipt number prefix', 'text', 'required|max:6|regex:/^[A-Z0-9]+$/'],
                'sample_prefix' => ['Sample ID prefix', 'text', 'required|max:4|regex:/^[A-Z0-9]+$/'],
            ]],
            'report' => ['Reports & PDF', 'fa-file-medical', [
                'report_footer_text' => ['Report footer text', 'textarea', 'nullable|max:500'],
                'report_end_text' => ['End-of-report text', 'text', 'nullable|max:100'],
                'default_template_id' => ['Default report template', 'template', 'nullable|integer'],
                'auto_notify_on_finalize' => ['Automatically notify patient when a report is finalized', 'bool', ''],
                'notify_channels' => ['Channels used for report notifications', 'channels', ''],
                'link_expiry_hours' => ['One-time download link validity (hours)', 'number', 'required|integer|between:1,720'],
                'link_require_verification' => ['Ask for last 4 digits of the registered mobile before download', 'bool', ''],
                'portal_enabled' => ['Enable patient portal', 'bool', ''],
            ]],
            'invoice' => ['Billing', 'fa-file-invoice', [
                'tax_enabled' => ['Apply tax on invoices', 'bool', ''],
                'tax_label' => ['Tax label', 'text', 'nullable|max:20'],
                'tax_rate' => ['Tax rate (%)', 'number', 'required|numeric|between:0,50'],
                'invoice_footer' => ['Invoice footer', 'textarea', 'nullable|max:500'],
                'doctor_commission_enabled' => ['Enable referral commission tracking (ONLY where legally permitted - NMC regulations prohibit fee-splitting for doctors in India)', 'bool', ''],
            ]],
            'whatsapp' => ['WhatsApp', 'fa-whatsapp', [
                'wa_enabled' => ['Enable WhatsApp notifications', 'bool', ''],
                'wa_api_version' => ['Graph API version', 'text', 'required|max:10|regex:/^v[0-9.]+$/'],
                'wa_phone_number_id' => ['Phone number ID', 'text', 'nullable|max:40|regex:/^[0-9]*$/'],
                'wa_business_account_id' => ['WhatsApp Business Account ID', 'text', 'nullable|max:40|regex:/^[0-9]*$/'],
                'wa_access_token' => ['Permanent access token', 'secret', 'nullable|max:1000'],
                'wa_app_secret' => ['App secret (webhook signature check)', 'secret', 'nullable|max:200'],
                'wa_webhook_verify_token' => ['Webhook verify token', 'secret', 'nullable|max:200'],
                'wa_use_template' => ['Send approved template messages (required for business-initiated messages)', 'bool', ''],
                'wa_default_country_code' => ['Default country code', 'text', 'required|max:4|regex:/^[0-9]+$/'],
            ]],
            'sms' => ['SMS', 'fa-comment-sms', [
                'sms_enabled' => ['Enable SMS notifications', 'bool', ''],
                'sms_provider' => ['Provider', 'select', 'required', array_map(fn ($p) => $p[0], SmsChannel::PROVIDERS)],
                'sms_api_key' => ['API key / Auth key / Account SID', 'secret', 'nullable|max:500'],
                'sms_api_secret' => ['API secret / Auth token (Twilio)', 'secret', 'nullable|max:500'],
                'sms_sender_id' => ['Sender ID (DLT header) / From number', 'text', 'nullable|max:20'],
                'sms_entity_id' => ['DLT Principal Entity ID', 'text', 'nullable|max:40'],
                'sms_route' => ['Route (Fast2SMS, optional)', 'text', 'nullable|max:30'],
                'sms_generic_url' => ['Generic gateway URL (placeholders: {mobile} {mobile10} {message} {sender} {template_id} {entity_id} {api_key})', 'text', 'nullable|max:500'],
                'sms_generic_method' => ['Generic gateway method', 'select', 'required', ['POST' => 'POST', 'GET' => 'GET']],
                'sms_generic_body' => ['Generic POST body (JSON or form-encoded, placeholders allowed)', 'textarea', 'nullable|max:2000'],
                'sms_generic_success' => ['Success marker text in response (optional)', 'text', 'nullable|max:100'],
                'sms_notify_registration' => ['Send registration SMS to new patients', 'bool', ''],
            ]],
            'email' => ['Email (SMTP)', 'fa-envelope', [
                'mail_enabled' => ['Enable email notifications', 'bool', ''],
                'smtp_host' => ['SMTP host', 'text', 'nullable|max:190'],
                'smtp_port' => ['SMTP port', 'number', 'required|integer|between:1,65535'],
                'smtp_username' => ['SMTP username', 'text', 'nullable|max:190'],
                'smtp_password' => ['SMTP password', 'secret', 'nullable|max:500'],
                'smtp_encryption' => ['Encryption', 'select', 'required', ['tls' => 'STARTTLS (587)', 'ssl' => 'SSL/TLS (465)', 'none' => 'None']],
                'mail_from_address' => ['Sender email', 'text', 'required|email'],
                'mail_from_name' => ['Sender name', 'text', 'nullable|max:150'],
                'mail_attach_pdf' => ['Attach the PDF to report-ready emails (sends health data by email; secure link is preferred)', 'bool', ''],
            ]],
            'security' => ['Security & Privacy', 'fa-shield-halved', [
                'session_timeout_minutes' => ['Idle session timeout (minutes)', 'number', 'required|integer|between:5,480'],
                'login_max_attempts' => ['Failed logins before lockout', 'number', 'required|integer|between:3,20'],
                'login_lockout_minutes' => ['Lockout duration (minutes)', 'number', 'required|integer|between:1,1440'],
                'password_min_length' => ['Minimum password length', 'number', 'required|integer|between:8,64'],
                'retention_logs_days' => ['Keep login / access logs for (days)', 'number', 'required|integer|between:30,3650'],
                'retention_notifications_days' => ['Keep notification message bodies for (days)', 'number', 'required|integer|between:30,3650'],
                'consent_version' => ['Consent text version', 'text', 'required|max:20'],
                'consent_text' => ['Patient consent text (DPDP Act, 2023)', 'textarea', 'required|max:3000'],
                'backup_keep_count' => ['Number of backups to keep', 'number', 'required|integer|between:1,100'],
            ]],
        ];
    }

    public function index(Request $r): Response
    {
        return $this->redirect('/settings/lab');
    }

    public function show(Request $r, string $section): Response
    {
        $sections = self::sections();
        if (!isset($sections[$section])) {
            throw new HttpException(404);
        }
        return $this->view('settings/show', [
            'title' => 'Settings - ' . $sections[$section][0], 'section' => $section, 'sections' => $sections,
            'templates' => $this->db()->fetchAll('SELECT id, name FROM report_templates ORDER BY name'),
            'webhookUrl' => url('/webhooks/whatsapp'),
            'driver' => ['notification' => \App\Core\App::config('app.notification_driver'), 'mail' => \App\Core\App::config('app.mail_driver')],
        ]);
    }

    public function save(Request $r, string $section): Response
    {
        $sections = self::sections();
        if (!isset($sections[$section])) {
            throw new HttpException(404);
        }
        return $this->attempt(function () use ($r, $section, $sections) {
            $fields = $sections[$section][2];
            $rules = [];
            $data = [];
            foreach ($fields as $key => $f) {
                [$label, $type] = $f;
                if (in_array($type, ['image', 'bool', 'channels', 'secret'], true)) {
                    continue;
                }
                $rules[$key] = $f[2] ?: 'nullable';
                $data[$key] = $r->input($key);
            }
            $labels = array_map(fn ($f) => $f[0], $fields);
            $v = Validator::validate($data, $rules, $labels);
            foreach ($fields as $key => $f) {
                $type = $f[1];
                if ($type === 'select' && isset($f[3]) && $v[$key] !== null && !array_key_exists($v[$key], $f[3])) {
                    throw new ValidationException($f[0] . ' has an invalid value.');
                }
            }
            $changed = [];
            foreach ($fields as $key => $f) {
                $type = $f[1];
                $new = match ($type) {
                    'bool'     => $r->has($key) ? '1' : '0',
                    'channels' => implode(',', array_intersect($r->arr($key), array_keys(NotificationService::CHANNELS))),
                    'secret'   => $r->has($key . '_clear') ? '' : ($r->str($key) !== '' ? $r->str($key) : null),
                    'image'    => $r->has($key . '_remove') ? '' : ($r->file($key) ? UploadService::storeImage($r->file($key), 'branding', 800) : null),
                    default    => (string) ($v[$key] ?? ''),
                };
                if ($new === null) {
                    continue; // secret / image left unchanged
                }
                if ($type === 'image') {
                    UploadService::delete((string) Settings::get($key, ''));
                }
                if ($type !== 'secret' && (string) Settings::get($key, '') === $new) {
                    continue;
                }
                Settings::set($key, $new, Auth::id(), $section);
                $changed[$key] = $type === 'secret' ? ($new === '' ? '[cleared]' : '[updated]') : $new;
            }
            if ($changed) {
                AuditService::log('settings.update', 'settings', null, 'Settings updated: ' . $section, null, $changed);
            }
            $this->flash('success', 'Settings saved.');
            return $this->redirect('/settings/' . $section);
        }, '/settings/' . $section);
    }

    /** Send a test message using the saved configuration. */
    public function test(Request $r, string $section): Response
    {
        if (!in_array($section, ['whatsapp', 'sms', 'email'], true)) {
            throw new HttpException(404);
        }
        $to = $r->str('recipient');
        if ($to === '' || ($section === 'email' ? !filter_var($to, FILTER_VALIDATE_EMAIL) : !preg_match('/^\+?\d{10,15}$/', $to))) {
            $this->flash('danger', 'Enter a valid test ' . ($section === 'email' ? 'email address' : 'mobile number') . '.');
            return $this->redirect('/settings/' . $section);
        }
        $res = (new NotificationService())->sendTest($section, $to, Auth::id());
        $this->flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Test message accepted by the provider' . (\App\Core\App::config('app.notification_driver') !== 'live' && $section !== 'email' ? ' (simulated: NOTIFICATION_DRIVER=log)' : '') . '.'
            : 'Test failed: ' . ($res['error'] ?? 'unknown error'));
        return $this->redirect('/settings/' . $section);
    }
}
