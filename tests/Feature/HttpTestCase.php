<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Black-box HTTP tests: boots PHP's built-in web server on the test database and drives it with curl.
 */
abstract class HttpTestCase extends TestCase
{
    private static $proc = null;
    private static array $pipes = [];
    protected static string $base = '';
    private array $cookies = [];

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        if (self::$proc) {
            return;
        }
        $port = (int) (getenv('TEST_HTTP_PORT') ?: 8099);
        self::$base = 'http://127.0.0.1:' . $port;
        $root = dirname(__DIR__, 2);
        $env = array_merge(getenv(), [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'true', 'APP_URL' => self::$base, 'DB_DATABASE' => (string) getenv('DB_DATABASE'),
            'APP_KEY' => (string) getenv('APP_KEY'), 'NOTIFICATION_DRIVER' => 'log', 'MAIL_DRIVER' => 'log', 'SESSION_SECURE' => 'false',
        ]);
        $log = $root . '/storage/logs/test-http-server.log';
        self::$proc = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $root . '/public', $root . '/public/router.php'],
            [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], self::$pipes, $root, $env);
        $deadline = microtime(true) + 10;
        while (microtime(true) < $deadline) {
            $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
            if ($fp) {
                fclose($fp);
                return;
            }
            usleep(150000);
        }
        throw new \RuntimeException('Test HTTP server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$proc) {
            $status = proc_get_status(self::$proc);
            if (PHP_OS_FAMILY === 'Windows' && !empty($status['pid'])) {
                exec('taskkill /F /T /PID ' . (int) $status['pid'] . ' 2>NUL');
            }
            proc_terminate(self::$proc);
            proc_close(self::$proc);
            self::$proc = null;
        }
        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->cookies = [];
    }

    /** @return array{status:int, headers:array, body:string} */
    protected function request(string $method, string $path, array $data = [], array $headers = []): array
    {
        $ch = curl_init(self::$base . $path);
        $h = [];
        foreach ($headers as $k => $v) {
            $h[] = $k . ': ' . $v;
        }
        if ($this->cookies) {
            $h[] = 'Cookie: ' . implode('; ', array_map(fn ($k, $v) => $k . '=' . $v, array_keys($this->cookies), $this->cookies));
        }
        $h[] = 'User-Agent: LIMS-PHPUnit';
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_HTTPHEADER => $h,
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 60]);
        if ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, isset($headers['Content-Type']) && str_contains($headers['Content-Type'], 'json') ? json_encode($data) : http_build_query($data));
        }
        $raw = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hsize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        $headerText = substr($raw, 0, $hsize);
        $body = substr($raw, $hsize);
        $parsed = [];
        foreach (explode("\r\n", $headerText) as $line) {
            if (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $k = strtolower(trim($k));
                $v = trim($v);
                if ($k === 'set-cookie') {
                    [$pair] = explode(';', $v, 2);
                    [$ck, $cv] = array_pad(explode('=', $pair, 2), 2, '');
                    if ($cv === '' || $cv === 'deleted') {
                        unset($this->cookies[$ck]);
                    } else {
                        $this->cookies[$ck] = $cv;
                    }
                }
                $parsed[$k] = $v;
            }
        }
        return ['status' => $status, 'headers' => $parsed, 'body' => $body];
    }

    protected function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    /** POST with the CSRF token scraped from $tokenPage (or the given token). */
    protected function post(string $path, array $data, ?string $tokenPage = null): array
    {
        if ($tokenPage !== null) {
            $data['_token'] = $this->csrfFrom($this->get($tokenPage)['body']);
        }
        return $this->request('POST', $path, $data);
    }

    protected function csrfFrom(string $html): string
    {
        if (preg_match('/name="_token" value="([a-f0-9]{64})"/', $html, $m) || preg_match('/name="csrf-token" content="([a-f0-9]{64})"/', $html, $m)) {
            return $m[1];
        }
        throw new \RuntimeException('No CSRF token found in page');
    }

    protected function staffLogin(string $email, string $password): array
    {
        return $this->post('/login', ['email' => $email, 'password' => $password], '/login');
    }

    protected function location(array $res): string
    {
        return (string) preg_replace('#^https?://[^/]+#', '', $res['headers']['location'] ?? '');
    }
}
