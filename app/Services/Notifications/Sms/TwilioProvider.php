<?php
declare(strict_types=1);

namespace App\Services\Notifications\Sms;

use App\Services\Notifications\HttpClient;
use App\Services\Settings;

/** Twilio Programmable SMS. API key = Account SID, API secret = Auth Token, Sender ID = From number. */
final class TwilioProvider extends BaseSmsProvider
{
    public function send(HttpClient $http, string $mobile, string $message, array $meta): array
    {
        $sid = preg_replace('/[^A-Za-z0-9]/', '', (string) Settings::get('sms_api_key'));
        $res = $http->request('POST', "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json",
            ['Content-Type' => 'application/x-www-form-urlencoded'],
            ['To' => '+' . self::withCountry($mobile), 'From' => (string) Settings::get('sms_sender_id'), 'Body' => $message],
            ['basic_auth' => $sid . ':' . Settings::get('sms_api_secret')]);
        $j = json_decode($res['body'], true) ?: [];
        $ok = $res['status'] >= 200 && $res['status'] < 300 && !empty($j['sid']);
        return $this->result($res, $ok, $j['sid'] ?? null, $j['message'] ?? null);
    }
}
