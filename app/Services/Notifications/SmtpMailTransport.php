<?php
declare(strict_types=1);

namespace App\Services\Notifications;

use App\Services\Settings;
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/** SMTP delivery through PHPMailer using the credentials configured in Settings > Email. */
final class SmtpMailTransport implements MailTransport
{
    public function send(string $to, string $toName, string $subject, string $html, string $text, array $attachments = []): array
    {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = (string) Settings::get('smtp_host');
            $mail->Port = Settings::int('smtp_port', 587);
            $enc = (string) Settings::get('smtp_encryption', 'tls');
            $mail->SMTPSecure = $enc === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($enc === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
            $mail->SMTPAutoTLS = $enc !== 'none';
            $user = (string) Settings::get('smtp_username', '');
            if ($user !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = $user;
                $mail->Password = (string) Settings::get('smtp_password', '');
            }
            $mail->Timeout = 20;
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->SMTPDebug = SMTP::DEBUG_OFF;
            $mail->setFrom((string) Settings::get('mail_from_address'), (string) Settings::get('mail_from_name', ''));
            $mail->addAddress($to, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text;
            foreach ($attachments as $a) {
                $mail->addStringAttachment($a['content'], $a['name'], PHPMailer::ENCODING_BASE64, $a['mime'] ?? 'application/octet-stream');
            }
            $mail->send();
            return ['ok' => true, 'provider_id' => $mail->getLastMessageID(), 'status' => 250, 'response' => 'Accepted by SMTP server', 'error' => null];
        } catch (MailException $e) {
            return ['ok' => false, 'provider_id' => null, 'status' => 0, 'response' => '', 'error' => $mail->ErrorInfo ?: $e->getMessage()];
        }
    }
}
