<?php
use App\Services\SampleService;
$tabs = ['open' => 'Open', 'pending_collection' => 'Pending Collection', 'collected' => 'Collected', 'received' => 'Received', 'processing' => 'Processing', 'completed' => 'Completed', 'rejected' => 'Rejected', 'all' => 'All'];
$actionLabels = ['collected' => ['Collect', 'btn-info', 'fa-syringe'], 'received' => ['Receive', 'btn-primary', 'fa-inbox'], 'processing' => ['Start processing', 'btn-warning', 'fa-gears'],
    'completed' => ['Complete', 'btn-success', 'fa-check'], 'pending_collection' => ['Re-collect', 'btn-outline-secondary', 'fa-rotate-left']];
?>
<div class="page-header"><div><h1>Sample Tracking</h1><div class="subtitle">Collection → receipt → processing → completion, with rejection reasons</div></div></div>
<ul class="nav nav-pills mb-3 flex-nowrap overflow-auto">
    <?php foreach ($tabs as $k => $l): ?>
        <li class="nav-item"><a class="nav-link py-1<?= $status === $k ? ' active' : '' ?>" href="<?= e(url('/samples', ['status' => $k, 'q' => $_GET['q'] ?? ''])) ?>"><?= e($l) ?>
            <?php if (isset($counts[$k])): ?><span class="badge bg-light text-dark ms-1"><?= (int) $counts[$k] ?></span><?php endif; ?></a></li>
    <?php endforeach; ?>
</ul>
<div class="card">
    <div class="card-body border-bottom filter-bar"><form class="row g-2" method="get">
        <input type="hidden" name="status" value="<?= e($status) ?>">
        <div class="col-md-5"><input class="form-control" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Sample ID, patient, report no."></div>
        <div class="col-md-3"><input class="form-control" type="date" name="date" value="<?= e($_GET['date'] ?? '') ?>"></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100"><i class="fa-solid fa-magnifying-glass"></i></button></div>
    </form></div>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Sample ID</th><th>Patient</th><th>Report</th><th>Type / Container</th><th>Tests</th><th>Status</th><th>Timeline</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($p->items as $s): ?>
            <tr>
                <td class="code"><?= e($s['sample_code']) ?></td>
                <td><?= e($s['patient_name']) ?><div class="small text-muted"><?= e($s['patient_code']) ?></div></td>
                <td><?php if ($s['report_id']): ?><a href="<?= e(url('/reports/' . $s['report_id'])) ?>"><?= e($s['report_number']) ?></a><?php endif; ?></td>
                <td class="small"><?= e($s['sample_type']) ?><div class="text-muted"><?= e($s['container_type']) ?></div></td>
                <td class="small"><?= e($s['tests_summary']) ?></td>
                <td><?= status_badge($s['status']) ?><?php if ($s['rejection_reason']): ?><div class="small text-danger"><?= e($s['rejection_reason']) ?></div><?php endif; ?></td>
                <td class="small text-muted text-nowrap">
                    <?php if ($s['collected_at']): ?>Collected: <?= e(fmt_datetime($s['collected_at'])) ?><?= $s['collected_by_name'] ? ' · ' . e($s['collected_by_name']) : '' ?><br><?php endif; ?>
                    <?php if ($s['received_at']): ?>Received: <?= e(fmt_datetime($s['received_at'])) ?><br><?php endif; ?>
                    <?php if ($s['completed_at']): ?>Completed: <?= e(fmt_datetime($s['completed_at'])) ?><?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-light" target="_blank" href="<?= e(url('/samples/' . $s['id'] . '/label')) ?>" title="Print label"><i class="fa-solid fa-barcode"></i></a>
                    <?php if (can('samples.manage')): foreach (SampleService::nextActions($s['status']) as $next): if ($next === 'rejected') { continue; } [$lbl, $cls, $ico] = $actionLabels[$next]; ?>
                        <form class="d-inline" method="post" action="<?= e(url('/samples/' . $s['id'] . '/status')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= e($next) ?>">
                            <button class="btn btn-sm <?= e($cls) ?>" title="<?= e($lbl) ?>"><i class="fa-solid <?= e($ico) ?> me-1"></i><span class="d-none d-xl-inline"><?= e($lbl) ?></span></button></form>
                    <?php endforeach; if (in_array('rejected', SampleService::nextActions($s['status']), true)): ?>
                        <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#rej<?= (int) $s['id'] ?>" title="Reject"><i class="fa-solid fa-ban"></i></button>
                        <div class="modal fade reason-modal text-start" id="rej<?= (int) $s['id'] ?>" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
                            <form method="post" action="<?= e(url('/samples/' . $s['id'] . '/status')) ?>"><?= csrf_field() ?><input type="hidden" name="status" value="rejected">
                                <div class="modal-header"><h5 class="modal-title">Reject sample <?= e($s['sample_code']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                                <div class="modal-body"><label class="form-label">Rejection reason *</label>
                                    <select class="form-select mb-2" name="reason" required><option value="">Select reason</option>
                                        <?php foreach (['Hemolysed sample', 'Clotted sample', 'Insufficient quantity', 'Wrong container / anticoagulant', 'Unlabelled / mislabelled', 'Sample leaked in transit', 'Delay in transport', 'Lipemic sample', 'Other'] as $rs): ?><option><?= e($rs) ?></option><?php endforeach; ?></select>
                                    <input class="form-control" name="notes" placeholder="Additional notes (optional)"></div>
                                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button><button class="btn btn-danger">Reject sample</button></div>
                            </form></div></div></div>
                    <?php endif; endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$p->items): ?><tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-vials"></i>No samples in this view</div></td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <div class="card-footer bg-white"><?= $p->links($_GET) ?></div>
</div>
