<?php $d = $doctor ?? []; $v = fn ($k, $def = '') => old($k, $d[$k] ?? $def); ?>
<div class="page-header"><h1><?= e($title) ?></h1><a class="btn btn-light btn-sm" href="<?= e(url('/doctors')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a></div>
<div class="card"><div class="card-body">
<form method="post" action="<?= e(url($doctor ? '/doctors/' . $d['id'] : '/doctors')) ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Doctor name *</label><input class="form-control" name="name" value="<?= e($v('name')) ?>" required maxlength="150" placeholder="Dr. ..."></div>
        <div class="col-md-6"><label class="form-label">Qualification</label><input class="form-control" name="qualification" value="<?= e($v('qualification')) ?>" placeholder="MBBS, MD"></div>
        <div class="col-md-6"><label class="form-label">Specialization</label><input class="form-control" name="specialization" value="<?= e($v('specialization')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Hospital / Clinic</label><input class="form-control" name="hospital" value="<?= e($v('hospital')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Mobile</label><input class="form-control" name="mobile" value="<?= e($v('mobile')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($v('email')) ?>"></div>
        <div class="col-12"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2"><?= e($v('address')) ?></textarea></div>
        <?php if ($commission): ?>
        <div class="col-md-6"><label class="form-label">Commission type</label><select class="form-select" name="commission_type">
            <?php foreach (['none' => 'None', 'percent' => 'Percentage of collection', 'fixed' => 'Fixed per invoice'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($k, $v('commission_type', 'none')) ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label class="form-label">Commission value</label><input class="form-control" type="number" step="0.01" min="0" name="commission_value" value="<?= e($v('commission_value', 0)) ?>"></div>
        <div class="col-12"><div class="alert alert-warning small mb-0"><i class="fa-solid fa-scale-balanced me-1"></i>Referral commissions to doctors may be prohibited by law / NMC ethics regulations. Use only where legally permitted.</div></div>
        <?php endif; ?>
        <div class="col-12"><input type="hidden" name="is_active" value="0"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act"<?= checked($v('is_active', 1)) ?>><label class="form-check-label" for="act">Active</label></div></div>
    </div>
    <button class="btn btn-primary mt-3"><i class="fa-solid fa-floppy-disk me-1"></i>Save</button>
</form>
</div></div>
