<?php
declare(strict_types=1);

namespace App\Services\Notifications\Sms;

use App\Services\Notifications\HttpClient;
use App\Services\Settings;

/** Fast2SMS (DLT manual route: full message + DLT template id + entity id). */
final class Fast2SmsProvider extends BaseSmsProvider
{
    public function send(HttpClient $http, string $mobile, string $message, array $meta): array
    {
        $res = $http->request('POST', 'https://www.fast2sms.com/dev/bulkV2', [
            'authorization' => (string) Settings::get('sms_api_key'), 'Content-Type' => 'application/json',
        ], (string) json_encode([
            'route'       => Settings::get('sms_route') ?: 'dlt_manual',
            'sender_id'   => Settings::get('sms_sender_id'),
            'message'     => $message,
            'template_id' => $meta['dlt_template_id'] ?? '',
            'entity_id'   => Settings::get('sms_entity_id'),
            'numbers'     => self::tenDigits($mobile),
        ], JSON_UNESCAPED_UNICODE));
        $j = json_decode($res['body'], true) ?: [];
        $ok = $res['status'] >= 200 && $res['status'] < 300 && ($j['return'] ?? false) === true;
        $msg = $j['message'] ?? null;
        return $this->result($res, $ok, isset($j['request_id']) ? (string) $j['request_id'] : null, is_array($msg) ? implode(' ', $msg) : $msg);
    }
}
