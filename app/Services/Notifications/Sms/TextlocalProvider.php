<?php
declare(strict_types=1);

namespace App\Services\Notifications\Sms;

use App\Services\Notifications\HttpClient;
use App\Services\Settings;

/** Textlocal India. */
final class TextlocalProvider extends BaseSmsProvider
{
    public function send(HttpClient $http, string $mobile, string $message, array $meta): array
    {
        $res = $http->request('POST', 'https://api.textlocal.in/send/', ['Content-Type' => 'application/x-www-form-urlencoded'], [
            'apikey'  => (string) Settings::get('sms_api_key'),
            'numbers' => self::withCountry($mobile),
            'sender'  => (string) Settings::get('sms_sender_id'),
            'message' => $message,
        ]);
        $j = json_decode($res['body'], true) ?: [];
        $ok = $res['status'] >= 200 && $res['status'] < 300 && ($j['status'] ?? '') === 'success';
        $id = $j['messages'][0]['id'] ?? $j['batch_id'] ?? null;
        return $this->result($res, $ok, $id !== null ? (string) $id : null, $j['errors'][0]['message'] ?? null);
    }
}
