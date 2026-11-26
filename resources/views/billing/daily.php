<div class="page-header">
    <div><h1>Daily Collection</h1><div class="subtitle"><?= e(fmt_date($date)) ?></div></div>
    <form class="d-flex gap-2" method="get"><input class="form-control form-control-sm" type="date" name="date" value="<?= e($date) ?>" data-autosubmit>
        <button class="btn btn-sm btn-light" type="button" data-action="print"><i class="fa-solid fa-print"></i></button></form>
</div>
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-value"><?= e(money($data['billed'])) ?></div><div class="stat-label">Billed today</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-value text-success"><?= e(money($data['collected'])) ?></div><div class="stat-label">Collected</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-value text-warning"><?= e(money($data['refunded'])) ?></div><div class="stat-label">Refunded</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body"><div class="stat-value text-primary"><?= e(money($data['net'])) ?></div><div class="stat-label">Net collection</div></div></div></div>
</div>
<div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header">By payment method</div><table class="table table-sm mb-0">
        <thead><tr><th>Method</th><th class="text-end">Collected</th><th class="text-end">Refunded</th><th class="text-end">Net</th></tr></thead><tbody>
        <?php foreach ($data['by_method'] as $m => $v): ?><tr><td><?= e($methods[$m]) ?></td><td class="text-end"><?= e(money($v['payment'], false)) ?></td><td class="text-end"><?= e(money($v['refund'], false)) ?></td><td class="text-end fw-semibold"><?= e(money($v['payment'] - $v['refund'], false)) ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div>
    <div class="col-lg-8"><div class="card"><div class="card-header">Transactions</div><div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Time</th><th>Receipt</th><th>Invoice</th><th>Patient</th><th>Type</th><th>Method</th><th class="text-end">Amount</th><th>By</th></tr></thead><tbody>
        <?php foreach ($data['rows'] as $r): ?><tr><td class="small"><?= e(date('H:i', strtotime($r['paid_at']))) ?></td><td class="code small"><?= e($r['receipt_number']) ?></td>
            <td><a href="<?= e(url('/invoices/' . $r['invoice_id'])) ?>"><?= e($r['invoice_number']) ?></a></td><td><?= e($r['patient_name']) ?></td>
            <td><?= $r['type'] === 'refund' ? '<span class="badge bg-warning text-dark">Refund</span>' : 'Payment' ?></td><td><?= e($methods[$r['method']] ?? $r['method']) ?></td>
            <td class="text-end"><?= e(money($r['amount'])) ?></td><td class="small"><?= e($r['received_by_name']) ?></td></tr><?php endforeach; ?>
        <?php if (!$data['rows']): ?><tr><td colspan="8" class="text-center text-muted py-3">No transactions on this date</td></tr><?php endif; ?>
        </tbody></table></div></div></div>
</div>
