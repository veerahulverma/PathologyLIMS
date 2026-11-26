<div class="page-header">
    <div><h1>Invoices</h1><div class="subtitle">Billing, payments and dues</div></div>
    <?php if (can('billing.create')): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/invoices/create')) ?>"><i class="fa-solid fa-plus me-1"></i>New invoice</a><?php endif; ?>
</div>
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="stat-value"><?= e(money($sum['total'])) ?></div><div class="stat-label">Billed (filtered)</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="stat-value text-success"><?= e(money($sum['paid'])) ?></div><div class="stat-label">Collected (net of refunds)</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="stat-value text-danger"><?= e(money($sum['due'])) ?></div><div class="stat-label">Outstanding</div></div></div></div>
</div>
<div class="card">
    <div class="card-body border-bottom filter-bar"><form class="row g-2" method="get">
        <div class="col-md-4"><input class="form-control" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Invoice no., patient, mobile"></div>
        <div class="col-md-2"><select class="form-select" name="status"><option value="">All statuses</option>
            <?php foreach (['unpaid' => 'Unpaid', 'partial' => 'Partially paid', 'paid' => 'Paid', 'refunded' => 'Refunded', 'cancelled' => 'Cancelled'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($k, $_GET['status'] ?? '') ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="col-6 col-md-2"><input class="form-control" type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>"></div>
        <div class="col-6 col-md-2"><input class="form-control" type="date" name="to" value="<?= e($_GET['to'] ?? '') ?>"></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100"><i class="fa-solid fa-filter"></i></button></div>
    </form></div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Invoice</th><th>Date</th><th>Patient</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Due</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($p->items as $i): ?>
            <tr><td><a class="fw-semibold" href="<?= e(url('/invoices/' . $i['id'])) ?>"><?= e($i['invoice_number']) ?></a></td><td class="small"><?= e(fmt_datetime($i['invoice_date'])) ?></td>
                <td><?= e($i['patient_name']) ?><div class="small text-muted"><?= e($i['patient_code']) ?></div></td>
                <td class="text-end"><?= e(money($i['total'])) ?></td><td class="text-end"><?= e(money((float) $i['paid_amount'] - (float) $i['refunded_amount'])) ?></td>
                <td class="text-end <?= (float) $i['due_amount'] > 0 ? 'text-danger fw-semibold' : '' ?>"><?= e(money($i['due_amount'])) ?></td><td><?= status_badge($i['status']) ?></td>
                <td class="text-end text-nowrap"><a class="btn btn-sm btn-light" target="_blank" href="<?= e(url('/invoices/' . $i['id'] . '/pdf')) ?>"><i class="fa-solid fa-file-pdf text-danger"></i></a></td></tr>
        <?php endforeach; ?>
        <?php if (!$p->items): ?><tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-file-invoice"></i>No invoices</div></td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <div class="card-footer bg-white"><?= $p->links($_GET) ?></div>
</div>
