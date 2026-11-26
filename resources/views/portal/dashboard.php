<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h4 fw-bold mb-0">Hello, <?= e($patient['name']) ?></h1><div class="text-muted small">Patient ID <?= e($patient['patient_code']) ?></div></div>
    <form class="d-flex gap-2" method="get">
        <input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>" aria-label="From date">
        <input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>" aria-label="To date">
        <button class="btn btn-sm btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
        <?php if ($from || $to): ?><a class="btn btn-sm btn-light" href="<?= e(url('/portal')) ?>">Clear</a><?php endif; ?>
    </form>
</div>
<div class="row g-3">
<?php foreach ($reports as $r): $ready = $r['status'] === 'finalized'; ?>
    <div class="col-md-6"><div class="card h-100"><div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
            <div><div class="fw-semibold"><?= e($r['report_number']) ?><?= (int) $r['current_version'] > 1 ? ' <span class="badge bg-warning text-dark">Updated</span>' : '' ?></div>
                <div class="small text-muted"><?= e(fmt_date($r['created_at'])) ?></div></div>
            <?= $ready ? '<span class="badge bg-success">Ready</span>' : '<span class="badge bg-warning text-dark">In progress</span>' ?>
        </div>
        <div class="small mt-2"><?= e($r['tests']) ?></div>
        <?php if ($ready): ?>
            <div class="d-flex gap-2 mt-3">
                <a class="btn btn-sm btn-success" href="<?= e(url('/portal/reports/' . $r['public_uid'] . '/download')) ?>"><i class="fa-solid fa-download me-1"></i>Download PDF</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/portal/reports/' . $r['public_uid'])) ?>"><i class="fa-solid fa-eye me-1"></i>View</a>
            </div>
        <?php else: ?>
            <div class="small text-muted mt-3"><i class="fa-solid fa-hourglass-half me-1"></i>Your report is being processed. You will be notified when it is ready.</div>
        <?php endif; ?>
    </div></div></div>
<?php endforeach; ?>
<?php if (!$reports): ?><div class="col-12"><div class="card"><div class="empty-state"><i class="fa-solid fa-file-medical"></i>No reports found</div></div></div><?php endif; ?>
</div>
