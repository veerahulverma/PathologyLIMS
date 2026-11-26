<?php
$manage = can('tests.manage');
$rangeRow = function ($i, $r = []) {
    $val = fn ($k, $d = '') => e($r[$k] ?? $d);
    ob_start(); ?>
    <tr>
        <td><select class="form-select form-select-sm" name="ranges[<?= $i ?>][gender]">
            <?php foreach (['any' => 'Any', 'male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($k, $r['gender'] ?? 'any') ?>><?= $l ?></option><?php endforeach; ?></select></td>
        <td><input class="form-control form-control-sm" type="number" step="any" min="0" name="ranges[<?= $i ?>][age_min]" value="<?= $val('age_min') ?>" placeholder="0"></td>
        <td><input class="form-control form-control-sm" type="number" step="any" min="0" name="ranges[<?= $i ?>][age_max]" value="<?= $val('age_max') ?>" placeholder="∞"></td>
        <td><select class="form-select form-select-sm" name="ranges[<?= $i ?>][age_unit]">
            <?php foreach (['years', 'months', 'days'] as $u): ?><option value="<?= $u ?>"<?= selected($u, $r['age_unit'] ?? 'years') ?>><?= ucfirst($u) ?></option><?php endforeach; ?></select></td>
        <td><input class="form-control form-control-sm" type="number" step="any" name="ranges[<?= $i ?>][min_value]" value="<?= $val('min_value') ?>"></td>
        <td><input class="form-control form-control-sm" type="number" step="any" name="ranges[<?= $i ?>][max_value]" value="<?= $val('max_value') ?>"></td>
        <td><input class="form-control form-control-sm" type="number" step="any" name="ranges[<?= $i ?>][critical_min]" value="<?= $val('critical_min') ?>"></td>
        <td><input class="form-control form-control-sm" type="number" step="any" name="ranges[<?= $i ?>][critical_max]" value="<?= $val('critical_max') ?>"></td>
        <td><input class="form-control form-control-sm" name="ranges[<?= $i ?>][normal_text]" value="<?= $val('normal_text') ?>" placeholder="e.g. Negative"></td>
        <td><input class="form-control form-control-sm" name="ranges[<?= $i ?>][display_text]" value="<?= $val('display_text') ?>" placeholder="auto"></td>
        <td><button class="btn btn-sm btn-light text-danger" type="button" data-remove-row title="Remove"><i class="fa-solid fa-xmark"></i></button></td>
    </tr>
    <?php return ob_get_clean();
};
?>
<div class="page-header">
    <div><h1><?= e($test['name']) ?> <span class="code text-muted fs-6"><?= e($test['code']) ?></span></h1>
        <div class="subtitle"><?= e($test['category_name']) ?> · <?= e(money($test['price'])) ?> · <?= (int) $test['is_active'] ? 'Active' : 'Inactive' ?></div></div>
    <div class="d-flex gap-2">
        <?php if ($manage): ?>
        <a class="btn btn-light btn-sm" href="<?= e(url('/tests/' . $test['id'] . '/edit')) ?>"><i class="fa-solid fa-pen me-1"></i>Edit test</a>
        <form method="post" action="<?= e(url('/tests/' . $test['id'] . '/delete')) ?>" data-confirm="Delete this test? It will be removed from the catalogue; existing reports are not affected."><?= csrf_field() ?>
            <button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash me-1"></i>Delete</button></form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-12"><div class="card"><div class="card-body">
        <dl class="dl-grid">
            <dt>Department</dt><dd><?= e($test['department']) ?: '-' ?></dd>
            <dt>Sample / container</dt><dd><?= e($test['sample_type']) ?> · <?= e($test['container_type']) ?></dd>
            <dt>Requirements</dt><dd><?= e($test['sample_requirements']) ?: '-' ?></dd>
            <dt>Method</dt><dd><?= e($test['method']) ?: '-' ?></dd>
            <dt>Processing time</dt><dd><?= e($test['processing_time']) ?: '-' ?><?= $test['tat_hours'] ? ' (' . (int) $test['tat_hours'] . ' h)' : '' ?></dd>
            <dt>Report template</dt><dd><?= e($test['template_name'] ?? 'Category default') ?></dd>
            <?php if ($test['description']): ?><dt>Description</dt><dd class="text-pre"><?= e($test['description']) ?></dd><?php endif; ?>
        </dl>
    </div></div></div>
</div>

<div class="alert alert-info small"><i class="fa-solid fa-circle-info me-1"></i>Reference intervals are stored in the database and applied according to patient gender and age when a report is created. They must be reviewed and validated by a qualified pathologist for your analyser, method and population. Changing a range does not alter reports already created.</div>

<h2 class="h6 fw-bold mb-2">Parameters (<?= count($params) ?>)</h2>
<?php foreach ($params as $i => $p): ?>
<div class="card mb-2" id="param-<?= (int) $p['id'] ?>">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <?php if ($p['section_heading']): ?><span class="badge bg-light text-dark me-1"><?= e($p['section_heading']) ?></span><?php endif; ?>
            <strong><?= e($p['name']) ?></strong> <span class="code text-muted small"><?= e($p['code']) ?></span>
            <span class="badge bg-soft-primary ms-1"><?= e($types[$p['result_type']] ?? $p['result_type']) ?></span>
            <?php if ($p['unit']): ?><span class="small text-muted ms-1"><?= e($p['unit']) ?></span><?php endif; ?>
            <?php if ($p['formula']): ?><span class="code small ms-1">= <?= e($p['formula']) ?></span><?php endif; ?>
            <?php if (!(int) $p['is_active']): ?><span class="badge bg-secondary ms-1">Inactive</span><?php endif; ?>
        </div>
        <div class="small">
            <?php foreach ($p['ranges'] as $rg): ?>
                <span class="badge bg-light text-dark border me-1"><?= e(ucfirst($rg['gender'])) ?><?= ($rg['age_min'] !== null || $rg['age_max'] !== null) ? ' ' . e(($rg['age_min'] ?? 0) . '-' . ($rg['age_max'] ?? '∞') . ' ' . substr($rg['age_unit'], 0, 1)) : '' ?>: <?= e($rg['summary']) ?></span>
            <?php endforeach; ?>
            <?php if ($manage): ?><button class="btn btn-sm btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#edit-<?= (int) $p['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</button><?php endif; ?>
        </div>
    </div>
    <?php if ($manage): ?>
    <div class="collapse" id="edit-<?= (int) $p['id'] ?>"><div class="card-body">
        <?= \App\Core\View::partial('tests/_param_form', ['test' => $test, 'p' => $p, 'types' => $types]) ?>
        <?php if (!in_array($p['result_type'], ['text', 'textarea'], true)): ?>
        <hr>
        <h3 class="h6">Reference ranges</h3>
        <form method="post" action="<?= e(url('/tests/' . $test['id'] . '/parameters/' . $p['id'] . '/ranges')) ?>">
            <?= csrf_field() ?>
            <div class="table-responsive"><table class="table table-sm align-middle">
                <thead><tr><th>Gender</th><th>Age from</th><th>Age to</th><th>Unit</th><th>Min</th><th>Max</th><th>Critical low</th><th>Critical high</th><th>Normal text</th><th>Display text</th><th></th></tr></thead>
                <tbody id="ranges-<?= (int) $p['id'] ?>">
                    <?php foreach ($p['ranges'] as $ri => $rg): ?><?= $rangeRow($ri, $rg) ?><?php endforeach; ?>
                    <?php if (!$p['ranges']): ?><?= $rangeRow(0) ?><?php endif; ?>
                </tbody>
            </table></div>
            <template id="range-tpl-<?= (int) $p['id'] ?>"><?= $rangeRow('__i__') ?></template>
            <div class="d-flex gap-2">
                <button class="btn btn-light btn-sm" type="button" data-add-row="#ranges-<?= (int) $p['id'] ?>" data-template="#range-tpl-<?= (int) $p['id'] ?>"><i class="fa-solid fa-plus me-1"></i>Add range</button>
                <button class="btn btn-success btn-sm" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Save ranges</button>
            </div>
            <div class="form-text">Age "to" is exclusive (e.g. 0-12 years then 12-∞). Leave both blank for all ages. Numeric results outside Min/Max are flagged H/L; outside critical limits are flagged critical. For qualitative results, enter the expected "Normal text" (e.g. Non-Reactive) and anything else is flagged abnormal.</div>
        </form>
        <?php endif; ?>
        <hr>
        <form method="post" action="<?= e(url('/tests/' . $test['id'] . '/parameters/' . $p['id'] . '/delete')) ?>" data-confirm="Delete parameter <?= e($p['name']) ?>? Existing reports keep their values."><?= csrf_field() ?>
            <button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash me-1"></i>Delete parameter</button></form>
    </div></div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$params): ?><div class="card"><div class="empty-state"><i class="fa-solid fa-sliders"></i>No parameters yet. Add the first parameter below.</div></div><?php endif; ?>

<?php if ($manage): ?>
<div class="card mt-3"><div class="card-header"><i class="fa-solid fa-plus me-1"></i>Add parameter</div><div class="card-body">
    <?= \App\Core\View::partial('tests/_param_form', ['test' => $test, 'p' => null, 'types' => $types]) ?>
</div></div>
<?php endif; ?>
