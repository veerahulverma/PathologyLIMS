<?php
declare(strict_types=1);

namespace App\Services\Notifications;

use App\Core\Logger;

/**
 * NOTIFICATION_DRIVER=log : never contacts external services. Writes a redacted summary of
 * the request to storage/logs/notifications-*.log and simulates a successful provider reply.
 */
final class LogHttpClient implements HttpClient
{
    public function request(string $method, string $url, array $headers = [], string|array|null $body = null, array $options = []): array
    {
        $safeHeaders = [];
        foreach ($headers as $k => $v) {
            $safeHeaders[$k] = preg_match('/auth|key|token/i', $k) ? '[redacted]' : $v;
        }
        $safeUrl = preg_replace('/(apikey|api_key|authorization|token|key)=([^&]+)/i', '$1=[redacted]', $url);
        Logger::info('Simulated ' . $method . ' ' . $safeUrl, ['headers' => $safeHeaders, 'body' => is_array($body) ? array_diff_key($body, array_flip(['apikey', 'authkey'])) : $body], 'notifications');
        $id = 'log-' . bin2hex(random_bytes(6));
        return ['status' => 200, 'body' => json_encode([
            'messaging_product' => 'whatsapp', 'messages' => [['id' => 'wamid.' . $id]],   // WhatsApp
            'type' => 'success', 'message' => $id,                                         // MSG91
            'return' => true, 'request_id' => $id,                                         // Fast2SMS
            'status' => 'success', 'sid' => 'SM' . $id,                                    // Textlocal / Twilio
        ]), 'error' => null];
    }
}
