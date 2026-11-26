<?php $pk = $package ?? []; $v = fn ($k, $d = '') => old($k, $pk[$k] ?? $d); $cat = null; ?>
<div class="page-header"><h1><?= e($title) ?></h1><a class="btn btn-light btn-sm" href="<?= e(url('/packages')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a></div>
<form method="post" action="<?= e(url($package ? '/packages/' . $pk['id'] : '/packages')) ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-5"><div class="card"><div class="card-body">
            <div class="mb-3"><label class="form-label">Code *</label><input class="form-control text-uppercase" name="code" value="<?= e($v('code')) ?>" required maxlength="30"></div>
            <div class="mb-3"><label class="form-label">Name *</label><input class="form-control" name="name" value="<?= e($v('name')) ?>" required></div>
            <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"><?= e($v('description')) ?></textarea></div>
            <div class="mb-3"><label class="form-label">Package price *</label><input class="form-control" type="number" step="0.01" min="0" name="price" value="<?= e($v('price', '0')) ?>" required></div>
            <input type="hidden" name="is_active" value="0"><div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act"<?= checked($v('is_active', 1)) ?>><label class="form-check-label" for="act">Active</label></div>
            <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Save package</button>
        </div></div></div>
        <div class="col-lg-7"><div class="card"><div class="card-header">Included tests</div><div class="card-body">
            <input class="form-control form-control-sm mb-2" id="test-filter" placeholder="Filter tests...">
            <div class="test-picker">
                <?php foreach ($tests as $t): if ($t['category'] !== $cat): $cat = $t['category']; ?><div class="cat"><?= e($cat) ?></div><?php endif; ?>
                    <label><input class="form-check-input" type="checkbox" name="test_ids[]" value="<?= (int) $t['id'] ?>"<?= checked(in_array((int) $t['id'], $selected, true)) ?>>
                        <span><?= e($t['name']) ?> <span class="code text-muted small"><?= e($t['code']) ?></span></span><span class="price"><?= e(money($t['price'])) ?></span></label>
                <?php endforeach; ?>
            </div>
        </div></div></div>
    </div>
</form>
