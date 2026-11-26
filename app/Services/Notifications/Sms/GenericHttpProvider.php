<?php
declare(strict_types=1);

namespace App\Services\Notifications\Sms;

use App\Services\Notifications\HttpClient;
use App\Services\Settings;

/**
 * Generic HTTP gateway for any other (Indian) SMS provider.
 * URL / body may contain {mobile} {mobile10} {message} {sender} {template_id} {entity_id} {api_key}.
 * Success = HTTP 2xx and, if configured, the response contains the success marker text.
 */
final class GenericHttpProvider extends BaseSmsProvider
{
    public function send(HttpClient $http, string $mobile, string $message, array $meta): array
    {
        $map = [
            '{mobile}'      => self::withCountry($mobile),
            '{mobile10}'    => self::tenDigits($mobile),
            '{message}'     => $message,
            '{sender}'      => (string) Settings::get('sms_sender_id'),
            '{template_id}' => (string) ($meta['dlt_template_id'] ?? ''),
            '{entity_id}'   => (string) Settings::get('sms_entity_id'),
            '{api_key}'     => (string) Settings::get('sms_api_key'),
        ];
        $url = (string) Settings::get('sms_generic_url');
        if ($url === '') {
            return ['ok' => false, 'provider_id' => null, 'status' => 0, 'response' => '', 'error' => 'Generic SMS URL is not configured'];
        }
        $url = strtr($url, array_map('rawurlencode', $map));
        $method = strtoupper((string) Settings::get('sms_generic_method', 'POST')) === 'GET' ? 'GET' : 'POST';
        $bodyTpl = (string) Settings::get('sms_generic_body', '');
        $headers = [];
        $body = null;
        if ($method === 'POST' && $bodyTpl !== '') {
            if (str_starts_with(ltrim($bodyTpl), '{')) {
                $body = strtr($bodyTpl, array_map(fn ($v) => substr((string) json_encode($v, JSON_UNESCAPED_UNICODE), 1, -1), $map));
                $headers['Content-Type'] = 'application/json';
            } else {
                $body = strtr($bodyTpl, array_map('rawurlencode', $map));
                $headers['Content-Type'] = 'application/x-www-form-urlencoded';
            }
        }
        $res = $http->request($method, $url, $headers, $body);
        $marker = (string) Settings::get('sms_generic_success', '');
        $ok = $res['status'] >= 200 && $res['status'] < 300 && ($marker === '' || str_contains($res['body'], $marker));
        return $this->result($res, $ok, null);
    }
}
