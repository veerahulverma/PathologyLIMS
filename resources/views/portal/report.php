<?php $r = $report; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h5 fw-bold mb-0">Report <?= e($r['report_number']) ?></h1><div class="small text-muted"><?= e(fmt_datetime($r['created_at'])) ?></div></div>
    <div class="d-flex gap-2"><a class="btn btn-light btn-sm" href="<?= e(url('/portal')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>My reports</a>
        <?php if ($r['status'] === 'finalized'): ?><a class="btn btn-success btn-sm" href="<?= e(url('/portal/reports/' . $r['public_uid'] . '/download')) ?>"><i class="fa-solid fa-download me-1"></i>Download PDF</a><?php endif; ?></div>
</div>
<?php if ($r['status'] !== 'finalized'): ?>
    <div class="alert alert-warning">This report is still being processed. Results will be available once it has been verified by the pathologist.</div>
<?php else: ?>
    <div class="alert alert-info small"><i class="fa-solid fa-circle-info me-1"></i>Results must be interpreted by your doctor in the context of your clinical condition. The signed PDF is the official report.</div>
    <?php foreach ($tests as $t): ?>
    <div class="card mb-3"><div class="card-header"><?= e($t['test_name']) ?></div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>Test</th><th>Result</th><th>Unit</th><th>Normal range</th></tr></thead><tbody>
            <?php foreach ($t['results'] as $res): if ($res['value'] === null || $res['value'] === '') { continue; } ?>
                <tr><td><?= e($res['parameter_name']) ?></td><td class="<?= $res['flag'] ? 'text-danger fw-bold' : '' ?> text-pre"><?= e($res['value']) ?><?= $res['flag'] ? ' ' . flag_badge($res['flag']) : '' ?></td>
                    <td class="small"><?= unit_html($res['unit']) ?></td><td class="small text-muted"><?= e($res['reference_text']) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div></div>
    <?php endforeach; ?>
<?php endif; ?>
