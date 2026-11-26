<?php $t = $data['totals']; ?>
<div class="page-header">
    <div><h1>Monthly Collection</h1><div class="subtitle"><?= e(date('F Y', strtotime($month . '-01'))) ?></div></div>
    <form class="d-flex gap-2" method="get"><input class="form-control form-control-sm" type="month" name="month" value="<?= e($month) ?>" data-autosubmit>
        <a class="btn btn-sm btn-outline-success text-nowrap" href="<?= e(url('/billing/monthly', ['month' => $month, 'export' => 'csv'])) ?>"><i class="fa-solid fa-file-csv me-1"></i>CSV</a>
        <button class="btn btn-sm btn-light" type="button" data-action="print"><i class="fa-solid fa-print"></i></button></form>
</div>
<div class="row g-3 mb-3">
    <?php foreach ([['Invoices', number_format($t['invoices']), ''], ['Billed', money($t['billed']), ''], ['Discounts', money($t['discount']), 'text-muted'], ['Collected', money($t['collected']), 'text-success'],
        ['Refunded', money($t['refunded']), 'text-warning'], ['Net', money($t['net']), 'text-primary'], ['Outstanding (month)', money($t['outstanding']), 'text-danger']] as [$l, $v, $c]): ?>
    <div class="col-6 col-md-3 col-xl"><div class="card stat-card h-100"><div class="card-body"><div class="stat-value <?= $c ?>"><?= e($v) ?></div><div class="stat-label"><?= e($l) ?></div></div></div></div>
    <?php endforeach; ?>
</div>
<div class="card mb-3"><div class="card-body" style="height: 260px;"><canvas data-chart="bar" data-money="1" data-currency="<?= e((string) setting('currency_symbol', '₹')) ?>" data-label="Net"
    data-labels="<?= e(json_encode(array_map(fn ($d) => date('d', strtotime($d['date'])), $data['days']))) ?>" data-values="<?= e(json_encode(array_map(fn ($d) => round($d['collected'] - $d['refunded'], 2), $data['days']))) ?>"></canvas></div></div>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>Date</th><th class="text-end">Invoices</th><th class="text-end">Billed</th><th class="text-end">Discount</th><th class="text-end">Collected</th><th class="text-end">Refunded</th><th class="text-end">Net</th></tr></thead><tbody>
    <?php foreach ($data['days'] as $d): if (!$d['invoices'] && !$d['collected'] && !$d['refunded']) { continue; } ?>
        <tr><td><a href="<?= e(url('/billing/daily?date=' . $d['date'])) ?>"><?= e(fmt_date($d['date'])) ?></a></td><td class="text-end"><?= (int) $d['invoices'] ?></td><td class="text-end"><?= e(money($d['billed'], false)) ?></td>
            <td class="text-end"><?= e(money($d['discount'], false)) ?></td><td class="text-end"><?= e(money($d['collected'], false)) ?></td><td class="text-end"><?= e(money($d['refunded'], false)) ?></td><td class="text-end fw-semibold"><?= e(money($d['collected'] - $d['refunded'], false)) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot class="table-light"><tr><th>Total</th><th class="text-end"><?= (int) $t['invoices'] ?></th><th class="text-end"><?= e(money($t['billed'], false)) ?></th><th class="text-end"><?= e(money($t['discount'], false)) ?></th>
        <th class="text-end"><?= e(money($t['collected'], false)) ?></th><th class="text-end"><?= e(money($t['refunded'], false)) ?></th><th class="text-end"><?= e(money($t['net'], false)) ?></th></tr></tfoot>
</table></div></div>
