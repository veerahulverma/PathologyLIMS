<?php
/** Payment / refund receipt. Vars: $invoice, $payment, $lab, $logo, $layout */
$i = $invoice;
$p = $payment;
$methods = \App\Services\BillingService::METHODS;
$isRefund = ($p['type'] ?? '') === 'refund';
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title><?= $isRefund ? 'Refund' : 'Payment' ?> receipt <?= e($p['receipt_number'] ?? '') ?></title>
<style>
    @page { margin: 10mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #1f2933; margin: 0; }
    .sheet { max-width: 148mm; margin: 0 auto; border: 1px solid #ccd5df; padding: 8mm; }
    h2 { margin: 0; font-size: 14pt; } .muted { color: #667; font-size: 8.5pt; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; } td { padding: 5px 4px; border-bottom: 0.5px solid #e1e6ec; }
    .amount { font-size: 16pt; font-weight: bold; text-align: center; margin: 12px 0; padding: 8px; background: #f3f7fb; }
    @media screen { body { background: #e9edf2; padding-top: 10mm; } .sheet { background: #fff; } }
</style></head>
<body><div class="sheet">
    <div style="text-align: center;">
        <?php if ($logo): ?><img src="<?= $logo ?>" style="max-height: 14mm;" alt="logo"><br><?php endif; ?>
        <h2><?= e($lab['lab_name']) ?></h2><div class="muted"><?= e($lab['lab_address']) ?> · <?= e($lab['lab_phone']) ?></div>
        <div style="margin-top: 8px; font-weight: bold; letter-spacing: 1px;"><?= $isRefund ? 'REFUND RECEIPT' : 'PAYMENT RECEIPT' ?></div>
    </div>
    <?php if ($p): ?>
    <table>
        <tr><td class="muted">Receipt no.</td><td><strong><?= e($p['receipt_number']) ?></strong></td></tr>
        <tr><td class="muted">Date</td><td><?= e(fmt_datetime($p['paid_at'])) ?></td></tr>
        <tr><td class="muted"><?= $isRefund ? 'Refunded to' : 'Received from' ?></td><td><?= e($i['patient_name']) ?> (<?= e($i['patient_code']) ?>)</td></tr>
        <tr><td class="muted">Against invoice</td><td><?= e($i['invoice_number']) ?> (Total <?= e(money($i['total'])) ?>)</td></tr>
        <tr><td class="muted">Mode</td><td><?= e($methods[$p['method']] ?? $p['method']) ?><?= $p['reference_no'] ? ' · Ref: ' . e($p['reference_no']) : '' ?></td></tr>
        <?php if ($p['notes']): ?><tr><td class="muted"><?= $isRefund ? 'Reason' : 'Notes' ?></td><td><?= e($p['notes']) ?></td></tr><?php endif; ?>
        <tr><td class="muted">Balance due</td><td><?= e(money($i['due_amount'])) ?></td></tr>
    </table>
    <div class="amount"><?= $isRefund ? 'Refunded: ' : 'Amount received: ' ?><?= e(money($p['amount'])) ?></div>
    <table><tr><td style="border: 0;" class="muted">Received by: <?= e($p['received_by_name'] ?? '') ?></td><td style="border: 0; text-align: right;" class="muted">Authorised signatory</td></tr></table>
    <?php endif; ?>
    <p class="muted" style="text-align: center; margin-top: 10px;">This is a computer generated receipt.</p>
</div></body></html>
