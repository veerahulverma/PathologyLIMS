<?php
declare(strict_types=1);

namespace App\Services\Notifications;

use App\Core\Logger;

/** MAIL_DRIVER=log : writes emails to storage/logs/mail-*.log instead of sending them (development). */
final class LogMailTransport implements MailTransport
{
    public function send(string $to, string $toName, string $subject, string $html, string $text, array $attachments = []): array
    {
        Logger::info('Email to ' . $to . ' | ' . $subject, ['text' => $text, 'attachments' => array_column($attachments, 'name')], 'mail');
        return ['ok' => true, 'provider_id' => 'log-' . bin2hex(random_bytes(6)), 'status' => 250, 'response' => 'Logged (MAIL_DRIVER=log)', 'error' => null];
    }
}
