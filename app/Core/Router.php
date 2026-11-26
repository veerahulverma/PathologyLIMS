<?php
declare(strict_types=1);

namespace App\Core;

use App\Middleware\Authenticate;
use App\Middleware\PatientAuthenticate;
use App\Middleware\RedirectIfAuthenticated;
use App\Middleware\RequirePermission;
use App\Middleware\ThrottleRequests;
use App\Middleware\VerifyCsrfToken;

final class Router
{
    private array $routes = [];
    private array $groupMiddleware = [];
    private string $groupPrefix = '';

    private const ALIASES = [
        'auth'         => Authenticate::class,
        'guest'        => RedirectIfAuthenticated::class,
        'perm'         => RequirePermission::class,
        'portal'       => PatientAuthenticate::class,
        'throttle'     => ThrottleRequests::class,
    ];

    public function get(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function group(array $options, callable $callback): void
    {
        $prevMw = $this->groupMiddleware;
        $prevPrefix = $this->groupPrefix;
        $this->groupMiddleware = array_merge($this->groupMiddleware, $options['middleware'] ?? []);
        $this->groupPrefix .= $options['prefix'] ?? '';
        $callback($this);
        $this->groupMiddleware = $prevMw;
        $this->groupPrefix = $prevPrefix;
    }

    public function add(string $method, string $path, array|callable $handler, array $middleware = []): void
    {
        $full = '/' . trim($this->groupPrefix . $path, '/');
        $regex = preg_replace_callback('/\{([a-zA-Z_]+)\}/', function ($m) {
            $name = $m[1];
            $pattern = match (true) {
                $name === 'id' || str_ends_with($name, 'Id') => '\d+',
                $name === 'token' || $name === 'uid'         => '[A-Za-z0-9_\-]{16,128}',
                default                                      => '[^/]+',
            };
            return '(?P<' . $name . '>' . $pattern . ')';
        }, $full);
        $this->routes[] = [
            'method'     => $method,
            'path'       => $full,
            'regex'      => '#^' . $regex . '$#',
            'handler'    => $handler,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];
    }

    public function dispatch(Request $request): Response
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $m)) {
                continue;
            }
            if ($route['method'] !== $request->method && !($route['method'] === 'GET' && $request->method === 'HEAD')) {
                $allowed[] = $route['method'];
                continue;
            }
            $request->params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            return $this->runPipeline($request, $route);
        }
        if ($allowed) {
            throw new HttpException(405);
        }
        throw new HttpException(404);
    }

    private function runPipeline(Request $request, array $route): Response
    {
        $middleware = $route['middleware'];
        // CSRF protection for every state-changing request unless explicitly opted out (webhooks)
        if (!in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true) && !in_array('nocsrf', $middleware, true)) {
            array_unshift($middleware, 'csrf');
        }
        $core = function (Request $req) use ($route): Response {
            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $method] = $handler;
                $controller = new $class($req);
                $result = $controller->{$method}($req, ...array_values($req->params));
            } else {
                $result = $handler($req);
            }
            return $result instanceof Response ? $result : Response::html((string) $result);
        };

        $pipeline = array_reduce(array_reverse($middleware), function (callable $next, string $definition) {
            return function (Request $req) use ($next, $definition): Response {
                if ($definition === 'nocsrf') {
                    return $next($req);
                }
                if ($definition === 'csrf') {
                    return (new VerifyCsrfToken())->handle($req, $next);
                }
                [$alias, $args] = array_pad(explode(':', $definition, 2), 2, '');
                $class = self::ALIASES[$alias] ?? throw new \RuntimeException("Unknown middleware {$alias}");
                return (new $class())->handle($req, $next, ...($args !== '' ? [$args] : []));
            };
        }, $core);

        return $pipeline($request);
    }

    public function routes(): array
    {
        return $this->routes;
    }
}
