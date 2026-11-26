<?php
use App\Core\Auth;
use App\Core\Session;
use App\Core\View;

$user = Auth::user();
$flash = Session::pullFlash();
$lab = (string) setting('lab_name', 'Pathology LIMS');
$nav = [
    ['Main', [
        ['/dashboard', 'fa-gauge-high', 'Dashboard', 'dashboard.view'],
        ['/reports/create', 'fa-circle-plus', 'New Registration', 'reports.create'],
    ]],
    ['Laboratory', [
        ['/patients', 'fa-hospital-user', 'Patients', 'patients.view'],
        ['/reports', 'fa-file-medical', 'Reports', 'reports.view'],
        ['/samples', 'fa-vials', 'Samples', 'samples.view'],
        ['/doctors', 'fa-user-doctor', 'Doctors', 'doctors.view'],
    ]],
    ['Catalogue', [
        ['/tests', 'fa-flask', 'Tests', 'tests.view'],
        ['/test-categories', 'fa-layer-group', 'Categories', 'tests.view'],
        ['/packages', 'fa-box-open', 'Packages', 'tests.view'],
    ]],
    ['Billing', [
        ['/invoices', 'fa-file-invoice-dollar', 'Invoices', 'billing.view'],
        ['/billing/daily', 'fa-cash-register', 'Daily Collection', 'billing.reports'],
        ['/billing/monthly', 'fa-chart-column', 'Monthly Collection', 'billing.reports'],
        ['/billing/doctors', 'fa-user-doctor', 'Doctor Revenue', 'billing.reports'],
    ]],
    ['Administration', [
        ['/notifications', 'fa-paper-plane', 'Notifications', 'notifications.view'],
        ['/notification-templates', 'fa-message', 'Message Templates', 'notifications.manage'],
        ['/report-templates', 'fa-palette', 'Report Designer', 'settings.design'],
        ['/settings/lab', 'fa-gear', 'Settings', 'settings.manage'],
        ['/users', 'fa-users', 'Users', 'users.view'],
        ['/roles', 'fa-user-shield', 'Roles & Permissions', 'roles.manage'],
        ['/audit-logs', 'fa-clipboard-list', 'Audit Trail', 'audit.view'],
        ['/login-logs', 'fa-right-to-bracket', 'Login Activity', 'audit.view'],
        ['/access-logs', 'fa-eye', 'Report Access Logs', 'audit.view'],
        ['/backups', 'fa-database', 'Backups', 'backup.manage'],
    ]],
];
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(url('')) ?>">
    <title><?= e($title ?? 'LIMS') ?> · <?= e($lab) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="app">
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= e(url('/dashboard')) ?>">
            <span class="brand-icon"><i class="fa-solid fa-microscope"></i></span>
            <span class="brand-text"><?= e($lab) ?></span>
        </a>
        <nav class="nav-scroll">
            <?php foreach ($nav as [$heading, $items]):
                $visible = array_filter($items, fn ($i) => can($i[3]));
                if (!$visible) { continue; } ?>
                <div class="nav-heading"><?= e($heading) ?></div>
                <?php foreach ($visible as [$href, $icon, $label]): ?>
                    <a class="nav-link<?= active_nav($href === '/settings/lab' ? '/settings' : ($href === '/reports/create' ? '/reports/create' : $href)) ?>" href="<?= e(url($href)) ?>">
                        <i class="fa-solid <?= e($icon) ?> fa-fw"></i><span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
    </aside>
    <div class="sidebar-backdrop" data-sidebar-toggle></div>

    <div class="main">
        <header class="topbar">
            <button class="btn btn-light btn-sm d-lg-none" type="button" data-sidebar-toggle aria-label="Toggle menu"><i class="fa-solid fa-bars"></i></button>
            <?php if (can('reports.view')): ?>
            <form class="topbar-search d-none d-md-flex" action="<?= e(url('/reports')) ?>" method="get" role="search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input class="form-control form-control-sm" name="q" placeholder="Search report no., patient, mobile..." aria-label="Search reports">
            </form>
            <?php endif; ?>
            <div class="ms-auto d-flex align-items-center gap-2">
                <?php if (can('reports.create')): ?>
                    <a class="btn btn-primary btn-sm d-none d-sm-inline-flex" href="<?= e(url('/reports/create')) ?>"><i class="fa-solid fa-plus me-1"></i> New</a>
                <?php endif; ?>
                <div class="dropdown">
                    <button class="btn btn-light btn-sm dropdown-toggle user-btn" data-bs-toggle="dropdown" type="button">
                        <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['name'] ?? 'U', 0, 1))) ?></span>
                        <span class="d-none d-md-inline"><?= e($user['name'] ?? '') ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="dropdown-header"><?= e($user['role_name'] ?? '') ?></li>
                        <li><a class="dropdown-item" href="<?= e(url('/profile')) ?>"><i class="fa-regular fa-user fa-fw me-2"></i>My profile</a></li>
                        <li><a class="dropdown-item" href="<?= e(url('/profile/password')) ?>"><i class="fa-solid fa-key fa-fw me-2"></i>Change password</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= e(url('/logout')) ?>" method="post"><?= csrf_field() ?>
                                <button class="dropdown-item text-danger" type="submit"><i class="fa-solid fa-right-from-bracket fa-fw me-2"></i>Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="content">
            <?php foreach ($flash as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($f['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
            <?= View::section('content') ?>
        </main>
        <footer class="app-footer small text-muted">
            &copy; <?= date('Y') ?> <?= e($lab) ?> · Pathology LIMS
        </footer>
    </div>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3" id="toasts"></div>
<div class="loading-overlay" id="loading" hidden><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-circle-question text-warning me-2"></i>Please confirm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body" id="confirmMessage">Are you sure?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmOk">Yes, continue</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
