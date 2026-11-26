<div class="page-header">
    <div><h1>Doctor-wise Revenue</h1><div class="subtitle"><?= e(fmt_date($from)) ?> – <?= e(fmt_date($to)) ?></div></div>
    <form class="d-flex gap-2" method="get"><input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>"><input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>"><button class="btn btn-sm btn-outline-primary">Apply</button></form>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Doctor</th><th class="text-end">Invoices</th><th class="text-end">Billed</th><th class="text-end">Collected (net)</th><th class="text-end">Due</th><?php if ($commission): ?><th class="text-end">Commission</th><?php endif; ?></tr></thead><tbody>
    <?php foreach ($rows as $r): if (!(int) $r['invoices']) { continue; }
        $comm = $r['commission_type'] === 'percent' ? $r['collected'] * $r['commission_value'] / 100 : ($r['commission_type'] === 'fixed' ? $r['commission_value'] * $r['invoices'] : 0); ?>
        <tr><td><a href="<?= e(url('/doctors/' . $r['id'] . '?from=' . $from . '&to=' . $to)) ?>"><?= e($r['name']) ?></a></td><td class="text-end"><?= (int) $r['invoices'] ?></td>
            <td class="text-end"><?= e(money($r['billed'])) ?></td><td class="text-end"><?= e(money($r['collected'])) ?></td><td class="text-end"><?= e(money($r['due'])) ?></td>
            <?php if ($commission): ?><td class="text-end"><?= e(money($comm)) ?></td><?php endif; ?></tr>
    <?php endforeach; ?>
    </tbody></table></div></div>
<?php if (!$commission): ?><p class="small text-muted mt-2">Referral commission tracking is disabled (Settings → Billing). Enable only where legally permitted.</p><?php endif; ?>
