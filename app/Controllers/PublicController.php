<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\DownloadTokenService;
use App\Services\Notifications\NotificationService;
use App\Services\PdfService;
use App\Services\ReportService;
use App\Services\Settings;

/** Unauthenticated endpoints: home, QR verification, one-time download links, logo, WhatsApp webhook. */
final class PublicController extends Controller
{
    public function home(Request $r): Response
    {
        if (Auth::check()) {
            return $this->redirect('/dashboard');
        }
        if (Auth::patientUser()) {
            return $this->redirect('/portal');
        }
        return $this->view('public/home', ['title' => Settings::get('lab_name', 'Pathology LIMS')], 'layouts/auth');
    }

    /** QR verification: confirms authenticity WITHOUT revealing results or full identity. */
    public function verifyReport(Request $r, string $uid): Response
    {
        $row = Database::instance()->fetch('SELECT report_number, patient_name, status, finalized_at, current_version, patient_gender FROM reports WHERE public_uid = ?', [$uid]);
        $masked = null;
        if ($row) {
            $parts = array_filter(explode(' ', (string) $row['patient_name']));
            $masked = implode(' ', array_map(fn ($w) => mb_substr($w, 0, 1) . str_repeat('*', max(1, mb_strlen($w) - 1)), $parts));
        }
        return Response::html(View::render('public/verify', ['title' => 'Report Verification', 'row' => $row, 'masked' => $masked], 'layouts/auth'))
            ->withHeader('Referrer-Policy', 'no-referrer')->withHeader('X-Robots-Tag', 'noindex');
    }

    /** GET only shows a landing page (link previews / scanners never consume the token). */
    public function showDownload(Request $r, string $token): Response
    {
        $svc = new DownloadTokenService();
        $check = $svc->inspect($token);
        if (!$check['ok']) {
            DownloadTokenService::logAccess($check['token']['report_id'] ?? null, isset($check['token']['id']) ? (int) $check['token']['id'] : null, null, 'token_view', false, $check['reason'], $r->ip(), $r->userAgent());
        }
        return Response::html(View::render('public/download', [
            'title' => 'Secure Report Download', 'token' => $token, 'check' => $check,
            'needsVerification' => Settings::bool('link_require_verification', true),
        ], 'layouts/auth'), $check['ok'] ? 200 : 410)->withHeader('Referrer-Policy', 'no-referrer')->withHeader('X-Robots-Tag', 'noindex');
    }

    public function download(Request $r, string $token): Response
    {
        $svc = new DownloadTokenService();
        $check = $svc->inspect($token);
        if (!$check['ok']) {
            DownloadTokenService::logAccess($check['token']['report_id'] ?? null, isset($check['token']['id']) ? (int) $check['token']['id'] : null, null, 'token_download', false, $check['reason'], $r->ip(), $r->userAgent());
            return $this->showDownload($r, $token);
        }
        $row = $check['token'];
        if (Settings::bool('link_require_verification', true) && !$svc->checkVerification($row, $r->str('mobile_last4'))) {
            DownloadTokenService::logAccess((int) $row['report_id'], (int) $row['id'], null, 'token_download', false, 'verification_failed', $r->ip(), $r->userAgent());
            $this->flash('danger', 'The digits you entered do not match our records. After 5 wrong attempts the link is disabled.');
            return $this->redirect('/r/' . $token);
        }
        $reportId = $svc->consume($token, $r->ip());
        if (!$reportId) {
            DownloadTokenService::logAccess((int) $row['report_id'], (int) $row['id'], null, 'token_download', false, 'consume_failed', $r->ip(), $r->userAgent());
            return $this->showDownload($r, $token);
        }
        DownloadTokenService::logAccess($reportId, (int) $row['id'], null, 'token_download', true, null, $r->ip(), $r->userAgent());
        (new ReportService())->markDelivered($reportId);
        $pdf = (new PdfService())->finalizedPdf($reportId);
        return Response::download($pdf, $row['report_number'] . '.pdf')->withHeader('Referrer-Policy', 'no-referrer');
    }

    public function logo(Request $r): Response
    {
        $rel = (string) Settings::get('lab_logo', '');
        $path = $rel ? realpath(storage_path($rel)) : false;
        $root = realpath(storage_path('uploads'));
        if (!$path || !$root || !str_starts_with($path, $root)) {
            throw new HttpException(404);
        }
        return Response::file($path, 'logo.png', 'image/png', true)->withHeader('Cache-Control', 'public, max-age=3600');
    }

    /** Meta webhook verification handshake. */
    public function whatsappVerify(Request $r): Response
    {
        $mode = (string) ($r->query['hub_mode'] ?? '');
        $token = (string) ($r->query['hub_verify_token'] ?? '');
        $expected = (string) Settings::get('wa_webhook_verify_token', '');
        if ($mode === 'subscribe' && $expected !== '' && hash_equals($expected, $token)) {
            return Response::text((string) ($r->query['hub_challenge'] ?? ''));
        }
        return Response::text('Forbidden', 403);
    }

    /** Delivery status callbacks. Signature verified with the App Secret when configured. */
    public function whatsappWebhook(Request $r): Response
    {
        $raw = $r->rawBody();
        $secret = (string) Settings::get('wa_app_secret', '');
        if ($secret !== '') {
            $sig = (string) $r->header('X-Hub-Signature-256');
            if (!hash_equals('sha256=' . hash_hmac('sha256', $raw, $secret), $sig)) {
                Logger::info('WhatsApp webhook signature mismatch', [], 'notifications');
                return Response::text('Invalid signature', 403);
            }
        }
        $payload = json_decode($raw, true);
        $n = is_array($payload) ? (new NotificationService())->handleWhatsAppStatuses($payload) : 0;
        return Response::json(['ok' => true, 'updated' => $n]);
    }
}
