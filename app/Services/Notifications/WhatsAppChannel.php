<?php
declare(strict_types=1);

namespace App\Services\Notifications;

use App\Services\Settings;

/**
 * WhatsApp Cloud API (Meta Graph API).
 * Business-initiated messages must use an APPROVED message template (wa_use_template = 1).
 * Plain text messages are only allowed inside the 24h customer service window.
 */
final class WhatsAppChannel
{
    public function __construct(private HttpClient $http)
    {
    }

    public static function isConfigured(): bool
    {
        return Settings::bool('wa_enabled') && Settings::get('wa_phone_number_id') && Settings::hasValue('wa_access_token');
    }

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) === 10) {
            $digits = Settings::get('wa_default_country_code', '91') . $digits;
        }
        if (strlen($digits) === 11 && $digits[0] === '0') {
            $digits = Settings::get('wa_default_country_code', '91') . substr($digits, 1);
        }
        return $digits;
    }

    /**
     * @param array $template notification_templates row
     * @param array $vars     placeholder values
     * @return array{ok:bool, provider_id:?string, status:int, response:string, error:?string}
     */
    public function send(string $to, array $template, array $vars, string $renderedText): array
    {
        $version = preg_replace('/[^v0-9.]/', '', (string) Settings::get('wa_api_version', 'v21.0'));
        $phoneId = preg_replace('/\D/', '', (string) Settings::get('wa_phone_number_id'));
        $url = "https://graph.facebook.com/{$version}/{$phoneId}/messages";

        if (Settings::bool('wa_use_template', true) && !empty($template['wa_template_name'])) {
            $params = [];
            foreach (json_decode((string) ($template['wa_params'] ?? '[]'), true) ?: [] as $name) {
                $params[] = ['type' => 'text', 'text' => (string) ($vars[$name] ?? '')];
            }
            $payload = [
                'messaging_product' => 'whatsapp',
                'recipient_type'    => 'individual',
                'to'                => self::normalizePhone($to),
                'type'              => 'template',
                'template'          => [
                    'name'       => $template['wa_template_name'],
                    'language'   => ['code' => $template['wa_language'] ?: 'en'],
                    'components' => $params ? [['type' => 'body', 'parameters' => $params]] : [],
                ],
            ];
        } else {
            $payload = [
                'messaging_product' => 'whatsapp',
                'recipient_type'    => 'individual',
                'to'                => self::normalizePhone($to),
                'type'              => 'text',
                'text'              => ['preview_url' => false, 'body' => $renderedText],
            ];
        }
        $res = $this->http->request('POST', $url, [
            'Authorization' => 'Bearer ' . Settings::get('wa_access_token'),
            'Content-Type'  => 'application/json',
        ], (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $json = json_decode($res['body'], true) ?: [];
        $id = $json['messages'][0]['id'] ?? null;
        $ok = $res['status'] >= 200 && $res['status'] < 300 && $id;
        return [
            'ok'          => (bool) $ok,
            'provider_id' => $id,
            'status'      => $res['status'],
            'response'    => mb_substr($res['body'], 0, 2000),
            'error'       => $ok ? null : ($json['error']['message'] ?? $res['error'] ?? ('HTTP ' . $res['status'])),
        ];
    }
}
