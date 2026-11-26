<?php
$pt = $patient;
$age = \App\Services\ReferenceRangeService::ageText($pt['dob'], (int) $pt['age_years'], (int) $pt['age_months'], (int) $pt['age_days']);
?>
<div class="page-header">
    <div>
        <h1><?= e(trim(($pt['title'] ? $pt['title'] . ' ' : '') . $pt['name'])) ?>
            <?php if ($pt['anonymized_at']): ?><span class="badge bg-dark">Anonymized</span><?php elseif ($pt['archived_at']): ?><span class="badge bg-secondary">Archived</span><?php endif; ?></h1>
        <div class="subtitle"><span class="code"><?= e($pt['patient_code']) ?></span> · <?= e($age) ?> · <?= e(gender_label($pt['gender'])) ?></div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (can('reports.create') && !$pt['archived_at']): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/reports/create?patient_id=' . $pt['id'])) ?>"><i class="fa-solid fa-file-circle-plus me-1"></i>New report</a><?php endif; ?>
        <?php if (can('billing.create') && !$pt['archived_at']): ?><a class="btn btn-outline-primary btn-sm" href="<?= e(url('/invoices/create?patient_id=' . $pt['id'])) ?>"><i class="fa-solid fa-file-invoice me-1"></i>New invoice</a><?php endif; ?>
        <?php if (can('patients.edit') && !$pt['anonymized_at']): ?><a class="btn btn-light btn-sm" href="<?= e(url('/patients/' . $pt['id'] . '/edit')) ?>"><i class="fa-solid fa-pen me-1"></i>Edit</a><?php endif; ?>
        <a class="btn btn-light btn-sm" href="<?= e(url('/patients/' . $pt['id'] . '/print')) ?>" target="_blank"><i class="fa-solid fa-print me-1"></i>Print</a>
        <?php if (can('patients.delete')): ?>
        <div class="dropdown">
            <button class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown" type="button"><i class="fa-solid fa-ellipsis"></i></button>
            <div class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item" href="<?= e(url('/patients/' . $pt['id'] . '/export')) ?>"><i class="fa-solid fa-file-export fa-fw me-1"></i>Export personal data (DPDP)</a>
                <?php if (!$pt['archived_at']): ?>
                <form method="post" action="<?= e(url('/patients/' . $pt['id'] . '/archive')) ?>" data-confirm="Archive this patient? Records are kept but hidden from active lists and portal access is disabled."><?= csrf_field() ?><button class="dropdown-item"><i class="fa-solid fa-box-archive fa-fw me-1"></i>Archive</button></form>
                <?php elseif (!$pt['anonymized_at']): ?>
                <form method="post" action="<?= e(url('/patients/' . $pt['id'] . '/restore')) ?>"><?= csrf_field() ?><button class="dropdown-item"><i class="fa-solid fa-box-open fa-fw me-1"></i>Restore</button></form>
                <?php endif; ?>
                <?php if (\App\Core\Auth::isSuperAdmin() && !$pt['anonymized_at']): ?>
                <button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#anonModal" type="button"><i class="fa-solid fa-user-secret fa-fw me-1"></i>Anonymize (erasure request)</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($newPassword): ?>
<div class="alert alert-warning">
    <strong>Temporary portal password:</strong> <span class="code fs-6" id="newpw"><?= e($newPassword) ?></span>
    <button class="btn btn-sm btn-outline-dark ms-2" type="button" data-copy="#newpw"><i class="fa-regular fa-copy"></i></button>
    <div class="small mt-1">Shown only once. Patient logs in at <strong><?= e(url('/portal')) ?></strong> with mobile number or Patient ID <?= e($pt['patient_code']) ?>.</div>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-header">Patient details</div><div class="card-body">
            <dl class="dl-grid">
                <dt>Mobile</dt><dd><?= e($pt['mobile']) ?></dd>
                <dt>WhatsApp</dt><dd><?= e($pt['whatsapp']) ?></dd>
                <dt>Email</dt><dd><?= e($pt['email']) ?: '-' ?></dd>
                <dt>DOB</dt><dd><?= e(fmt_date($pt['dob'])) ?: '-' ?></dd>
                <dt>Address</dt><dd><?= e(trim($pt['address'] . ' ' . $pt['city'])) ?: '-' ?></dd>
                <dt>Referred by</dt><dd><?= e($pt['doctor_name'] ?? 'Self') ?></dd>
                <dt>Registered</dt><dd><?= e(fmt_datetime($pt['registered_at'])) ?><div class="small text-muted">by <?= e($pt['created_by_name'] ?? '-') ?></div></dd>
                <dt>Consent</dt><dd><?= $pt['consent_given'] ? '<span class="badge bg-success">Given</span> <span class="small text-muted">' . e(fmt_datetime($pt['consent_at'])) . ' (' . e($pt['consent_version']) . ')</span>' : '<span class="badge bg-danger">Not recorded</span>' ?></dd>
                <dt>Notifications</dt><dd class="small"><?= $pt['notify_whatsapp'] ? 'WhatsApp ' : '' ?><?= $pt['notify_sms'] ? 'SMS ' : '' ?><?= $pt['notify_email'] ? 'Email' : '' ?></dd>
            </dl>
            <?php if ($pt['medical_history']): ?><hr><div class="small fw-semibold">Medical history</div><div class="small text-pre"><?= e($pt['medical_history']) ?></div><?php endif; ?>
        </div></div>

        <?php if (can('patients.portal') && !$pt['archived_at']): ?>
        <div class="card"><div class="card-header">Patient portal access</div><div class="card-body">
            <?php if ($portal && (int) $portal['is_active']): ?>
                <p class="small mb-2"><span class="badge bg-success">Enabled</span> Last login: <?= e(fmt_datetime($portal['last_login_at'])) ?: 'never' ?></p>
            <?php else: ?>
                <p class="small mb-2"><span class="badge bg-secondary">Not enabled</span></p>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/patients/' . $pt['id'] . '/portal')) ?>" class="mb-2" data-confirm="<?= $portal ? 'Reset the portal password for this patient?' : 'Enable portal access for this patient?' ?>">
                <?= csrf_field() ?>
                <div class="input-group input-group-sm">
                    <input class="form-control" type="text" name="password" placeholder="Leave blank to auto-generate" autocomplete="off">
                    <button class="btn btn-outline-primary" type="submit"><?= $portal ? 'Reset password' : 'Enable access' ?></button>
                </div>
            </form>
            <?php if ($portal && (int) $portal['is_active']): ?>
                <form method="post" action="<?= e(url('/patients/' . $pt['id'] . '/portal/disable')) ?>" data-confirm="Disable portal access?"><?= csrf_field() ?>
                    <button class="btn btn-sm btn-link text-danger p-0">Disable portal access</button></form>
            <?php endif; ?>
        </div></div>
        <?php endif; ?>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-header">Reports (<?= count($reports) ?>)</div>
            <div class="table-responsive"><table class="table table-hover table-sm">
                <thead><tr><th>Report</th><th>Tests</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>
                <?php foreach ($reports as $r): ?>
                    <tr><td><a href="<?= e(url('/reports/' . $r['id'])) ?>"><?= e($r['report_number']) ?></a><?= (int) $r['current_version'] > 1 ? ' <span class="badge bg-warning text-dark">v' . (int) $r['current_version'] . '</span>' : '' ?></td>
                        <td class="small"><?= e($r['tests']) ?></td><td><?= status_badge($r['status']) ?></td><td class="small text-muted"><?= e(fmt_date($r['created_at'])) ?></td>
                        <td class="text-end"><?php if (can('reports.print') && $r['status'] !== 'cancelled'): ?><a class="btn btn-sm btn-light" target="_blank" href="<?= e(url('/reports/' . $r['id'] . '/pdf')) ?>" title="PDF"><i class="fa-solid fa-file-pdf text-danger"></i></a><?php endif; ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$reports): ?><tr><td colspan="5" class="text-muted text-center py-3">No reports yet</td></tr><?php endif; ?>
                </tbody></table></div></div>

        <?php if ($invoices): ?>
        <div class="card mb-3"><div class="card-header">Invoices</div>
            <div class="table-responsive"><table class="table table-sm table-hover">
                <thead><tr><th>Invoice</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Due</th><th>Status</th></tr></thead><tbody>
                <?php foreach ($invoices as $i): ?>
                    <tr><td><a href="<?= e(url('/invoices/' . $i['id'])) ?>"><?= e($i['invoice_number']) ?></a></td><td class="small"><?= e(fmt_date($i['invoice_date'])) ?></td>
                        <td class="text-end"><?= e(money($i['total'])) ?></td><td class="text-end"><?= e(money($i['due_amount'])) ?></td><td><?= status_badge($i['status']) ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div></div>
        <?php endif; ?>

        <?php if ($history): ?>
        <div class="card"><div class="card-header">Result history (finalized reports)</div>
            <div class="table-responsive"><table class="table table-sm">
                <thead><tr><th>Parameter</th><th>Results over time</th></tr></thead><tbody>
                <?php foreach ($history as $key => $rows): [$code, $name] = explode('|', $key, 2); ?>
                    <tr><td class="small"><strong><?= e($name) ?></strong><div class="text-muted"><?= e($rows[0]['unit']) ?></div></td>
                        <td class="small"><?php foreach ($rows as $row): ?><span class="me-3 text-nowrap"><?= e(fmt_date($row['finalized_at'])) ?>: <strong class="<?= $row['flag'] ? 'text-danger' : '' ?>"><?= e($row['value']) ?></strong><?= $row['flag'] ? ' ' . e($row['flag']) : '' ?></span><?php endforeach; ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div></div>
        <?php endif; ?>
    </div>
</div>

<?php if (\App\Core\Auth::isSuperAdmin() && !$pt['anonymized_at']): ?>
<div class="modal fade reason-modal" id="anonModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
    <form method="post" action="<?= e(url('/patients/' . $pt['id'] . '/anonymize')) ?>"><?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title text-danger">Anonymize patient</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <p class="small">This permanently removes the patient's name, contact details, address and history (DPDP Act right to erasure), deletes their portal account and anonymizes report headers. Anonymous result statistics are kept. <strong>This cannot be undone.</strong> Make sure statutory medical-record retention obligations allow erasure.</p>
            <label class="form-label">Type <strong>ANONYMIZE</strong> to confirm</label><input class="form-control" name="confirm" required autocomplete="off">
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" type="submit">Anonymize</button></div>
    </form>
</div></div></div>
<?php endif; ?>
