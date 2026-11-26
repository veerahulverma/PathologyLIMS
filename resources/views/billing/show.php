<?php $i = $invoice; $refundable = round((float) $i['paid_amount'] - (float) $i['refunded_amount'], 2); $lastReceipt = \App\Core\Session::get('_receipt_id'); \App\Core\Session::forget('_receipt_id'); ?>
<div class="page-header">
    <div><h1><?= e($i['invoice_number']) ?> <?= status_badge($i['status']) ?></h1>
        <div class="subtitle"><a href="<?= e(url('/patients/' . $i['patient_id'])) ?>"><?= e($i['patient_name']) ?></a> · <?= e($i['patient_code']) ?> · <?= e(fmt_datetime($i['invoice_date'])) ?>
            <?php if ($i['report_number']): ?> · Report <a href="<?= e(url('/reports/' . $i['report_id'])) ?>"><?= e($i['report_number']) ?></a><?php endif; ?></div></div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-danger btn-sm" target="_blank" href="<?= e(url('/invoices/' . $i['id'] . '/pdf')) ?>"><i class="fa-solid fa-file-pdf me-1"></i>PDF</a>
        <a class="btn btn-light btn-sm" target="_blank" href="<?= e(url('/invoices/' . $i['id'] . '/print?autoprint=1')) ?>"><i class="fa-solid fa-print me-1"></i>Print</a>
        <?php if ($lastReceipt): ?><a class="btn btn-success btn-sm" target="_blank" href="<?= e(url('/invoices/' . $i['id'] . '/receipts/' . (int) $lastReceipt . '?autoprint=1')) ?>"><i class="fa-solid fa-receipt me-1"></i>Print receipt</a><?php endif; ?>
    </div>
</div>
<?php if ($i['status'] === 'cancelled'): ?><div class="alert alert-dark">Cancelled <?= e(fmt_datetime($i['cancelled_at'])) ?> - <?= e($i['cancel_reason']) ?></div><?php endif; ?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3"><div class="table-responsive"><table class="table">
            <thead><tr><th>#</th><th>Description</th><th class="text-end">Amount</th></tr></thead><tbody>
            <?php foreach ($items as $n => $it): ?><tr><td><?= $n + 1 ?></td><td><?= e($it['description']) ?></td><td class="text-end"><?= e(money($it['amount'])) ?></td></tr><?php endforeach; ?>
            </tbody>
            <tfoot class="table-light">
                <tr><td></td><th class="text-end">Subtotal</th><td class="text-end"><?= e(money($i['subtotal'])) ?></td></tr>
                <?php if ((float) $i['discount_amount'] > 0): ?><tr><td></td><th class="text-end">Discount<?= $i['discount_type'] === 'percent' ? ' (' . e($i['discount_value']) . '%)' : '' ?></th><td class="text-end">- <?= e(money($i['discount_amount'])) ?></td></tr><?php endif; ?>
                <?php if ((float) $i['tax_amount'] > 0): ?><tr><td></td><th class="text-end"><?= e((string) setting('tax_label', 'Tax')) ?> (<?= e($i['tax_rate']) ?>%)</th><td class="text-end"><?= e(money($i['tax_amount'])) ?></td></tr><?php endif; ?>
                <tr><td></td><th class="text-end fs-6">Total</th><td class="text-end fw-bold fs-6"><?= e(money($i['total'])) ?></td></tr>
                <tr><td></td><th class="text-end">Paid</th><td class="text-end text-success"><?= e(money($i['paid_amount'])) ?></td></tr>
                <?php if ((float) $i['refunded_amount'] > 0): ?><tr><td></td><th class="text-end">Refunded</th><td class="text-end text-warning">- <?= e(money($i['refunded_amount'])) ?></td></tr><?php endif; ?>
                <tr><td></td><th class="text-end">Due</th><td class="text-end fw-bold <?= (float) $i['due_amount'] > 0 ? 'text-danger' : '' ?>"><?= e(money($i['due_amount'])) ?></td></tr>
            </tfoot>
        </table></div></div>
        <div class="card"><div class="card-header">Payments &amp; refunds</div><div class="table-responsive"><table class="table table-sm">
            <thead><tr><th>Receipt</th><th>Date</th><th>Type</th><th>Method</th><th>Ref.</th><th class="text-end">Amount</th><th>By</th><th></th></tr></thead><tbody>
            <?php foreach ($payments as $pm): ?>
                <tr><td class="code small"><?= e($pm['receipt_number']) ?></td><td class="small"><?= e(fmt_datetime($pm['paid_at'])) ?></td>
                    <td><?= $pm['type'] === 'refund' ? '<span class="badge bg-warning text-dark">Refund</span>' : '<span class="badge bg-success">Payment</span>' ?></td>
                    <td><?= e($methods[$pm['method']] ?? $pm['method']) ?></td><td class="small"><?= e($pm['reference_no'] ?: $pm['notes']) ?></td>
                    <td class="text-end"><?= e(money($pm['amount'])) ?></td><td class="small"><?= e($pm['received_by_name']) ?></td>
                    <td><a class="btn btn-sm btn-light" target="_blank" href="<?= e(url('/invoices/' . $i['id'] . '/receipts/' . $pm['id'] . '?autoprint=1')) ?>" title="Receipt"><i class="fa-solid fa-receipt"></i></a></td></tr>
            <?php endforeach; ?>
            <?php if (!$payments): ?><tr><td colspan="8" class="text-center text-muted py-3">No payments recorded</td></tr><?php endif; ?>
            </tbody></table></div></div>
    </div>
    <div class="col-lg-5">
        <?php if (can('billing.payment') && in_array($i['status'], ['unpaid', 'partial'], true)): ?>
        <div class="card mb-3"><div class="card-header">Record payment</div><div class="card-body">
            <form method="post" action="<?= e(url('/invoices/' . $i['id'] . '/payments')) ?>"><?= csrf_field() ?>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label small">Amount</label><input class="form-control" type="number" step="0.01" min="0.01" max="<?= e($i['due_amount']) ?>" name="amount" value="<?= e($i['due_amount']) ?>" required></div>
                    <div class="col-6"><label class="form-label small">Method</label><select class="form-select" name="method"><?php foreach ($methods as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
                    <div class="col-12"><input class="form-control" name="reference_no" placeholder="UPI / card / bank reference (optional)"></div>
                    <div class="col-12"><input class="form-control" name="notes" placeholder="Notes (optional)"></div>
                </div>
                <button class="btn btn-success w-100 mt-2"><i class="fa-solid fa-indian-rupee-sign me-1"></i>Record payment</button>
            </form>
        </div></div>
        <?php endif; ?>
        <?php if (can('billing.refund') && $refundable > 0): ?>
        <div class="card mb-3"><div class="card-header">Refund</div><div class="card-body">
            <form method="post" action="<?= e(url('/invoices/' . $i['id'] . '/refunds')) ?>" data-confirm="Record this refund? This will be included in the collection report."><?= csrf_field() ?>
                <div class="row g-2">
                    <div class="col-6"><input class="form-control" type="number" step="0.01" min="0.01" max="<?= e($refundable) ?>" name="amount" placeholder="Amount (max <?= e(money($refundable, false)) ?>)" required></div>
                    <div class="col-6"><select class="form-select" name="method"><?php foreach ($methods as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
                    <div class="col-12"><input class="form-control" name="reason" placeholder="Reason for refund *" required></div>
                </div>
                <button class="btn btn-warning w-100 mt-2">Record refund</button>
            </form>
        </div></div>
        <?php endif; ?>
        <?php if (can('billing.refund') && $i['status'] !== 'cancelled' && $refundable <= 0): ?>
        <div class="card"><div class="card-header">Cancel invoice</div><div class="card-body">
            <form method="post" action="<?= e(url('/invoices/' . $i['id'] . '/cancel')) ?>" data-confirm="Cancel this invoice? This cannot be undone."><?= csrf_field() ?>
                <input class="form-control mb-2" name="reason" placeholder="Cancellation reason *" required>
                <button class="btn btn-outline-danger w-100">Cancel invoice</button></form>
        </div></div>
        <?php endif; ?>
        <?php if ($i['notes']): ?><div class="card mt-3"><div class="card-body small"><strong>Notes:</strong> <?= e($i['notes']) ?></div></div><?php endif; ?>
    </div>
</div>
