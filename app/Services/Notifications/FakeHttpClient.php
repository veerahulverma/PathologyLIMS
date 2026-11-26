<?php
declare(strict_types=1);

namespace App\Services\Notifications;

/** Test double: records every request and returns queued (or default) responses. */
final class FakeHttpClient implements HttpClient
{
    public array $requests = [];
    private array $queue = [];

    public function __construct(private array $default = ['status' => 200, 'body' => '{"messages":[{"id":"wamid.TEST"}],"type":"success","message":"REQ1","return":true,"request_id":"REQ1","status":"success","sid":"SM1"}', 'error' => null])
    {
    }

    public function queue(int $status, string $body, ?string $error = null): void
    {
        $this->queue[] = ['status' => $status, 'body' => $body, 'error' => $error];
    }

    public function request(string $method, string $url, array $headers = [], string|array|null $body = null, array $options = []): array
    {
        $this->requests[] = compact('method', 'url', 'headers', 'body', 'options');
        return array_shift($this->queue) ?? $this->default;
    }

    public function last(): ?array
    {
        return $this->requests ? end($this->requests) : null;
    }
}
