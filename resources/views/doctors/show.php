<div class="page-header">
    <div><h1><?= e($doctor['name']) ?></h1><div class="subtitle"><?= e(trim($doctor['qualification'] . ' · ' . $doctor['hospital'], ' ·')) ?></div></div>
    <form class="d-flex gap-2" method="get">
        <input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>">
        <input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>">
        <button class="btn btn-sm btn-outline-primary">Apply</button>
    </form>
</div>
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-value"><?= count($reports) ?></div><div class="stat-label">Reports referred</div></div></div></div>
    <?php if (can('billing.view')): ?>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-value"><?= (int) $revenue['invoices'] ?></div><div class="stat-label">Invoices</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-value"><?= e(money($revenue['billed'])) ?></div><div class="stat-label">Billed</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-value"><?= e(money($revenue['collected'])) ?></div><div class="stat-label">Collected (net)</div></div></div></div>
    <?php if ($commission !== null): ?><div class="col-12"><div class="alert alert-info mb-0">Computed referral commission for this period: <strong><?= e(money($commission)) ?></strong> (<?= e($doctor['commission_type']) ?> <?= e($doctor['commission_value']) ?>)</div></div><?php endif; ?>
    <?php endif; ?>
</div>
<div class="card"><div class="card-header">Doctor-wise reports</div>
    <div class="table-responsive"><table class="table table-sm table-hover">
        <thead><tr><th>Report</th><th>Patient</th><th>Tests</th><th>Status</th><th>Date</th></tr></thead><tbody>
        <?php foreach ($reports as $r): ?>
            <tr><td><a href="<?= e(url('/reports/' . $r['id'])) ?>"><?= e($r['report_number']) ?></a></td><td><?= e($r['patient_name']) ?></td><td class="small"><?= e($r['tests']) ?></td><td><?= status_badge($r['status']) ?></td><td class="small"><?= e(fmt_date($r['created_at'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$reports): ?><tr><td colspan="5" class="text-center text-muted py-3">No reports in this period</td></tr><?php endif; ?>
        </tbody></table></div></div>
