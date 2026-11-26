<?php
declare(strict_types=1);

namespace App\Services\Notifications\Sms;

use App\Services\Settings;

/** Shared helpers for SMS provider adapters. */
abstract class BaseSmsProvider implements SmsProvider
{
    protected function result(array $res, bool $ok, ?string $id, ?string $error = null): array
    {
        return [
            'ok'          => $ok,
            'provider_id' => $id,
            'status'      => (int) $res['status'],
            'response'    => mb_substr((string) $res['body'], 0, 2000),
            'error'       => $ok ? null : ($error ?: ($res['error'] ?: 'HTTP ' . $res['status'] . ': ' . mb_substr((string) $res['body'], 0, 300))),
        ];
    }

    protected static function tenDigits(string $mobile): string
    {
        $d = preg_replace('/\D/', '', $mobile);
        return strlen($d) > 10 ? substr($d, -10) : $d;
    }

    protected static function withCountry(string $mobile): string
    {
        $d = preg_replace('/\D/', '', $mobile);
        return strlen($d) === 10 ? Settings::get('wa_default_country_code', '91') . $d : $d;
    }
}
