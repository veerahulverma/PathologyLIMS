<?php
declare(strict_types=1);

namespace App\Services\Notifications;

/** Minimal HTTP client abstraction so that external APIs can be mocked in tests. */
interface HttpClient
{
    /**
     * @param array $headers  ['Name' => 'value']
     * @param string|array|null $body  array => form-encoded, string => raw
     * @return array{status:int, body:string, error:?string}
     */
    public function request(string $method, string $url, array $headers = [], string|array|null $body = null, array $options = []): array;
}
