<?php
declare(strict_types=1);

namespace App\Services\Notifications;

use App\Services\Notifications\Sms\Fast2SmsProvider;
use App\Services\Notifications\Sms\GenericHttpProvider;
use App\Services\Notifications\Sms\Msg91Provider;
use App\Services\Notifications\Sms\SmsProvider;
use App\Services\Notifications\Sms\TextlocalProvider;
use App\Services\Notifications\Sms\TwilioProvider;
use App\Services\Settings;

final class SmsChannel
{
    public const PROVIDERS = [
        'msg91'     => ['MSG91 (Flow API, DLT)', Msg91Provider::class],
        'fast2sms'  => ['Fast2SMS (DLT manual)', Fast2SmsProvider::class],
        'textlocal' => ['Textlocal India', TextlocalProvider::class],
        'twilio'    => ['Twilio', TwilioProvider::class],
        'generic'   => ['Generic HTTP gateway', GenericHttpProvider::class],
    ];

    public function __construct(private HttpClient $http)
    {
    }

    public static function isConfigured(): bool
    {
        $p = (string) Settings::get('sms_provider', '');
        return Settings::bool('sms_enabled') && isset(self::PROVIDERS[$p])
            && ($p === 'generic' ? (bool) Settings::get('sms_generic_url') : Settings::hasValue('sms_api_key'));
    }

    public static function provider(?string $name = null): SmsProvider
    {
        $name ??= (string) Settings::get('sms_provider', 'msg91');
        $class = self::PROVIDERS[$name][1] ?? GenericHttpProvider::class;
        return new $class();
    }

    public function send(string $mobile, string $message, array $meta): array
    {
        $digits = preg_replace('/\D/', '', $mobile);
        if (strlen($digits) < 10) {
            return ['ok' => false, 'provider_id' => null, 'status' => 0, 'response' => '', 'error' => 'Invalid mobile number'];
        }
        return self::provider()->send($this->http, $mobile, $message, $meta);
    }
}
