<?php $statuses = ['' => 'All statuses', 'pending' => 'Pending (all)', 'draft' => 'Draft', 'pending_verification' => 'Pending verification', 'verified' => 'Verified',
    'finalized' => 'Finalized', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled']; ?>
<div class="page-header">
    <div><h1>Reports</h1><div class="subtitle">Search, filter and manage pathology reports</div></div>
    <?php if (can('reports.create')): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/reports/create')) ?>"><i class="fa-solid fa-circle-plus me-1"></i>New registration</a><?php endif; ?>
</div>
<div class="card">
    <div class="card-body border-bottom filter-bar">
        <form class="row g-2" method="get">
            <div class="col-md-3"><input class="form-control" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Report no., patient, mobile, patient ID"></div>
            <div class="col-6 col-md-2"><select class="form-select" name="status"><?php foreach ($statuses as $k => $l): ?><option value="<?= e($k) ?>"<?= selected($k, $_GET['status'] ?? '') ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="col-6 col-md-2"><select class="form-select" name="test_id"><option value="">All tests</option><?php foreach ($tests as $t): ?><option value="<?= (int) $t['id'] ?>"<?= selected($t['id'], $_GET['test_id'] ?? '') ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-6 col-md-2"><input class="form-control" type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>" title="From date"></div>
            <div class="col-6 col-md-2"><input class="form-control" type="date" name="to" value="<?= e($_GET['to'] ?? '') ?>" title="To date"></div>
            <div class="col-md-1"><button class="btn btn-outline-primary w-100" title="Filter"><i class="fa-solid fa-filter"></i></button></div>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Report no.</th><th>Patient</th><th>Tests</th><th>Referred by</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($p->items as $r): ?>
            <tr>
                <td><a class="fw-semibold" href="<?= e(url('/reports/' . $r['id'])) ?>"><?= e($r['report_number']) ?></a>
                    <?= (int) $r['current_version'] > 1 ? '<span class="badge bg-warning text-dark ms-1" title="Amended">v' . (int) $r['current_version'] . '</span>' : '' ?></td>
                <td><?= e($r['patient_name']) ?><div class="small text-muted"><?= e($r['patient_code']) ?> · <?= e($r['patient_age_text']) ?>/<?= e(strtoupper(substr($r['patient_gender'], 0, 1))) ?> · <?= e($r['mobile']) ?></div></td>
                <td class="small"><?= e($r['tests']) ?></td>
                <td class="small"><?= e($r['doctor_name'] ?? 'Self') ?></td>
                <td><?= status_badge($r['status']) ?><?= $r['delivered_at'] ? ' <span class="badge bg-soft-success" title="Delivered ' . e(fmt_datetime($r['delivered_at'])) . '"><i class="fa-solid fa-paper-plane"></i></span>' : '' ?></td>
                <td class="small text-muted"><?= e(fmt_datetime($r['created_at'])) ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-light" href="<?= e(url('/reports/' . $r['id'])) ?>" title="View"><i class="fa-solid fa-eye"></i></a>
                    <?php if (can('reports.edit') && in_array($r['status'], ['draft', 'pending_verification'], true)): ?>
                        <a class="btn btn-sm btn-primary" href="<?= e(url('/reports/' . $r['id'] . '/edit')) ?>" title="Enter results"><i class="fa-solid fa-pen-to-square"></i></a>
                    <?php endif; ?>
                    <?php if (can('reports.print') && $r['status'] !== 'cancelled'): ?>
                        <a class="btn btn-sm btn-light" href="<?= e(url('/reports/' . $r['id'] . '/pdf')) ?>" target="_blank" title="PDF"><i class="fa-solid fa-file-pdf text-danger"></i></a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$p->items): ?><tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-file-medical"></i>No reports match your filters</div></td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <div class="card-footer bg-white"><?= $p->links($_GET) ?></div>
</div>
