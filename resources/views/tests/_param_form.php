<?php
/** Parameter add/edit form. $test, $p (parameter or null), $types */
$p = $p ?? null;
$v = fn ($k, $d = '') => $p[$k] ?? $d;
$action = $p ? '/tests/' . $test['id'] . '/parameters/' . $p['id'] : '/tests/' . $test['id'] . '/parameters';
?>
<form method="post" action="<?= e(url($action)) ?>">
    <?= csrf_field() ?>
    <div class="row g-2">
        <div class="col-md-2"><label class="form-label small">Code *</label><input class="form-control form-control-sm text-uppercase" name="code" value="<?= e($v('code')) ?>" required maxlength="40" pattern="[A-Za-z0-9_]+"></div>
        <div class="col-md-4"><label class="form-label small">Parameter name *</label><input class="form-control form-control-sm" name="name" value="<?= e($v('name')) ?>" required maxlength="190"></div>
        <div class="col-md-3"><label class="form-label small">Result type *</label><select class="form-select form-select-sm" name="result_type" data-param-type>
            <?php foreach ($types as $k => $l): ?><option value="<?= $k ?>"<?= selected($k, $v('result_type', 'numeric')) ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label small">Unit</label><input class="form-control form-control-sm" name="unit" value="<?= e($v('unit')) ?>" maxlength="40" placeholder="e.g. g/dL, 10^3/µL"></div>
        <div class="col-md-4"><label class="form-label small">Section heading</label><input class="form-control form-control-sm" name="section_heading" value="<?= e($v('section_heading')) ?>" placeholder="e.g. Differential Count"></div>
        <div class="col-md-2" data-show-for="numeric,calculated"><label class="form-label small">Decimals</label><input class="form-control form-control-sm" type="number" min="0" max="4" name="decimal_places" value="<?= e($v('decimal_places', 2)) ?>"></div>
        <div class="col-md-3"><label class="form-label small">Default value</label><input class="form-control form-control-sm" name="default_value" value="<?= e($v('default_value')) ?>"></div>
        <div class="col-md-3"><label class="form-label small">Sort order</label><input class="form-control form-control-sm" type="number" name="sort_order" value="<?= e($v('sort_order', 0)) ?>"></div>
        <div class="col-md-6" data-show-for="select,posneg"><label class="form-label small">Options (one per line)</label><textarea class="form-control form-control-sm" name="options" rows="3" placeholder="Negative&#10;Positive"><?= e(implode("\n", $p['options_list'] ?? [])) ?></textarea></div>
        <div class="col-md-6" data-show-for="calculated"><label class="form-label small">Formula</label><input class="form-control form-control-sm code" name="formula" value="<?= e($v('formula')) ?>" placeholder="{WBC} * {NEUT} / 100">
            <div class="form-text">Use other parameter codes of this test in braces. Operators: + - * / ( )</div></div>
        <div class="col-md-6"><label class="form-label small">Method (optional)</label><input class="form-control form-control-sm" name="method" value="<?= e($v('method')) ?>"></div>
        <div class="col-12 d-flex gap-3 flex-wrap">
            <input type="hidden" name="is_required" value="0"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_required" value="1" id="req<?= (int) ($p['id'] ?? 0) ?>"<?= checked($v('is_required')) ?>><label class="form-check-label small" for="req<?= (int) ($p['id'] ?? 0) ?>">Required before submission</label></div>
            <input type="hidden" name="is_bold" value="0"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_bold" value="1" id="bold<?= (int) ($p['id'] ?? 0) ?>"<?= checked($v('is_bold')) ?>><label class="form-check-label small" for="bold<?= (int) ($p['id'] ?? 0) ?>">Bold on report</label></div>
            <input type="hidden" name="is_active" value="0"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="pact<?= (int) ($p['id'] ?? 0) ?>"<?= checked($v('is_active', 1)) ?>><label class="form-check-label small" for="pact<?= (int) ($p['id'] ?? 0) ?>">Active</label></div>
        </div>
    </div>
    <button class="btn btn-primary btn-sm mt-2"><i class="fa-solid fa-floppy-disk me-1"></i><?= $p ? 'Update parameter' : 'Add parameter' ?></button>
</form>
