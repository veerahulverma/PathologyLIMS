<?php
declare(strict_types=1);

namespace App\Core;

/** HTTP kernel: session, security headers, routing and error handling. */
final class Kernel
{
    public function __construct(private readonly Router $router)
    {
    }

    public function handle(Request $request): Response
    {
        try {
            self::applyTimezone();
            Session::start($request);
            $response = $this->router->dispatch($request);
        } catch (HttpException $e) {
            $response = $this->renderError($request, $e->status, $e->getMessage());
        } catch (ValidationException $e) {
            $response = $request->isAjax()
                ? Response::json(['ok' => false, 'message' => $e->getMessage(), 'errors' => $e->errors], 422)
                : $this->renderError($request, 422, $e->getMessage());
        } catch (\Throwable $e) {
            Logger::error('Unhandled exception: ' . $e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine(), 'trace' => $e->getTraceAsString()]);
            $message = App::config('app.debug') ? $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() : 'An unexpected error occurred. The incident has been logged.';
            $response = $this->renderError($request, 500, $message);
        }
        return $this->withSecurityHeaders($response, $request);
    }

    /** Laboratory timezone from Settings (falls back to APP_TIMEZONE); keeps MySQL session in sync. */
    public static function applyTimezone(): void
    {
        $tz = (string) \App\Services\Settings::get('timezone', '');
        if ($tz !== '' && $tz !== date_default_timezone_get() && in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            date_default_timezone_set($tz);
            Database::instance()->query('SET time_zone = ?', [date('P')]);
        }
    }

    private function renderError(Request $request, int $status, string $message): Response
    {
        if ($request->isAjax()) {
            return Response::json(['ok' => false, 'message' => $message], $status);
        }
        try {
            $html = View::render('errors/error', ['status' => $status, 'message' => $message], 'layouts/blank');
        } catch (\Throwable) {
            $html = '<h1>' . $status . '</h1><p>' . htmlspecialchars($message) . '</p>';
        }
        return Response::html($html, $status);
    }

    private function withSecurityHeaders(Response $response, Request $request): Response
    {
        $h = $response->headers();
        $response->withHeader('X-Content-Type-Options', 'nosniff');
        $response->withHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->withHeader('Referrer-Policy', $h['Referrer-Policy'] ?? 'strict-origin-when-cross-origin');
        $response->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->withHeader('Content-Security-Policy',
            "default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
            "font-src 'self' data: https://cdn.jsdelivr.net; img-src 'self' data: blob:; connect-src 'self'; frame-src 'self' blob:; object-src 'self' blob:; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
        if ($request->isSecure()) {
            $response->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if (str_starts_with($h['Content-Type'] ?? '', 'text/html')) {
            $response->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }
        return $response;
    }
}
