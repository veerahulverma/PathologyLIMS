<?php
$u = \App\Core\Auth::user();
$cards = [];
if ($stats) {
    $cards[] = ['Total Patients', number_format($stats['total_patients']), 'fa-hospital-user', 'primary', '/patients', 'patients.view'];
    $cards[] = ["Today's Registrations", number_format($stats['today_registrations']), 'fa-user-plus', 'info', '/patients?from=' . date('Y-m-d'), 'patients.view'];
    $cards[] = ['Total Reports', number_format($stats['total_reports']), 'fa-file-medical', 'purple', '/reports', 'reports.view'];
    $cards[] = ['Pending Samples', number_format($stats['pending_samples']), 'fa-vials', 'warning', '/samples', 'samples.view'];
    $cards[] = ['Pending Reports', number_format($stats['pending_reports']), 'fa-hourglass-half', 'warning', '/reports?status=pending', 'reports.view'];
    $cards[] = ['Awaiting Verification', number_format($stats['awaiting_verification']), 'fa-user-check', 'danger', '/reports?status=pending_verification', 'reports.view'];
    $cards[] = ['Completed Reports', number_format($stats['completed_reports']), 'fa-circle-check', 'success', '/reports?status=finalized', 'reports.view'];
    $cards[] = ['Delivered Reports', number_format($stats['delivered_reports']), 'fa-paper-plane', 'success', '/reports?status=delivered', 'reports.view'];
    $cards[] = ["Today's Revenue", money($stats['today_revenue']), 'fa-indian-rupee-sign', 'success', '/billing/daily', 'billing.reports'];
    $cards[] = ['Monthly Revenue', money($stats['monthly_revenue']), 'fa-chart-line', 'primary', '/billing/monthly', 'billing.reports'];
    $cards[] = ['Outstanding Payments', money($stats['outstanding']), 'fa-file-invoice-dollar', 'danger', '/invoices?status=unpaid', 'billing.view'];
    $cards[] = ['Failed Notifications (7d)', number_format($stats['failed_notifications']), 'fa-triangle-exclamation', 'secondary', '/notifications?status=failed', 'notifications.view'];
}
$cards = array_filter($cards, fn ($c) => can($c[5]));
?>
<div class="page-header">
    <div>
        <h1>Welcome, <?= e($u['name']) ?></h1>
        <div class="subtitle"><?= e($u['role_name']) ?> · <?= e(fmt_date(date('Y-m-d'))) ?></div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (can('patients.create')): ?><a class="btn btn-outline-primary btn-sm" href="<?= e(url('/patients/create')) ?>"><i class="fa-solid fa-user-plus me-1"></i>Register patient</a><?php endif; ?>
        <?php if (can('reports.create')): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/reports/create')) ?>"><i class="fa-solid fa-circle-plus me-1"></i>New registration</a><?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <?php foreach ($cards as [$label, $value, $icon, $color, $href]): ?>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(url($href)) ?>" class="text-decoration-none text-reset">
            <div class="card stat-card h-100"><div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-soft-<?= e($color) ?>"><i class="fa-solid <?= e($icon) ?>"></i></div>
                <div class="min-w-0"><div class="stat-value text-truncate"><?= e($value) ?></div><div class="stat-label"><?= e($label) ?></div></div>
            </div></div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($series): ?>
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-header">Reports per month (last 12 months)</div>
            <div class="card-body" style="height: 280px;"><canvas data-chart="bar" data-label="Reports" data-labels="<?= e(json_encode($series['labels'])) ?>" data-values="<?= e(json_encode($series['reports'])) ?>"></canvas></div></div>
    </div>
    <?php if (can('billing.reports')): ?>
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-header">Net revenue per month</div>
            <div class="card-body" style="height: 280px;"><canvas data-chart="line" data-money="1" data-currency="<?= e((string) setting('currency_symbol', '₹')) ?>" data-label="Revenue" data-labels="<?= e(json_encode($series['labels'])) ?>" data-values="<?= e(json_encode($series['revenue'])) ?>"></canvas></div></div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <?php if ($reports): ?>
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Recent reports</span><a class="small" href="<?= e(url('/reports')) ?>">View all</a></div>
            <div class="table-responsive"><table class="table table-hover table-sm">
                <thead><tr><th>Report</th><th>Patient</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($reports as $r): ?>
                    <tr><td><a href="<?= e(url('/reports/' . $r['id'])) ?>"><?= e($r['report_number']) ?></a></td><td><?= e($r['patient_name']) ?></td>
                        <td><?= status_badge($r['status']) ?></td><td class="small text-muted"><?= e(fmt_datetime($r['created_at'])) ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($patients): ?>
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Recent patients</span><a class="small" href="<?= e(url('/patients')) ?>">View all</a></div>
            <div class="table-responsive"><table class="table table-hover table-sm">
                <thead><tr><th>Patient ID</th><th>Name</th><th>Age/Sex</th><th>Registered</th></tr></thead>
                <tbody>
                <?php foreach ($patients as $p): ?>
                    <tr><td><a href="<?= e(url('/patients/' . $p['id'])) ?>"><?= e($p['patient_code']) ?></a></td><td><?= e($p['name']) ?></td>
                        <td><?= (int) $p['age_years'] ?> / <?= e(ucfirst(substr($p['gender'], 0, 1))) ?></td><td class="small text-muted"><?= e(fmt_datetime($p['registered_at'])) ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($activity): ?>
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span>Recent activity</span><a class="small" href="<?= e(url('/audit-logs')) ?>">Audit trail</a></div>
            <div class="card-body">
                <ul class="timeline">
                    <?php foreach ($activity as $a): ?>
                        <li><div class="small"><strong><?= e($a['user_name'] ?? 'System') ?></strong> · <span class="code"><?= e($a['action']) ?></span> <span class="text-muted">· <?= e(fmt_datetime($a['created_at'])) ?></span></div>
                            <div class="small text-muted"><?= e($a['description']) ?></div></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
