<?php
declare(strict_types=1);

namespace App\Services\Notifications;

/** Test double capturing sent emails in memory. */
final class ArrayMailTransport implements MailTransport
{
    public array $sent = [];
    public bool $fail = false;

    public function send(string $to, string $toName, string $subject, string $html, string $text, array $attachments = []): array
    {
        if ($this->fail) {
            return ['ok' => false, 'provider_id' => null, 'status' => 0, 'response' => '', 'error' => 'SMTP connect() failed (simulated)'];
        }
        $this->sent[] = compact('to', 'toName', 'subject', 'html', 'text', 'attachments');
        return ['ok' => true, 'provider_id' => 'array-' . count($this->sent), 'status' => 250, 'response' => 'captured', 'error' => null];
    }
}
