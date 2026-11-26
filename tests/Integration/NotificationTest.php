<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Services\Notifications\NotificationService;
use App\Services\PasswordService;
use App\Services\PatientService;
use App\Services\ReportService;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/** All external APIs are mocked (FakeHttpClient / ArrayMailTransport). Only synthetic test data is used. */
final class NotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['wa_enabled' => '1', 'wa_phone_number_id' => '1234567890', 'wa_access_token' => 'TEST-TOKEN', 'wa_use_template' => '1',
                  'sms_enabled' => '1', 'sms_provider' => 'msg91', 'sms_api_key' => 'TESTKEY', 'mail_enabled' => '1', 'auto_notify_on_finalize' => '1'] as $k => $v) {
            $this->setSetting($k, $v);
        }
    }

    protected function tearDown(): void
    {
        foreach (['wa_enabled' => '0', 'sms_enabled' => '0', 'mail_enabled' => '0', 'wa_access_token' => '', 'sms_api_key' => '', 'sms_provider' => 'msg91'] as $k => $v) {
            $this->setSetting($k, $v);
        }
        parent::tearDown();
    }

    private function patientWithContacts(): int
    {
        return $this->makePatient(['mobile' => '9876500011', 'email' => 'patient' . self::uniq() . '@example.test']);
    }

    #[TestDox('20. WhatsApp Cloud API: finalization sends an approved-template message with a secure link (mocked)')]
    public function testWhatsApp(): void
    {
        $rid = $this->finalizedCbcReport($this->patientWithContacts());
        $out = (new NotificationService())->sendReportReady($rid, ['whatsapp'], $this->adminId());
        self::assertSame('sent', $out['whatsapp']['status']);
        $req = $this->http->last();
        self::assertSame('https://graph.facebook.com/v21.0/1234567890/messages', $req['url']);
        self::assertSame('Bearer TEST-TOKEN', $req['headers']['Authorization']);
        $payload = json_decode($req['body'], true);
        self::assertSame('template', $payload['type']);
        self::assertSame('report_ready', $payload['template']['name']);
        self::assertSame('919876500011', $payload['to']);
        $params = array_column($payload['template']['components'][0]['parameters'], 'text');
        self::assertCount(4, $params);
        self::assertMatchesRegularExpression('#/r/[A-Za-z0-9_-]{43}$#', $params[2], 'secure one-time link');
        $n = $this->db->fetch('SELECT * FROM notifications WHERE report_id = ? AND channel = ?', [$rid, 'whatsapp']);
        self::assertSame('sent', $n['status']);
        self::assertSame('wamid.TEST', $n['provider_message_id']);
        self::assertStringNotContainsString($params[2], (string) $n['body'], 'link never stored in clear');
        self::assertNotNull($this->db->value('SELECT delivered_at FROM reports WHERE id = ?', [$rid]));
    }

    #[TestDox('WhatsApp failure is logged with provider error, the unused link revoked, and manual retry succeeds')]
    public function testWhatsAppFailureAndRetry(): void
    {
        $rid = $this->finalizedCbcReport($this->patientWithContacts());
        $this->http->queue(401, '{"error":{"message":"Invalid OAuth access token","code":190}}');
        $out = (new NotificationService())->sendReportReady($rid, ['whatsapp'], $this->adminId());
        self::assertSame('failed', $out['whatsapp']['status']);
        $n = $this->db->fetch('SELECT * FROM notifications WHERE id = ?', [$out['whatsapp']['id']]);
        self::assertSame('Invalid OAuth access token', $n['last_error']);
        self::assertSame(1, (int) $this->db->value("SELECT COUNT(*) FROM download_tokens WHERE report_id = ? AND revoked_at IS NOT NULL", [$rid]));
        self::assertSame('failed', $this->db->value('SELECT status FROM notification_logs WHERE notification_id = ?', [$n['id']]));
        self::assertTrue((new NotificationService())->retry((int) $n['id'], $this->adminId()));
        self::assertSame(2, (int) $this->db->value('SELECT attempts FROM notifications WHERE id = ?', [$n['id']]));
        self::assertSame('sent', $this->db->value('SELECT status FROM notifications WHERE id = ?', [$n['id']]));
    }

    #[TestDox('WhatsApp webhook delivery receipts update status to delivered/read')]
    public function testWebhookStatuses(): void
    {
        $rid = $this->finalizedCbcReport($this->patientWithContacts());
        $wamid = 'wamid.HOOK' . self::uniq();
        $this->http->queue(200, '{"messaging_product":"whatsapp","messages":[{"id":"' . $wamid . '"}]}');
        $out = (new NotificationService())->sendReportReady($rid, ['whatsapp'], $this->adminId());
        $updated = (new NotificationService())->handleWhatsAppStatuses(['entry' => [['changes' => [['value' => ['statuses' => [
            ['id' => $wamid, 'status' => 'delivered'], ['id' => $wamid, 'status' => 'read']]]]]]]]);
        self::assertSame(2, $updated);
        self::assertNotNull($this->db->value('SELECT delivered_at FROM notifications WHERE id = ?', [$out['whatsapp']['id']]));
        self::assertSame('read', $this->db->value('SELECT status FROM notifications WHERE id = ?', [$out['whatsapp']['id']]));
    }

    #[TestDox('21. SMTP email: report-ready email sent via PHPMailer transport (mocked) with HTML-escaped values')]
    public function testEmail(): void
    {
        $pid = $this->makePatient(['name' => 'Asha <b>Rao</b>', 'mobile' => '9876500012', 'email' => 'asha@example.test']);
        $rid = $this->finalizedCbcReport($pid);
        $out = (new NotificationService())->sendReportReady($rid, ['email'], $this->adminId());
        self::assertSame('sent', $out['email']['status']);
        $m = $this->mail->sent[0];
        self::assertSame('asha@example.test', $m['to']);
        self::assertStringContainsString('is ready', $m['subject']);
        self::assertStringContainsString('Asha &lt;b&gt;Rao&lt;/b&gt;', $m['html']);
        self::assertMatchesRegularExpression('#/r/[A-Za-z0-9_-]{43}#', $m['html']);

        $this->mail->fail = true;
        $out2 = (new NotificationService())->sendReportReady($rid, ['email'], $this->adminId());
        self::assertSame('failed', $out2['email']['status']);
        self::assertStringContainsString('SMTP connect() failed', (string) $out2['email']['message']);
    }

    #[TestDox('22. SMS gateway adapters build correct requests: MSG91, Fast2SMS, Textlocal, Twilio, Generic HTTP')]
    public function testSmsProviders(): void
    {
        $this->setSetting('sms_sender_id', 'LABRPT');
        $this->setSetting('sms_entity_id', '1101000000000');
        $this->db->query("UPDATE notification_templates SET dlt_template_id = '1107000000000000001' WHERE channel='sms' AND event='report_ready'");
        $rid = $this->finalizedCbcReport($this->patientWithContacts());
        $svc = new NotificationService();

        $svc->sendReportReady($rid, ['sms'], $this->adminId());
        $r = $this->http->last();
        self::assertSame('https://control.msg91.com/api/v5/flow', $r['url']);
        self::assertSame('TESTKEY', $r['headers']['authkey']);
        $b = json_decode($r['body'], true);
        self::assertSame('1107000000000000001', $b['template_id']);
        self::assertSame('919876500011', $b['recipients'][0]['mobiles']);
        self::assertArrayHasKey('var3', $b['recipients'][0]);

        $this->setSetting('sms_provider', 'fast2sms');
        $svc->sendReportReady($rid, ['sms'], $this->adminId());
        $r = $this->http->last();
        self::assertSame('https://www.fast2sms.com/dev/bulkV2', $r['url']);
        $b = json_decode($r['body'], true);
        self::assertSame('dlt_manual', $b['route']);
        self::assertSame('9876500011', $b['numbers']);
        self::assertSame('1101000000000', $b['entity_id']);

        $this->setSetting('sms_provider', 'textlocal');
        $svc->sendReportReady($rid, ['sms'], $this->adminId());
        $r = $this->http->last();
        self::assertSame('https://api.textlocal.in/send/', $r['url']);
        self::assertSame('LABRPT', $r['body']['sender']);

        $this->setSetting('sms_provider', 'twilio');
        $this->setSetting('sms_api_secret', 'AUTHTOKEN');
        $svc->sendReportReady($rid, ['sms'], $this->adminId());
        $r = $this->http->last();
        self::assertStringContainsString('api.twilio.com/2010-04-01/Accounts/TESTKEY/Messages.json', $r['url']);
        self::assertSame('TESTKEY:AUTHTOKEN', $r['options']['basic_auth']);
        self::assertSame('+919876500011', $r['body']['To']);

        $this->setSetting('sms_provider', 'generic');
        $this->setSetting('sms_generic_url', 'https://sms.example.test/send?to={mobile10}&key={api_key}');
        $this->setSetting('sms_generic_method', 'POST');
        $this->setSetting('sms_generic_body', '{"text":"{message}","dlt":"{template_id}"}');
        $this->setSetting('sms_generic_success', 'success');
        $svc->sendReportReady($rid, ['sms'], $this->adminId());
        $r = $this->http->last();
        self::assertSame('https://sms.example.test/send?to=9876500011&key=TESTKEY', $r['url']);
        self::assertStringContainsString('report', json_decode($r['body'], true)['text']);
        self::assertSame(5, (int) $this->db->value("SELECT COUNT(*) FROM notifications WHERE report_id = ? AND channel='sms' AND status='sent'", [$rid]));
    }

    #[TestDox('OTP SMS is sent but the code is never stored in clear text; OTP resets the portal password')]
    public function testOtp(): void
    {
        $pid = $this->makePatient(['mobile' => '9876500077']);
        (new PatientService())->enablePortal($pid, 'Portal123', $this->adminId());
        $uid = (new PasswordService())->sendPatientOtp('9876500077');
        self::assertNotNull($uid);
        $b = json_decode($this->http->last()['body'], true);
        $otp = $b['recipients'][0]['var1'];
        self::assertMatchesRegularExpression('/^\d{6}$/', $otp);
        $n = $this->db->fetch("SELECT * FROM notifications WHERE event='otp' ORDER BY id DESC LIMIT 1");
        self::assertStringNotContainsString($otp, (string) $n['body'] . $n['payload']);
        self::assertNotSame($otp, $this->db->value('SELECT code_hash FROM otp_codes WHERE user_id = ?', [$uid]));
        (new PasswordService())->verifyOtpAndReset($uid, $otp, 'NewPortal123', 'NewPortal123');
        self::assertTrue(password_verify('NewPortal123', (string) $this->db->value('SELECT password_hash FROM users WHERE id = ?', [$uid])));
        $this->expectException(\App\Core\ValidationException::class);
        (new NotificationService())->retry((int) $n['id']);
    }

    #[TestDox('Auto-notification on finalize respects patient opt-outs and unconfigured channels')]
    public function testAutoNotifyOptOut(): void
    {
        $pid = $this->makePatient(['mobile' => '9876500055', 'notify_whatsapp' => '0', 'notify_sms' => '1', 'notify_email' => '1']);
        $rid = $this->makeReport(['FBS'], $pid);
        $ids = $this->resultIds($rid);
        $svc = new ReportService();
        $svc->saveResults($rid, ['results' => [$ids['GLUF'] => '95']], $this->adminId());
        $svc->submit($rid, $this->adminId());
        $svc->approve($rid, $this->adminId()); // notify = true
        $channels = $this->db->column('SELECT channel FROM notifications WHERE report_id = ?', [$rid]);
        self::assertSame(['sms'], $channels, 'WhatsApp opted out, no email on file');
    }
}
