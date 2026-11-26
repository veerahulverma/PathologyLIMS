<?php
declare(strict_types=1);

namespace App\Services\Notifications\Sms;

use App\Services\Notifications\HttpClient;
use App\Services\Settings;

/** MSG91 Flow API (DLT). Template variables are sent as var1..varN in placeholder order. */
final class Msg91Provider extends BaseSmsProvider
{
    public function send(HttpClient $http, string $mobile, string $message, array $meta): array
    {
        $recipient = ['mobiles' => self::withCountry($mobile)];
        foreach (array_values($meta['vars'] ?? []) as $i => $v) {
            $recipient['var' . ($i + 1)] = (string) $v;
        }
        $res = $http->request('POST', 'https://control.msg91.com/api/v5/flow', [
            'authkey' => (string) Settings::get('sms_api_key'), 'Content-Type' => 'application/json', 'accept' => 'application/json',
        ], (string) json_encode(['template_id' => $meta['dlt_template_id'] ?? '', 'short_url' => '0', 'recipients' => [$recipient]], JSON_UNESCAPED_UNICODE));
        $j = json_decode($res['body'], true) ?: [];
        $ok = $res['status'] >= 200 && $res['status'] < 300 && ($j['type'] ?? '') === 'success';
        return $this->result($res, $ok, isset($j['message']) ? (string) $j['message'] : null, isset($j['message']) ? (string) $j['message'] : null);
    }
}
