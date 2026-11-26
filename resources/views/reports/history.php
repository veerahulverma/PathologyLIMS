<?php $r = $report; ?>
<div class="page-header">
    <div><h1>History · <?= e($r['report_number']) ?></h1><div class="subtitle"><?= e($r['patient_name']) ?> · current version v<?= (int) $r['current_version'] ?> · <?= status_badge($r['status']) ?></div></div>
    <a class="btn btn-light btn-sm" href="<?= e(url('/reports/' . $r['id'])) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back to report</a>
</div>
<div class="row g-3">
    <div class="col-xl-7">
        <div class="card mb-3"><div class="card-header">Finalized versions (immutable)</div><div class="card-body">
            <?php if (!$versions): ?><div class="text-muted small">No version has been finalized yet.</div><?php endif; ?>
            <?php foreach ($versions as $v): ?>
                <div class="border rounded p-2 mb-2">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div><strong>Version <?= (int) $v['version_no'] ?></strong> · finalized <?= e(fmt_datetime($v['finalized_at'])) ?> by <?= e($v['finalized_by_name']) ?>
                            <?= $v['superseded_at'] ? '<span class="badge bg-secondary">Superseded ' . e(fmt_datetime($v['superseded_at'])) . '</span>' : '<span class="badge bg-success">Current</span>' ?></div>
                        <?php if (can('reports.print')): ?><a class="btn btn-sm btn-outline-danger" target="_blank" href="<?= e(url('/reports/' . $r['id'] . '/versions/' . $v['id'] . '/pdf')) ?>"><i class="fa-solid fa-file-pdf me-1"></i>Archived PDF</a><?php endif; ?>
                    </div>
                    <?php if ($v['change_reason']): ?><div class="small text-muted">Amendment reason: <?= e($v['change_reason']) ?></div><?php endif; ?>
                    <div class="small text-muted">SHA-256: <span class="code"><?= e($v['pdf_sha256']) ?></span></div>
                    <details class="mt-1"><summary class="small">Results snapshot</summary>
                        <table class="table table-sm small mt-2"><thead><tr><th>Test</th><th>Parameter</th><th>Result</th><th>Unit</th><th>Flag</th></tr></thead><tbody>
                        <?php foreach (($v['data']['tests'] ?? []) as $t): foreach ($t['results'] as $res): if ($res['value'] === null || $res['value'] === '') { continue; } ?>
                            <tr><td><?= e($t['test_code']) ?></td><td><?= e($res['parameter_name']) ?></td><td class="text-pre"><?= e($res['value']) ?></td><td><?= e($res['unit']) ?></td><td><?= e($res['flag']) ?></td></tr>
                        <?php endforeach; endforeach; ?>
                        </tbody></table></details>
                </div>
            <?php endforeach; ?>
        </div></div>
        <?php if ($access): ?>
        <div class="card"><div class="card-header">Access log</div><div class="table-responsive"><table class="table table-sm small">
            <thead><tr><th>When</th><th>Type</th><th>User</th><th>Result</th><th>IP</th></tr></thead><tbody>
            <?php foreach ($access as $a): ?><tr><td><?= e(fmt_datetime($a['created_at'])) ?></td><td class="code"><?= e($a['access_type']) ?></td><td><?= e($a['user_name'] ?? 'Public link') ?></td>
                <td><?= $a['success'] ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">' . e($a['reason']) . '</span>' ?></td><td class="code"><?= e($a['ip_address']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div></div>
        <?php endif; ?>
    </div>
    <div class="col-xl-5">
        <div class="card"><div class="card-header">Audit trail</div><div class="card-body">
            <ul class="timeline">
            <?php foreach ($audit as $a): ?>
                <li><div class="small"><strong><?= e($a['user_name'] ?? 'System') ?></strong> · <span class="code"><?= e($a['action']) ?></span> · <span class="text-muted"><?= e(fmt_datetime($a['created_at'])) ?></span></div>
                    <div class="small"><?= e($a['description']) ?></div>
                    <?php if ($a['old_values'] || $a['new_values']): ?>
                    <details><summary class="small text-muted">Changes</summary>
                        <?php $old = json_decode((string) $a['old_values'], true) ?: []; $new = json_decode((string) $a['new_values'], true) ?: []; ?>
                        <table class="table table-sm small mb-0"><thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead><tbody>
                        <?php foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $k): ?>
                            <tr><td><?= e($k) ?></td><td class="text-danger"><?= e(is_scalar($old[$k] ?? null) ? $old[$k] : json_encode($old[$k] ?? null)) ?></td><td class="text-success"><?= e(is_scalar($new[$k] ?? null) ? $new[$k] : json_encode($new[$k] ?? null)) ?></td></tr>
                        <?php endforeach; ?></tbody></table></details>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
            </ul>
        </div></div>
    </div>
</div>
