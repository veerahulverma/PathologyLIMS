<?php $t = $test ?? []; $v = fn ($k, $d = '') => old($k, $t[$k] ?? $d); ?>
<div class="page-header"><h1><?= e($title) ?></h1><a class="btn btn-light btn-sm" href="<?= e(url($test ? '/tests/' . $t['id'] : '/tests')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a></div>
<div class="card"><div class="card-body">
<form method="post" action="<?= e(url($test ? '/tests/' . $t['id'] : '/tests')) ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Test code *</label><input class="form-control text-uppercase" name="code" value="<?= e($v('code')) ?>" required maxlength="30" pattern="[A-Za-z0-9_-]+"></div>
        <div class="col-md-6"><label class="form-label">Test name *</label><input class="form-control" name="name" value="<?= e($v('name')) ?>" required maxlength="190"></div>
        <div class="col-md-3"><label class="form-label">Price *</label><div class="input-group"><span class="input-group-text"><?= e((string) setting('currency_symbol', '₹')) ?></span><input class="form-control" type="number" step="0.01" min="0" name="price" value="<?= e($v('price', '0')) ?>" required></div></div>
        <div class="col-md-4"><label class="form-label">Category *</label><select class="form-select" name="category_id" required><option value="">Select</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $v('category_id')) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Department</label><input class="form-control" name="department" value="<?= e($v('department')) ?>"></div>
        <div class="col-md-4"><label class="form-label">Method</label><input class="form-control" name="method" value="<?= e($v('method')) ?>"></div>
        <div class="col-md-4"><label class="form-label">Sample type</label><input class="form-control" name="sample_type" value="<?= e($v('sample_type')) ?>" list="sampleTypes"></div>
        <div class="col-md-4"><label class="form-label">Container type</label><input class="form-control" name="container_type" value="<?= e($v('container_type')) ?>" list="containers"></div>
        <div class="col-md-2"><label class="form-label">Processing time</label><input class="form-control" name="processing_time" value="<?= e($v('processing_time')) ?>" placeholder="e.g. Same day"></div>
        <div class="col-md-2"><label class="form-label">TAT (hours)</label><input class="form-control" type="number" min="0" name="tat_hours" value="<?= e($v('tat_hours')) ?>"></div>
        <div class="col-12"><label class="form-label">Sample requirements / patient preparation</label><input class="form-control" name="sample_requirements" value="<?= e($v('sample_requirements')) ?>" maxlength="500"></div>
        <div class="col-md-6"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"><?= e($v('description')) ?></textarea></div>
        <div class="col-md-6"><label class="form-label">Default interpretation (pre-filled on reports)</label><textarea class="form-control" name="default_interpretation" rows="3"><?= e($v('default_interpretation')) ?></textarea></div>
        <div class="col-md-4"><label class="form-label">Report template override</label><select class="form-select" name="report_template_id"><option value="">Use category template</option>
            <?php foreach ($templates as $tp): ?><option value="<?= (int) $tp['id'] ?>"<?= selected($tp['id'], $v('report_template_id')) ?>><?= e($tp['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Sort order</label><input class="form-control" type="number" name="sort_order" value="<?= e($v('sort_order', '0')) ?>"></div>
        <div class="col-md-6 d-flex align-items-end gap-4">
            <input type="hidden" name="print_new_page" value="0"><div class="form-check"><input class="form-check-input" type="checkbox" name="print_new_page" value="1" id="npg"<?= checked($v('print_new_page')) ?>><label class="form-check-label" for="npg">Print on a new page</label></div>
            <input type="hidden" name="is_active" value="0"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act"<?= checked($v('is_active', 1)) ?>><label class="form-check-label" for="act">Active</label></div>
        </div>
    </div>
    <datalist id="sampleTypes"><option>Whole Blood</option><option>Serum</option><option>Plasma</option><option>Fluoride Plasma</option><option>Citrated Plasma</option><option>Urine</option><option>Stool</option><option>Tissue</option><option>CSF</option><option>Swab</option></datalist>
    <datalist id="containers"><option>EDTA (Lavender top)</option><option>Plain / SST (Red/Yellow top)</option><option>Sodium Fluoride (Grey top)</option><option>Sodium Citrate 3.2% (Light blue top)</option><option>Sterile urine container</option><option>Sterile stool container</option><option>10% Formalin container</option></datalist>
    <button class="btn btn-primary mt-3"><i class="fa-solid fa-floppy-disk me-1"></i>Save test</button>
</form>
</div></div>
