<?php
declare(strict_types=1);

use App\Controllers\AuditController;
use App\Controllers\AuthController;
use App\Controllers\BackupController;
use App\Controllers\BillingController;
use App\Controllers\DashboardController;
use App\Controllers\DoctorController;
use App\Controllers\NotificationController;
use App\Controllers\PackageController;
use App\Controllers\PatientController;
use App\Controllers\Portal\PortalController;
use App\Controllers\ProfileController;
use App\Controllers\PublicController;
use App\Controllers\ReportController;
use App\Controllers\ReportTemplateController;
use App\Controllers\RoleController;
use App\Controllers\SampleController;
use App\Controllers\SettingsController;
use App\Controllers\TestCategoryController;
use App\Controllers\TestController;
use App\Controllers\UserController;
use App\Core\Router;

return function (Router $r): void {
    // ------------------------------------------------------------ public
    $r->get('/', [PublicController::class, 'home']);
    $r->get('/login', [AuthController::class, 'showLogin'], ['guest']);
    $r->post('/login', [AuthController::class, 'login'], ['guest', 'throttle:login,30,1']);
    $r->post('/logout', [AuthController::class, 'logout']);
    $r->get('/forgot-password', [AuthController::class, 'showForgot'], ['guest']);
    $r->post('/forgot-password', [AuthController::class, 'forgot'], ['guest', 'throttle:forgot,10,10']);
    $r->get('/reset-password/{token}', [AuthController::class, 'showReset']);
    $r->post('/reset-password/{token}', [AuthController::class, 'reset'], ['throttle:reset,10,10']);
    $r->get('/verify/{uid}', [PublicController::class, 'verifyReport'], ['throttle:verify,60,1']);
    $r->get('/r/{token}', [PublicController::class, 'showDownload'], ['throttle:dl,60,1']);
    $r->post('/r/{token}', [PublicController::class, 'download'], ['throttle:dlpost,20,1']);
    $r->get('/media/logo', [PublicController::class, 'logo']);
    $r->get('/webhooks/whatsapp', [PublicController::class, 'whatsappVerify']);
    $r->post('/webhooks/whatsapp', [PublicController::class, 'whatsappWebhook'], ['nocsrf', 'throttle:wa,600,1']);

    // ------------------------------------------------------------ portal
    $r->get('/portal/login', [PortalController::class, 'showLogin']);
    $r->post('/portal/login', [PortalController::class, 'login'], ['throttle:plogin,30,1']);
    $r->get('/portal/forgot', [PortalController::class, 'showForgot']);
    $r->post('/portal/forgot', [PortalController::class, 'forgot'], ['throttle:potp,10,10']);
    $r->get('/portal/reset', [PortalController::class, 'showReset']);
    $r->post('/portal/reset', [PortalController::class, 'reset'], ['throttle:preset,15,10']);
    $r->group(['middleware' => ['portal']], function (Router $r) {
        $r->get('/portal', [PortalController::class, 'dashboard']);
        $r->post('/portal/logout', [PortalController::class, 'logout']);
        $r->get('/portal/profile', [PortalController::class, 'profile']);
        $r->get('/portal/password', [PortalController::class, 'showPassword']);
        $r->post('/portal/password', [PortalController::class, 'password']);
        $r->get('/portal/reports/{uid}', [PortalController::class, 'report']);
        $r->get('/portal/reports/{uid}/download', [PortalController::class, 'download']);
    });

    // ------------------------------------------------------------- staff
    $r->group(['middleware' => ['auth']], function (Router $r) {
        $r->get('/dashboard', [DashboardController::class, 'index']);
        $r->get('/profile', [ProfileController::class, 'show']);
        $r->post('/profile', [ProfileController::class, 'update']);
        $r->get('/profile/password', [ProfileController::class, 'showPassword']);
        $r->post('/profile/password', [ProfileController::class, 'password']);

        // Users & roles
        $r->get('/users', [UserController::class, 'index'], ['perm:users.view']);
        $r->get('/users/create', [UserController::class, 'create'], ['perm:users.manage']);
        $r->post('/users', [UserController::class, 'store'], ['perm:users.manage']);
        $r->get('/users/{id}/edit', [UserController::class, 'edit'], ['perm:users.manage']);
        $r->post('/users/{id}', [UserController::class, 'update'], ['perm:users.manage']);
        $r->post('/users/{id}/toggle', [UserController::class, 'toggle'], ['perm:users.manage']);
        $r->post('/users/{id}/password', [UserController::class, 'resetPassword'], ['perm:users.manage']);
        $r->get('/roles', [RoleController::class, 'index'], ['perm:roles.manage']);
        $r->post('/roles', [RoleController::class, 'store'], ['perm:roles.manage']);
        $r->post('/roles/{id}', [RoleController::class, 'update'], ['perm:roles.manage']);

        // Patients
        $r->get('/patients', [PatientController::class, 'index'], ['perm:patients.view']);
        $r->get('/patients/create', [PatientController::class, 'create'], ['perm:patients.create']);
        $r->post('/patients', [PatientController::class, 'store'], ['perm:patients.create']);
        $r->get('/patients/{id}', [PatientController::class, 'show'], ['perm:patients.view']);
        $r->get('/patients/{id}/edit', [PatientController::class, 'edit'], ['perm:patients.edit']);
        $r->post('/patients/{id}', [PatientController::class, 'update'], ['perm:patients.edit']);
        $r->post('/patients/{id}/archive', [PatientController::class, 'archive'], ['perm:patients.delete']);
        $r->post('/patients/{id}/restore', [PatientController::class, 'restore'], ['perm:patients.delete']);
        $r->post('/patients/{id}/anonymize', [PatientController::class, 'anonymize'], ['perm:patients.delete']);
        $r->get('/patients/{id}/print', [PatientController::class, 'print'], ['perm:patients.view']);
        $r->get('/patients/{id}/export', [PatientController::class, 'export'], ['perm:patients.delete']);
        $r->post('/patients/{id}/portal', [PatientController::class, 'enablePortal'], ['perm:patients.portal']);
        $r->post('/patients/{id}/portal/disable', [PatientController::class, 'disablePortal'], ['perm:patients.portal']);
        $r->get('/api/patients/search', [PatientController::class, 'search'], ['perm:patients.view']);
        $r->post('/api/patients', [PatientController::class, 'quickStore'], ['perm:patients.create']);

        // Doctors
        $r->get('/doctors', [DoctorController::class, 'index'], ['perm:doctors.view']);
        $r->get('/doctors/create', [DoctorController::class, 'create'], ['perm:doctors.manage']);
        $r->post('/doctors', [DoctorController::class, 'store'], ['perm:doctors.manage']);
        $r->get('/doctors/{id}', [DoctorController::class, 'show'], ['perm:doctors.view']);
        $r->get('/doctors/{id}/edit', [DoctorController::class, 'edit'], ['perm:doctors.manage']);
        $r->post('/doctors/{id}', [DoctorController::class, 'update'], ['perm:doctors.manage']);
        $r->post('/doctors/{id}/toggle', [DoctorController::class, 'toggle'], ['perm:doctors.manage']);

        // Test catalogue
        $r->get('/test-categories', [TestCategoryController::class, 'index'], ['perm:tests.view']);
        $r->post('/test-categories', [TestCategoryController::class, 'store'], ['perm:tests.manage']);
        $r->post('/test-categories/{id}', [TestCategoryController::class, 'update'], ['perm:tests.manage']);
        $r->get('/tests', [TestController::class, 'index'], ['perm:tests.view']);
        $r->get('/tests/create', [TestController::class, 'create'], ['perm:tests.manage']);
        $r->post('/tests', [TestController::class, 'store'], ['perm:tests.manage']);
        $r->get('/tests/{id}', [TestController::class, 'show'], ['perm:tests.view']);
        $r->get('/tests/{id}/edit', [TestController::class, 'edit'], ['perm:tests.manage']);
        $r->post('/tests/{id}', [TestController::class, 'update'], ['perm:tests.manage']);
        $r->post('/tests/{id}/toggle', [TestController::class, 'toggle'], ['perm:tests.manage']);
        $r->post('/tests/{id}/delete', [TestController::class, 'destroy'], ['perm:tests.manage']);
        $r->post('/tests/{id}/parameters', [TestController::class, 'storeParameter'], ['perm:tests.manage']);
        $r->post('/tests/{testId}/parameters/{id}', [TestController::class, 'updateParameter'], ['perm:tests.manage']);
        $r->post('/tests/{testId}/parameters/{id}/delete', [TestController::class, 'deleteParameter'], ['perm:tests.manage']);
        $r->post('/tests/{testId}/parameters/{id}/ranges', [TestController::class, 'saveRanges'], ['perm:tests.manage']);
        $r->get('/api/tests/search', [TestController::class, 'search'], ['perm:tests.view|reports.create|billing.create']);
        $r->get('/packages', [PackageController::class, 'index'], ['perm:tests.view']);
        $r->get('/packages/create', [PackageController::class, 'create'], ['perm:tests.manage']);
        $r->post('/packages', [PackageController::class, 'store'], ['perm:tests.manage']);
        $r->get('/packages/{id}/edit', [PackageController::class, 'edit'], ['perm:tests.manage']);
        $r->post('/packages/{id}', [PackageController::class, 'update'], ['perm:tests.manage']);

        // Reports
        $r->get('/reports', [ReportController::class, 'index'], ['perm:reports.view']);
        $r->get('/reports/create', [ReportController::class, 'create'], ['perm:reports.create']);
        $r->post('/reports', [ReportController::class, 'store'], ['perm:reports.create']);
        $r->get('/reports/{id}', [ReportController::class, 'show'], ['perm:reports.view']);
        $r->get('/reports/{id}/edit', [ReportController::class, 'edit'], ['perm:reports.edit']);
        $r->post('/reports/{id}/results', [ReportController::class, 'saveResults'], ['perm:reports.edit']);
        $r->post('/reports/{id}/tests', [ReportController::class, 'addTests'], ['perm:reports.edit']);
        $r->post('/reports/{id}/tests/{rtId}/remove', [ReportController::class, 'removeTest'], ['perm:reports.edit']);
        $r->post('/reports/{id}/submit', [ReportController::class, 'submit'], ['perm:reports.edit']);
        $r->post('/reports/{id}/verify', [ReportController::class, 'verify'], ['perm:reports.verify']);
        $r->post('/reports/{id}/finalize', [ReportController::class, 'finalize'], ['perm:reports.finalize']);
        $r->post('/reports/{id}/approve', [ReportController::class, 'approve'], ['perm:reports.finalize']);
        $r->post('/reports/{id}/reject', [ReportController::class, 'reject'], ['perm:reports.verify']);
        $r->post('/reports/{id}/amend', [ReportController::class, 'amend'], ['perm:reports.amend']);
        $r->post('/reports/{id}/cancel', [ReportController::class, 'cancel'], ['perm:reports.cancel']);
        $r->post('/reports/{id}/notify', [ReportController::class, 'notify'], ['perm:reports.notify']);
        $r->post('/reports/{id}/link', [ReportController::class, 'createLink'], ['perm:reports.notify']);
        $r->post('/reports/{id}/deliver', [ReportController::class, 'deliver'], ['perm:reports.print']);
        $r->get('/reports/{id}/pdf', [ReportController::class, 'pdf'], ['perm:reports.print']);
        $r->get('/reports/{id}/print', [ReportController::class, 'print'], ['perm:reports.print']);
        $r->get('/reports/{id}/history', [ReportController::class, 'history'], ['perm:reports.view']);
        $r->get('/reports/{id}/versions/{versionId}/pdf', [ReportController::class, 'versionPdf'], ['perm:reports.print']);

        // Samples
        $r->get('/samples', [SampleController::class, 'index'], ['perm:samples.view']);
        $r->post('/samples/{id}/status', [SampleController::class, 'status'], ['perm:samples.manage']);
        $r->get('/samples/{id}/label', [SampleController::class, 'label'], ['perm:samples.view']);

        // Billing
        $r->get('/invoices', [BillingController::class, 'index'], ['perm:billing.view']);
        $r->get('/invoices/create', [BillingController::class, 'create'], ['perm:billing.create']);
        $r->post('/invoices', [BillingController::class, 'store'], ['perm:billing.create']);
        $r->get('/invoices/{id}', [BillingController::class, 'show'], ['perm:billing.view']);
        $r->post('/invoices/{id}/payments', [BillingController::class, 'pay'], ['perm:billing.payment']);
        $r->post('/invoices/{id}/refunds', [BillingController::class, 'refund'], ['perm:billing.refund']);
        $r->post('/invoices/{id}/cancel', [BillingController::class, 'cancel'], ['perm:billing.refund']);
        $r->get('/invoices/{id}/print', [BillingController::class, 'print'], ['perm:billing.view']);
        $r->get('/invoices/{id}/pdf', [BillingController::class, 'pdf'], ['perm:billing.view']);
        $r->get('/invoices/{id}/receipts/{paymentId}', [BillingController::class, 'receipt'], ['perm:billing.view']);
        $r->get('/billing/daily', [BillingController::class, 'daily'], ['perm:billing.reports']);
        $r->get('/billing/monthly', [BillingController::class, 'monthly'], ['perm:billing.reports']);
        $r->get('/billing/doctors', [BillingController::class, 'doctors'], ['perm:billing.reports']);

        // Notifications
        $r->get('/notifications', [NotificationController::class, 'index'], ['perm:notifications.view']);
        $r->get('/notifications/{id}', [NotificationController::class, 'show'], ['perm:notifications.view']);
        $r->post('/notifications/{id}/retry', [NotificationController::class, 'retry'], ['perm:notifications.manage|reports.notify']);
        $r->get('/notification-templates', [NotificationController::class, 'templates'], ['perm:notifications.manage']);
        $r->post('/notification-templates/{id}', [NotificationController::class, 'updateTemplate'], ['perm:notifications.manage']);

        // Settings & designer
        $r->get('/settings', [SettingsController::class, 'index'], ['perm:settings.manage']);
        $r->get('/settings/{section}', [SettingsController::class, 'show'], ['perm:settings.manage']);
        $r->post('/settings/{section}', [SettingsController::class, 'save'], ['perm:settings.manage']);
        $r->post('/settings-test/{section}', [SettingsController::class, 'test'], ['perm:settings.manage']);
        $r->get('/report-templates', [ReportTemplateController::class, 'index'], ['perm:settings.design']);
        $r->get('/report-templates/create', [ReportTemplateController::class, 'create'], ['perm:settings.design']);
        $r->post('/report-templates', [ReportTemplateController::class, 'store'], ['perm:settings.design']);
        $r->get('/report-templates/{id}/edit', [ReportTemplateController::class, 'edit'], ['perm:settings.design']);
        $r->post('/report-templates/{id}', [ReportTemplateController::class, 'update'], ['perm:settings.design']);
        $r->post('/report-templates/{id}/delete', [ReportTemplateController::class, 'destroy'], ['perm:settings.design']);
        $r->get('/report-templates/{id}/preview', [ReportTemplateController::class, 'preview'], ['perm:settings.design']);

        // Audit & backups
        $r->get('/audit-logs', [AuditController::class, 'audit'], ['perm:audit.view']);
        $r->get('/login-logs', [AuditController::class, 'logins'], ['perm:audit.view']);
        $r->get('/access-logs', [AuditController::class, 'access'], ['perm:audit.view']);
        $r->get('/backups', [BackupController::class, 'index'], ['perm:backup.manage']);
        $r->post('/backups', [BackupController::class, 'store'], ['perm:backup.manage']);
        $r->get('/backups/download', [BackupController::class, 'download'], ['perm:backup.manage']);
        $r->post('/backups/delete', [BackupController::class, 'destroy'], ['perm:backup.manage']);
    });
};
