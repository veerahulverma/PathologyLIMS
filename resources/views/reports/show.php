<?php
$r = $report;
$st = $r['status'];
$steps = ['draft' => 'Draft', 'pending_verification' => 'Verification', 'verified' => 'Verified', 'finalized' => 'Finalized'];
$order = array_keys($steps);
$idx = array_search($st, $order, true);
?>
<div class="page-header">
    <div>
        <h1><?= e($r['report_number']) ?> <?= status_badge($st) ?>
            <?= (int) $r['current_version'] > 1 ? '<span class="badge bg-warning text-dark">Version ' . (int) $r['current_version'] . '</span>' : '' ?>
            <?= $r['delivered_at'] ? '<span class="badge bg-soft-success"><i class="fa-solid fa-paper-plane me-1"></i>Delivered</span>' : '' ?></h1>
        <div class="subtitle"><a href="<?= e(url('/patients/' . $r['patient_id'])) ?>"><strong><?= e($r['patient_name']) ?></strong></a> · <?= e($r['patient_code']) ?> · <?= e($r['patient_age_text']) ?> / <?= e(gender_label($r['patient_gender'])) ?> · <?= e($r['mobile']) ?></div>
        <?php if ($st !== 'cancelled'): ?>
        <div class="status-steps mt-2"><?php foreach ($steps as $k => $label): $i = array_search($k, $order, true); ?>
            <span class="step<?= $idx !== false && $i < $idx ? ' done' : ($k === $st ? ' current' : '') ?>"><?= e($label) ?></span><?php endforeach; ?></div>
        <?php endif; ?>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-start">
        <?php if (can('reports.edit') && in_array($st, ['draft', 'pending_verification'], true) && ($st === 'draft' || can('reports.verify'))): ?>
            <a class="btn btn-primary btn-sm" href="<?= e(url('/reports/' . $r['id'] . '/edit')) ?>"><i class="fa-solid fa-pen-to-square me-1"></i>Enter / edit results</a>
        <?php endif; ?>
        <?php if ($st === 'draft' && can('reports.edit')): ?>
            <form method="post" action="<?= e(url('/reports/' . $r['id'] . '/submit')) ?>" data-confirm="Submit this report for verification?"><?= csrf_field() ?><button class="btn btn-warning btn-sm"><i class="fa-solid fa-paper-plane me-1"></i>Submit for verification</button></form>
        <?php endif; ?>
        <?php if ($st === 'pending_verification' && can('reports.verify')): ?>
            <form method="post" action="<?= e(url('/reports/' . $r['id'] . '/verify')) ?>" data-confirm="Mark this report as verified?"><?= csrf_field() ?><button class="btn btn-info btn-sm"><i class="fa-solid fa-user-check me-1"></i>Verify</button></form>
            <?php if (can('reports.finalize')): ?>
            <form method="post" action="<?= e(url('/reports/' . $r['id'] . '/approve')) ?>" data-confirm="Verify and FINALIZE this report now? Results will be locked and the patient notified."><?= csrf_field() ?><button class="btn btn-success btn-sm"><i class="fa-solid fa-circle-check me-1"></i>Approve &amp; finalize</button></form>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($st === 'verified' && can('reports.finalize')): ?>
            <form method="post" action="<?= e(url('/reports/' . $r['id'] . '/finalize')) ?>" data-confirm="FINALIZE this report? Results will be locked (changes only via audited amendment) and the patient notified."><?= csrf_field() ?><button class="btn btn-success btn-sm"><i class="fa-solid fa-lock me-1"></i>Finalize</button></form>
        <?php endif; ?>
        <?php if (in_array($st, ['pending_verification', 'verified'], true) && can('reports.verify')): ?>
            <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal" type="button"><i class="fa-solid fa-rotate-left me-1"></i>Send back</button>
        <?php endif; ?>
        <?php if ($st !== 'cancelled' && can('reports.print')): ?>
        <div class="btn-group">
            <a class="btn btn-outline-danger btn-sm" target="_blank" href="<?= e(url('/reports/' . $r['id'] . '/pdf')) ?>"><i class="fa-solid fa-file-pdf me-1"></i>PDF</a>
            <button class="btn btn-outline-danger btn-sm dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" type="button" aria-label="More print options"></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" target="_blank" href="<?= e(url('/reports/' . $r['id'] . '/pdf?download=1')) ?>"><i class="fa-solid fa-download fa-fw me-1"></i>Download PDF</a></li>
                <li><a class="dropdown-item" target="_blank" href="<?= e(url('/reports/' . $r['id'] . '/print?autoprint=1')) ?>"><i class="fa-solid fa-print fa-fw me-1"></i>Print (browser)</a></li>
                <li><a class="dropdown-item" target="_blank" href="<?= e(url('/reports/' . $r['id'] . '/pdf?letterhead=1')) ?>"><i class="fa-solid fa-file fa-fw me-1"></i>PDF for pre-printed letterhead</a></li>
                <?php if (count($tests) > 1): ?><li><hr class="dropdown-divider"></li><li class="dropdown-header">Individual test report</li>
                    <?php foreach ($tests as $t): ?><li><a class="dropdown-item" target="_blank" href="<?= e(url('/reports/' . $r['id'] . '/pdf?test=' . $t['id'])) ?>"><?= e($t['test_name']) ?></a></li><?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>
        <div class="dropdown">
            <button class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown" type="button"><i class="fa-solid fa-ellipsis"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="<?= e(url('/reports/' . $r['id'] . '/history')) ?>"><i class="fa-solid fa-clock-rotate-left fa-fw me-1"></i>History &amp; versions</a></li>
                <?php if ($st === 'finalized' && can('reports.print') && !$r['delivered_at']): ?>
                <li><form method="post" action="<?= e(url('/reports/' . $r['id'] . '/deliver')) ?>"><?= csrf_field() ?><button class="dropdown-item"><i class="fa-solid fa-hand-holding-medical fa-fw me-1"></i>Mark as delivered</button></form></li>
                <?php endif; ?>
                <?php if ($st === 'finalized' && can('reports.amend')): ?>
                <li><button class="dropdown-item text-warning" data-bs-toggle="modal" data-bs-target="#amendModal" type="button"><i class="fa-solid fa-code-branch fa-fw me-1"></i>Amend report</button></li>
                <?php endif; ?>
                <?php if ($st !== 'cancelled' && can('reports.cancel')): ?>
                <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#cancelModal" type="button"><i class="fa-solid fa-ban fa-fw me-1"></i>Cancel report</button></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<?php if ($st === 'cancelled'): ?><div class="alert alert-dark"><i class="fa-solid fa-ban me-1"></i>Cancelled on <?= e(fmt_datetime($r['cancelled_at'])) ?>. Reason: <?= e($r['cancel_reason']) ?></div><?php endif; ?>
<?php if ($newLink): ?>
<div class="alert alert-success">
    <div class="fw-semibold mb-1"><i class="fa-solid fa-link me-1"></i>One-time download link (shown only now, expires <?= e(fmt_datetime($newLink['expires_at'])) ?>)</div>
    <div class="input-group input-group-sm"><input class="form-control code" id="newlink" value="<?= e($newLink['url']) ?>" readonly><button class="btn btn-outline-success" type="button" data-copy="#newlink"><i class="fa-regular fa-copy me-1"></i>Copy</button></div>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-xl-8">
        <?php foreach ($tests as $t): ?>
        <div class="test-block">
            <div class="test-head"><div><strong><?= e($t['test_name']) ?></strong> <span class="code small text-muted"><?= e($t['test_code']) ?></span></div>
                <span class="small text-muted"><?= e($t['sample_type']) ?></span></div>
            <div class="table-responsive"><table class="table table-sm result-table mb-0">
                <thead><tr><th>Investigation</th><th>Result</th><th>Unit</th><th>Reference interval</th><th></th></tr></thead><tbody>
                <?php $section = null; foreach ($t['results'] as $res): if ($res['section_heading'] && $res['section_heading'] !== $section): $section = $res['section_heading']; ?>
                    <tr class="section-row"><td colspan="5"><?= e($section) ?></td></tr><?php endif; ?>
                    <tr><td><?= e($res['parameter_name']) ?></td>
                        <td class="<?= $res['flag'] ? 'text-danger fw-bold' : '' ?> text-pre"><?= ($res['value'] === null || $res['value'] === '') ? '<span class="text-muted">-</span>' : e($res['value']) ?></td>
                        <td class="small"><?= unit_html($res['unit']) ?></td><td class="small text-muted"><?= e($res['reference_text']) ?></td><td><?= flag_badge($res['flag']) ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
            <?php if ($t['remarks'] || $t['interpretation']): ?>
            <div class="p-3 pt-2 small"><?php if ($t['remarks']): ?><div><strong>Remarks:</strong> <span class="text-pre"><?= e($t['remarks']) ?></span></div><?php endif; ?>
                <?php if ($t['interpretation']): ?><div><strong>Interpretation:</strong> <span class="text-pre"><?= e($t['interpretation']) ?></span></div><?php endif; ?></div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if ($r['clinical_notes'] || $r['interpretation'] || $r['remarks']): ?>
        <div class="card mb-3"><div class="card-body small">
            <?php if ($r['clinical_notes']): ?><div class="mb-1"><strong>Clinical notes:</strong> <span class="text-pre"><?= e($r['clinical_notes']) ?></span></div><?php endif; ?>
            <?php if ($r['interpretation']): ?><div class="mb-1"><strong>Interpretation:</strong> <span class="text-pre"><?= e($r['interpretation']) ?></span></div><?php endif; ?>
            <?php if ($r['remarks']): ?><div><strong>Remarks:</strong> <span class="text-pre"><?= e($r['remarks']) ?></span></div><?php endif; ?>
        </div></div>
        <?php endif; ?>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3"><div class="card-header">Report information</div><div class="card-body">
            <dl class="dl-grid small">
                <dt>Referred by</dt><dd><?= e($r['doctor_name'] ?? 'Self') ?></dd>
                <dt>Created</dt><dd><?= e(fmt_datetime($r['created_at'])) ?> · <?= e($r['creator_name'] ?? '') ?></dd>
                <dt>Collected</dt><dd><?= e(fmt_datetime($r['sample_collected_at'])) ?: '-' ?></dd>
                <dt>Received</dt><dd><?= e(fmt_datetime($r['sample_received_at'])) ?: '-' ?></dd>
                <dt>Technician</dt><dd><?= e($r['technician_name'] ?? '-') ?></dd>
                <dt>Submitted</dt><dd><?= e(fmt_datetime($r['submitted_at'])) ?: '-' ?></dd>
                <dt>Verified</dt><dd><?= $r['verified_at'] ? e(fmt_datetime($r['verified_at'])) . ' · ' . e($r['verifier_name']) : '-' ?></dd>
                <dt>Finalized</dt><dd><?= $r['finalized_at'] ? e(fmt_datetime($r['finalized_at'])) . ' · ' . e($r['finalizer_name']) : '-' ?></dd>
                <dt>Delivered</dt><dd><?= e(fmt_datetime($r['delivered_at'])) ?: '-' ?></dd>
                <?php if ($r['invoice_id'] && can('billing.view')): ?><dt>Invoice</dt><dd><a href="<?= e(url('/invoices/' . $r['invoice_id'])) ?>"><?= e($r['invoice_number']) ?></a> <?= status_badge($r['invoice_status']) ?></dd><?php endif; ?>
            </dl>
        </div></div>

        <?php if ($st === 'finalized' && can('reports.notify')): ?>
        <div class="card mb-3"><div class="card-header">Share with patient</div><div class="card-body">
            <form method="post" action="<?= e(url('/reports/' . $r['id'] . '/notify')) ?>" class="mb-3" data-confirm="Send the report-ready notification with a secure one-time link?"><?= csrf_field() ?>
                <?php if ($channels): ?>
                    <?php foreach ($channels as $k => $l): ?><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="channels[]" value="<?= e($k) ?>" id="ch-<?= e($k) ?>" checked><label class="form-check-label" for="ch-<?= e($k) ?>"><?= e($l) ?></label></div><?php endforeach; ?>
                    <button class="btn btn-success btn-sm w-100 mt-2"><i class="fa-solid fa-paper-plane me-1"></i>Send / resend notification</button>
                <?php else: ?>
                    <div class="small text-muted">No notification channel is enabled. Configure WhatsApp, SMS or Email in Settings.</div>
                <?php endif; ?>
            </form>
            <form method="post" action="<?= e(url('/reports/' . $r['id'] . '/link')) ?>" class="d-flex gap-2"><?= csrf_field() ?>
                <select class="form-select form-select-sm" name="hours" aria-label="Link validity"><option value="24">Valid 24 hours</option><option value="72" selected>Valid 3 days</option><option value="168">Valid 7 days</option></select>
                <button class="btn btn-outline-primary btn-sm text-nowrap"><i class="fa-solid fa-link me-1"></i>Create link</button>
            </form>
        </div></div>
        <?php endif; ?>

        <div class="card mb-3"><div class="card-header d-flex justify-content-between"><span>Samples</span><?php if (can('samples.view')): ?><a class="small" href="<?= e(url('/samples?q=' . urlencode($r['report_number']) . '&status=all')) ?>">Manage</a><?php endif; ?></div>
            <ul class="list-group list-group-flush small">
            <?php foreach ($samples as $s): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div><span class="code"><?= e($s['sample_code']) ?></span> · <?= e($s['sample_type']) ?><div class="text-muted"><?= e($s['container_type']) ?></div></div>
                    <div class="text-end"><?= status_badge($s['status']) ?><?php if ($s['rejection_reason']): ?><div class="text-danger"><?= e($s['rejection_reason']) ?></div><?php endif; ?></div>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>

        <?php if ($versions): ?>
        <div class="card mb-3"><div class="card-header">Finalized versions</div>
            <ul class="list-group list-group-flush small">
            <?php foreach ($versions as $v): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div><strong>v<?= (int) $v['version_no'] ?></strong> · <?= e(fmt_datetime($v['finalized_at'])) ?> · <?= e($v['finalized_by_name']) ?>
                        <?php if ($v['superseded_at']): ?><span class="badge bg-secondary">Superseded</span><?php else: ?><span class="badge bg-success">Current</span><?php endif; ?>
                        <?php if ($v['change_reason']): ?><div class="text-muted">Reason: <?= e($v['change_reason']) ?></div><?php endif; ?></div>
                    <?php if (can('reports.print')): ?><a class="btn btn-sm btn-light" target="_blank" href="<?= e(url('/reports/' . $r['id'] . '/versions/' . $v['id'] . '/pdf')) ?>"><i class="fa-solid fa-file-pdf text-danger"></i></a><?php endif; ?>
                </li>
            <?php endforeach; ?>
            </ul></div>
        <?php endif; ?>

        <?php if ($notifications): ?>
        <div class="card mb-3"><div class="card-header">Notifications</div>
            <ul class="list-group list-group-flush small">
            <?php foreach ($notifications as $n): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div><a href="<?= e(url('/notifications/' . $n['id'])) ?>"><?= e(ucfirst($n['channel'])) ?></a> · <?= e(fmt_datetime($n['created_at'])) ?><?php if ($n['last_error']): ?><div class="text-danger text-truncate" style="max-width: 220px" title="<?= e($n['last_error']) ?>"><?= e($n['last_error']) ?></div><?php endif; ?></div>
                    <div class="text-nowrap"><?= status_badge($n['status']) ?>
                        <?php if ($n['status'] === 'failed' && can('reports.notify|notifications.manage')): ?>
                            <form class="d-inline" method="post" action="<?= e(url('/notifications/' . $n['id'] . '/retry')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-link p-0 ms-1" title="Retry"><i class="fa-solid fa-rotate-right"></i></button></form>
                        <?php endif; ?></div>
                </li>
            <?php endforeach; ?>
            </ul></div>
        <?php endif; ?>
    </div>
</div>

<?php
$modal = function (string $id, string $action, string $title, string $label, string $btn, string $btnClass, string $help = '') { ?>
<div class="modal fade reason-modal" id="<?= e($id) ?>" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
    <form method="post" action="<?= e($action) ?>"><?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title"><?= e($title) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><?php if ($help): ?><p class="small text-muted"><?= e($help) ?></p><?php endif; ?>
            <label class="form-label"><?= e($label) ?> *</label><textarea class="form-control" name="reason" rows="3" required minlength="3" maxlength="500"></textarea></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button><button class="btn <?= e($btnClass) ?>" type="submit"><?= e($btn) ?></button></div>
    </form>
</div></div></div>
<?php };
$modal('rejectModal', url('/reports/' . $r['id'] . '/reject'), 'Send back for correction', 'Reason / correction needed', 'Send back to draft', 'btn-warning');
$modal('amendModal', url('/reports/' . $r['id'] . '/amend'), 'Amend finalized report', 'Reason for amendment', 'Start amendment', 'btn-warning',
    'The current finalized version (v' . (int) $r['current_version'] . ') and its PDF are preserved permanently. A new version is opened for correction and must be verified and finalized again. The patient\'s existing download links are revoked.');
$modal('cancelModal', url('/reports/' . $r['id'] . '/cancel'), 'Cancel report', 'Cancellation reason', 'Cancel report', 'btn-danger', 'Cancelled reports remain in the audit history but can no longer be printed or downloaded by the patient.');
?>
