<?php $editing = (bool) $tpl; ?>
<div class="page-header"><div><h1><?= e($title) ?></h1><div class="subtitle">Changes preview live on the right (uses the most recent report).</div></div>
    <div class="d-flex gap-2"><?php if ($editing): ?><a class="btn btn-light btn-sm" target="_blank" href="<?= e(url('/report-templates/' . $tpl['id'] . '/preview?format=pdf')) ?>"><i class="fa-solid fa-file-pdf text-danger me-1"></i>PDF preview (saved)</a><?php endif; ?>
        <a class="btn btn-light btn-sm" href="<?= e(url('/report-templates')) ?>">Back</a></div></div>
<div class="row g-3">
    <div class="col-xl-5">
        <div class="card"><div class="card-body">
            <form method="post" action="<?= e(url($editing ? '/report-templates/' . $tpl['id'] : '/report-templates')) ?>" id="tpl-form"><?= csrf_field() ?>
                <div class="row g-2">
                    <div class="col-md-6"><label class="form-label small">Template name *</label><input class="form-control form-control-sm" name="name" value="<?= e($tpl['name'] ?? '') ?>" required maxlength="120"></div>
                    <div class="col-md-6"><label class="form-label small">Description</label><input class="form-control form-control-sm" name="description" value="<?= e($tpl['description'] ?? '') ?>"></div>
                    <?php foreach ($fields as $k => [$label, $type]): $val = $layout[$k] ?? ''; ?>
                        <?php if ($type === 'bool'): ?>
                            <div class="col-md-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="<?= e($k) ?>" value="1" id="<?= e($k) ?>"<?= checked($val) ?>><label class="form-check-label small" for="<?= e($k) ?>"><?= e($label) ?></label></div></div>
                        <?php elseif ($type === 'color'): ?>
                            <div class="col-6 col-md-3"><label class="form-label small"><?= e($label) ?></label><input class="form-control form-control-color w-100" type="color" name="<?= e($k) ?>" value="<?= e($val) ?>"></div>
                        <?php elseif ($type === 'font'): ?>
                            <div class="col-md-6"><label class="form-label small"><?= e($label) ?></label><select class="form-select form-select-sm" name="<?= e($k) ?>">
                                <?php foreach (\App\Services\PdfService::FONTS as $fk => $fl): ?><option value="<?= e($fk) ?>"<?= selected($fk, $val) ?>><?= e($fl) ?></option><?php endforeach; ?></select></div>
                        <?php elseif ($type === 'select'): ?>
                            <div class="col-md-6"><label class="form-label small"><?= e($label) ?></label><select class="form-select form-select-sm" name="<?= e($k) ?>">
                                <option value="lines"<?= selected('lines', $val) ?>>Horizontal lines</option><option value="grid"<?= selected('grid', $val) ?>>Full grid</option></select></div>
                        <?php else: ?>
                            <div class="col-md-<?= $type === 'number' ? 3 : 6 ?>"><label class="form-label small"><?= e($label) ?></label><input class="form-control form-control-sm" type="<?= $type === 'number' ? 'number' : 'text' ?>" name="<?= e($k) ?>" value="<?= e($val) ?>"></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($editing && !(int) $tpl['is_default']): ?>
                        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="make_default" value="1" id="mkdef"><label class="form-check-label small" for="mkdef">Make this the default template</label></div></div>
                    <?php endif; ?>
                </div>
                <button class="btn btn-primary mt-3"><i class="fa-solid fa-floppy-disk me-1"></i>Save template</button>
            </form>
        </div></div>
    </div>
    <div class="col-xl-7">
        <?php if ($editing): ?>
            <iframe class="template-preview" id="tpl-preview" title="Template preview" data-base="<?= e(url('/report-templates/' . $tpl['id'] . '/preview')) ?>" src="<?= e(url('/report-templates/' . $tpl['id'] . '/preview')) ?>"></iframe>
        <?php else: ?>
            <div class="card"><div class="empty-state"><i class="fa-solid fa-eye"></i>Save the template to see a live preview.</div></div>
        <?php endif; ?>
    </div>
</div>
