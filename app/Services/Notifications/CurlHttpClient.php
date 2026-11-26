<?php
declare(strict_types=1);

namespace App\Services\Notifications;

final class CurlHttpClient implements HttpClient
{
    public function request(string $method, string $url, array $headers = [], string|array|null $body = null, array $options = []): array
    {
        if (!preg_match('#^https?://#i', $url)) {
            return ['status' => 0, 'body' => '', 'error' => 'Invalid URL'];
        }
        $ch = curl_init();
        $h = [];
        foreach ($headers as $k => $v) {
            $h[] = $k . ': ' . $v;
        }
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $h,
            CURLOPT_TIMEOUT        => (int) ($options['timeout'] ?? 20),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        ]);
        if (!empty($options['basic_auth'])) {
            curl_setopt($ch, CURLOPT_USERPWD, $options['basic_auth']);
        }
        if ($body !== null && strtoupper($method) !== 'GET') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? http_build_query($body) : $body);
        }
        $response = curl_exec($ch);
        $error = $response === false ? curl_error($ch) : null;
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return ['status' => $status, 'body' => is_string($response) ? $response : '', 'error' => $error];
    }
}
