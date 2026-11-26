<div class="page-header"><div><h1>Report Designer</h1><div class="subtitle">Layouts for printed / PDF reports. Assign templates per test category or per test.</div></div>
    <a class="btn btn-primary btn-sm" href="<?= e(url('/report-templates/create')) ?>"><i class="fa-solid fa-plus me-1"></i>New template</a></div>
<div class="alert alert-info small"><i class="fa-solid fa-circle-info me-1"></i>Laboratory name, logo, address, contact, registration number, footer text and stamp are configured in <a href="<?= e(url('/settings/lab')) ?>">Settings → Laboratory</a> and <a href="<?= e(url('/settings/report')) ?>">Reports &amp; PDF</a>. Pathologist signatures are uploaded on each user's profile.</div>
<div class="row g-3">
<?php foreach ($templates as $t): $l = json_decode((string) $t['layout'], true) ?: []; ?>
    <div class="col-md-6 col-xl-4"><div class="card h-100">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <h2 class="h6 mb-0"><?= e($t['name']) ?></h2>
                <?= (int) $t['is_default'] ? '<span class="badge bg-primary">Default</span>' : '' ?>
            </div>
            <p class="small text-muted"><?= e($t['description']) ?></p>
            <div class="d-flex gap-2 mb-2"><span class="rounded" style="width: 28px; height: 28px; background: <?= e(preg_match('/^#[0-9a-f]{6}$/i', $l['primary_color'] ?? '') ? $l['primary_color'] : '#0d6efd') ?>;"></span>
                <span class="small"><?= e($l['font_family'] ?? '') ?> · <?= (int) ($l['font_size'] ?? 10) ?>pt · <?= !empty($l['show_header']) ? 'With header' : 'Letterhead mode' ?></span></div>
            <div class="small text-muted">Categories: <?= e($t['categories'] ?: '-') ?></div>
        </div>
        <div class="card-footer bg-white d-flex gap-2">
            <a class="btn btn-sm btn-primary" href="<?= e(url('/report-templates/' . $t['id'] . '/edit')) ?>"><i class="fa-solid fa-pen me-1"></i>Design</a>
            <a class="btn btn-sm btn-light" target="_blank" href="<?= e(url('/report-templates/' . $t['id'] . '/preview?format=pdf')) ?>"><i class="fa-solid fa-file-pdf text-danger me-1"></i>Preview PDF</a>
            <?php if (!(int) $t['is_default']): ?>
            <form class="ms-auto" method="post" action="<?= e(url('/report-templates/' . $t['id'] . '/delete')) ?>" data-confirm="Delete template <?= e($t['name']) ?>?"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger"><i class="fa-solid fa-trash"></i></button></form>
            <?php endif; ?>
        </div>
    </div></div>
<?php endforeach; ?>
</div>
