<?php
declare(strict_types=1);

namespace App\Controllers\Portal;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ValidationException;
use App\Services\AuditService;
use App\Services\DownloadTokenService;
use App\Services\PasswordService;
use App\Services\PdfService;
use App\Services\ReportService;

/**
 * Patient portal. Every query is scoped to the logged-in patient's own patient_id,
 * and reports are addressed by their random public_uid (never by sequential id).
 */
final class PortalController extends Controller
{
    private function me(): array
    {
        return Auth::patientUser() ?? throw new HttpException(401);
    }

    public function showLogin(Request $r): Response
    {
        if (Auth::patientUser()) {
            return $this->redirect('/portal');
        }
        return $this->view('portal/login', ['title' => 'Patient Login'], 'layouts/portal');
    }

    public function login(Request $r): Response
    {
        $res = Auth::attemptPatient($r->str('identifier'), (string) ($r->post['password'] ?? ''), $r->ip(), $r->userAgent());
        if (!$res['ok']) {
            $this->flash('danger', $res['message']);
            Session::setOld(['identifier' => $r->str('identifier')]);
            return $this->redirect('/portal/login');
        }
        if ((int) $res['user']['must_change_password'] === 1) {
            $this->flash('warning', 'Please set a new password to continue.');
            return $this->redirect('/portal/password');
        }
        return $this->redirect('/portal');
    }

    public function logout(Request $r): Response
    {
        Auth::patientLogout();
        Session::start($r);
        $this->flash('success', 'You have been logged out.');
        return $this->redirect('/portal/login');
    }

    public function dashboard(Request $r): Response
    {
        $me = $this->me();
        if ((int) $me['must_change_password'] === 1) {
            return $this->redirect('/portal/password');
        }
        $where = ['r.patient_id = ?', "r.status <> 'cancelled'"];
        $params = [(int) $me['patient_id']];
        if ($from = $r->str('from')) {
            $where[] = 'r.created_at >= ?';
            $params[] = $from;
        }
        if ($to = $r->str('to')) {
            $where[] = 'r.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $to;
        }
        $reports = $this->db()->fetchAll(
            'SELECT r.public_uid, r.report_number, r.status, r.created_at, r.finalized_at, r.current_version,
                    (SELECT GROUP_CONCAT(rt.test_name ORDER BY rt.sort_order SEPARATOR ", ") FROM report_tests rt WHERE rt.report_id = r.id) AS tests
             FROM reports r WHERE ' . implode(' AND ', $where) . ' ORDER BY r.id DESC LIMIT 200', $params);
        $patient = $this->db()->fetch('SELECT patient_code, name, gender, age_years FROM patients WHERE id = ?', [$me['patient_id']]);
        return $this->view('portal/dashboard', ['title' => 'My Reports', 'reports' => $reports, 'patient' => $patient, 'from' => $from, 'to' => $to], 'layouts/portal');
    }

    public function profile(Request $r): Response
    {
        $me = $this->me();
        $patient = $this->db()->fetch('SELECT p.*, d.name AS doctor_name FROM patients p LEFT JOIN doctors d ON d.id = p.referring_doctor_id WHERE p.id = ?', [$me['patient_id']]);
        return $this->view('portal/profile', ['title' => 'My Profile', 'patient' => $patient, 'me' => $me], 'layouts/portal');
    }

    public function report(Request $r, string $uid): Response
    {
        $report = $this->ownReport($uid, $r);
        $tests = $report['status'] === 'finalized' ? (new ReportService())->testsWithResults((int) $report['id']) : [];
        return $this->view('portal/report', ['title' => 'Report ' . $report['report_number'], 'report' => $report, 'tests' => $tests], 'layouts/portal');
    }

    public function download(Request $r, string $uid): Response
    {
        $report = $this->ownReport($uid, $r);
        if ($report['status'] !== 'finalized') {
            $this->flash('warning', 'This report is not ready yet.');
            return $this->redirect('/portal');
        }
        $me = $this->me();
        DownloadTokenService::logAccess((int) $report['id'], null, (int) $me['id'], 'portal_download', true, null, $r->ip(), $r->userAgent());
        (new ReportService())->markDelivered((int) $report['id']);
        return Response::download((new PdfService())->finalizedPdf((int) $report['id']), $report['report_number'] . '.pdf', 'application/pdf', $r->has('view'));
    }

    public function showPassword(Request $r): Response
    {
        return $this->view('portal/password', ['title' => 'Change Password', 'forced' => (int) $this->me()['must_change_password'] === 1], 'layouts/portal');
    }

    public function password(Request $r): Response
    {
        $me = $this->me();
        try {
            (new PasswordService())->change((int) $me['id'], (string) ($r->post['current_password'] ?? ''), (string) ($r->post['password'] ?? ''), (string) ($r->post['password_confirmation'] ?? ''));
        } catch (ValidationException $e) {
            $this->flash('danger', $e->getMessage());
            return $this->redirect('/portal/password');
        }
        Session::regenerate();
        Auth::flush();
        $this->flash('success', 'Password updated.');
        return $this->redirect('/portal');
    }

    public function showForgot(Request $r): Response
    {
        return $this->view('portal/forgot', ['title' => 'Reset Password'], 'layouts/portal');
    }

    /** Sends an OTP by SMS. The response is identical whether or not the account exists. */
    public function forgot(Request $r): Response
    {
        try {
            $uid = (new PasswordService())->sendPatientOtp($r->str('identifier'));
        } catch (ValidationException $e) {
            $this->flash('danger', $e->getMessage());
            return $this->redirect('/portal/forgot');
        }
        Session::set('_otp_uid', $uid ?? 0);
        Session::set('_otp_at', time());
        $this->flash('info', 'If the details match a portal account, an OTP has been sent to the registered mobile number.');
        return $this->redirect('/portal/reset');
    }

    public function showReset(Request $r): Response
    {
        if (!Session::get('_otp_at')) {
            return $this->redirect('/portal/forgot');
        }
        return $this->view('portal/reset', ['title' => 'Enter OTP'], 'layouts/portal');
    }

    public function reset(Request $r): Response
    {
        $uid = (int) Session::get('_otp_uid', 0);
        if (!Session::get('_otp_at') || time() - (int) Session::get('_otp_at') > 900) {
            $this->flash('danger', 'The OTP session has expired. Please request a new OTP.');
            return $this->redirect('/portal/forgot');
        }
        try {
            if ($uid === 0) {
                throw new ValidationException('Incorrect OTP.');
            }
            (new PasswordService())->verifyOtpAndReset($uid, $r->str('otp'), (string) ($r->post['password'] ?? ''), (string) ($r->post['password_confirmation'] ?? ''));
        } catch (ValidationException $e) {
            $this->flash('danger', $e->getMessage());
            return $this->redirect('/portal/reset');
        }
        Session::forget('_otp_uid');
        Session::forget('_otp_at');
        $this->flash('success', 'Password reset. Please log in.');
        return $this->redirect('/portal/login');
    }

    /** Loads a report only if it belongs to the logged-in patient; otherwise 404 + access log. */
    private function ownReport(string $uid, Request $r): array
    {
        $me = $this->me();
        $report = $this->db()->fetch("SELECT r.* FROM reports r WHERE r.public_uid = ? AND r.status <> 'cancelled'", [$uid]);
        if (!$report || (int) $report['patient_id'] !== (int) $me['patient_id']) {
            DownloadTokenService::logAccess($report ? (int) $report['id'] : null, null, (int) $me['id'], 'portal_denied', false, 'not_owner', $r->ip(), $r->userAgent());
            AuditService::log('security.portal_denied', 'report', $report['id'] ?? null, 'Patient tried to access a report that is not theirs', null, null, (int) $me['id']);
            throw new HttpException(404);
        }
        return $report;
    }
}
