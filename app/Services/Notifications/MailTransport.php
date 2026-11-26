<?php
declare(strict_types=1);

namespace App\Services\Notifications;

interface MailTransport
{
    /**
     * @param array $attachments [['name' => 'file.pdf', 'content' => bytes, 'mime' => 'application/pdf']]
     * @return array{ok:bool, provider_id:?string, status:int, response:string, error:?string}
     */
    public function send(string $to, string $toName, string $subject, string $html, string $text, array $attachments = []): array;
}
