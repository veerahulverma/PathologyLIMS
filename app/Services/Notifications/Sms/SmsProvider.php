<?php
declare(strict_types=1);

namespace App\Services\Notifications\Sms;

use App\Services\Notifications\HttpClient;

/** Adapter contract for SMS gateways. */
interface SmsProvider
{
    /**
     * @param string $mobile   10-digit Indian number or E.164 digits
     * @param string $message  fully rendered message (must match the DLT-registered template)
     * @param array  $meta     ['dlt_template_id' => .., 'vars' => [...ordered placeholder values]]
     * @return array{ok:bool, provider_id:?string, status:int, response:string, error:?string}
     */
    public function send(HttpClient $http, string $mobile, string $message, array $meta): array;
}
