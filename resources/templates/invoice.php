<?php
/** Invoice (A4) for Dompdf and browser print. Vars: $invoice, $items, $payments, $lab, $logo, $layout */
$i = $invoice;
$primary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($layout['primary_color'] ?? '')) ? $layout['primary_color'] : '#0d6efd';
$methods = \App\Services\BillingService::METHODS;
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>Invoice <?= e($i['invoice_number']) ?></title>
<style>
    @page { margin: 12mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #1f2933; margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: top; }
    .lab { font-size: 16pt; font-weight: bold; color: <?= $primary ?>; }
    .muted { color: #667; font-size: 8.5pt; }
    .title { text-align: right; font-size: 16pt; font-weight: bold; letter-spacing: 1px; }
    .box { border: 1px solid #ccd5df; padding: 6px 8px; }
    .items th { background: #eef3fa; text-align: left; padding: 6px; border-bottom: 1px solid <?= $primary ?>; font-size: 8.5pt; }
    .items td { padding: 6px; border-bottom: 0.5px solid #e1e6ec; }
    .r { text-align: right; }
    .tot td { padding: 3px 6px; }
    .grand td { font-weight: bold; font-size: 11pt; border-top: 1px solid #333; }
    .stamp { display: inline-block; border: 2px solid; padding: 3px 10px; font-weight: bold; font-size: 12pt; transform: rotate(-8deg); }
    @media screen { body { background: #e9edf2; } .sheet { background: #fff; max-width: 210mm; margin: 8mm auto; padding: 12mm; box-shadow: 0 0 6px rgba(0,0,0,.2); } }
</style></head>
<body><div class="sheet">
<table class="head"><tr>
    <td style="width: 60%;">
        <?php if ($logo): ?><img src="<?= $logo ?>" style="max-height: 18mm; max-width: 40mm;" alt="logo"><br><?php endif; ?>
        <div class="lab"><?= e($lab['lab_name']) ?></div>
        <div class="muted"><?= e($lab['lab_address']) ?><br><?= e($lab['lab_phone']) ?><?= $lab['lab_email'] ? ' | ' . e($lab['lab_email']) : '' ?>
            <?= $lab['lab_gstin'] ? '<br>GSTIN: ' . e($lab['lab_gstin']) : '' ?></div>
    </td>
    <td class="r"><div class="title">INVOICE</div>
        <div><strong><?= e($i['invoice_number']) ?></strong></div><div class="muted">Date: <?= e(fmt_datetime($i['invoice_date'])) ?></div>
        <?php if ($i['report_number']): ?><div class="muted">Report: <?= e($i['report_number']) ?></div><?php endif; ?>
        <div style="margin-top: 6px;"><span class="stamp" style="color: <?= $i['status'] === 'paid' ? '#198754' : ($i['status'] === 'cancelled' ? '#555' : '#c1121f') ?>;"><?= e(strtoupper($i['status'])) ?></span></div>
    </td>
</tr></table>
<div class="box" style="margin: 10px 0;">
    <table><tr>
        <td><span class="muted">Bill to</span><br><strong><?= e(trim(($i['patient_title'] ? $i['patient_title'] . ' ' : '') . $i['patient_name'])) ?></strong><br>
            <?= e($i['patient_code']) ?> · <?= e($i['mobile']) ?><?= $i['address'] ? '<br>' . e($i['address']) : '' ?></td>
        <td class="r"><span class="muted">Referred by</span><br><?= e($i['doctor_name'] ?? 'Self') ?></td>
    </tr></table>
</div>
<table class="items">
    <thead><tr><th style="width: 6%;">#</th><th>Description</th><th class="r" style="width: 22%;">Amount</th></tr></thead>
    <tbody><?php foreach ($items as $n => $it): ?><tr><td><?= $n + 1 ?></td><td><?= e($it['description']) ?></td><td class="r"><?= e(money($it['amount'])) ?></td></tr><?php endforeach; ?></tbody>
</table>
<table class="tot" style="width: 55%; margin-left: 45%; margin-top: 8px;">
    <tr><td>Subtotal</td><td class="r"><?= e(money($i['subtotal'])) ?></td></tr>
    <?php if ((float) $i['discount_amount'] > 0): ?><tr><td>Discount<?= $i['discount_type'] === 'percent' ? ' (' . e($i['discount_value']) . '%)' : '' ?></td><td class="r">- <?= e(money($i['discount_amount'])) ?></td></tr><?php endif; ?>
    <?php if ((float) $i['tax_amount'] > 0): ?><tr><td><?= e($lab['tax_label'] ?: 'Tax') ?> (<?= e($i['tax_rate']) ?>%)</td><td class="r"><?= e(money($i['tax_amount'])) ?></td></tr><?php endif; ?>
    <tr class="grand"><td>Total</td><td class="r"><?= e(money($i['total'])) ?></td></tr>
    <tr><td>Paid</td><td class="r"><?= e(money($i['paid_amount'])) ?></td></tr>
    <?php if ((float) $i['refunded_amount'] > 0): ?><tr><td>Refunded</td><td class="r">- <?= e(money($i['refunded_amount'])) ?></td></tr><?php endif; ?>
    <tr><td><strong>Balance due</strong></td><td class="r"><strong><?= e(money($i['due_amount'])) ?></strong></td></tr>
</table>
<?php if ($payments): ?>
<div style="margin-top: 12px;"><strong>Payment history</strong>
<table class="items" style="margin-top: 4px;"><thead><tr><th>Receipt</th><th>Date</th><th>Type</th><th>Method</th><th class="r">Amount</th></tr></thead><tbody>
<?php foreach ($payments as $p): ?><tr><td><?= e($p['receipt_number']) ?></td><td><?= e(fmt_datetime($p['paid_at'])) ?></td><td><?= e(ucfirst($p['type'])) ?></td><td><?= e($methods[$p['method']] ?? $p['method']) ?><?= $p['reference_no'] ? ' (' . e($p['reference_no']) . ')' : '' ?></td><td class="r"><?= e(money($p['amount'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<p class="muted" style="margin-top: 18px;"><?= e($lab['invoice_footer']) ?></p>
<p class="muted">Prepared by: <?= e($i['created_by_name'] ?? '') ?></p>
</div></body></html>
