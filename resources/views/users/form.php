<?php $u = $user ?? []; $editing = (bool) $user; ?>
<div class="page-header"><h1><?= e($title) ?></h1><a class="btn btn-light btn-sm" href="<?= e(url('/users')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a></div>
<div class="row g-3">
<div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="post" action="<?= e(url($editing ? '/users/' . $u['id'] : '/users')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Full name *</label><input class="form-control" name="name" value="<?= e(old('name', $u['name'] ?? '')) ?>" required maxlength="150"></div>
            <div class="col-md-6"><label class="form-label">Email (login) *</label><input class="form-control" type="email" name="email" value="<?= e(old('email', $u['email'] ?? '')) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Mobile</label><input class="form-control" name="mobile" value="<?= e(old('mobile', $u['mobile'] ?? '')) ?>"></div>
            <div class="col-md-6"><label class="form-label">Role *</label>
                <select class="form-select" name="role_id" required>
                    <option value="">Select role</option>
                    <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"<?= selected($r['id'], old('role_id', $u['role_id'] ?? '')) ?>><?= e($r['name']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-md-6"><label class="form-label">Designation</label><input class="form-control" name="designation" value="<?= e(old('designation', $u['designation'] ?? '')) ?>"></div>
            <div class="col-md-6"><label class="form-label">Qualification</label><input class="form-control" name="qualification" value="<?= e(old('qualification', $u['qualification'] ?? '')) ?>"></div>
            <div class="col-md-6"><label class="form-label">Medical registration no. (pathologists)</label><input class="form-control" name="registration_no" value="<?= e(old('registration_no', $u['registration_no'] ?? '')) ?>"></div>
            <div class="col-md-6"><label class="form-label">Signature image</label><input class="form-control" type="file" name="signature" accept="image/png,image/jpeg">
                <?php if (!empty($u['signature_path'])): ?><div class="form-text text-success">Signature on file - upload to replace.</div><?php endif; ?></div>
            <?php if (!$editing): ?>
            <div class="col-md-6"><label class="form-label">Password *</label><input class="form-control" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
            <div class="col-md-6"><label class="form-label">Confirm password *</label><input class="form-control" type="password" name="password_confirmation" required autocomplete="new-password"></div>
            <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="must_change_password" value="1" id="mcp" checked><label class="form-check-label" for="mcp">Require password change at first login</label></div></div>
            <?php endif; ?>
            <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="active"<?= checked(old('is_active', $u['is_active'] ?? 1)) ?>><label class="form-check-label" for="active">Active</label></div></div>
        </div>
        <button class="btn btn-primary mt-3" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Save</button>
    </form>
</div></div>
</div>
<?php if ($editing): ?>
<div class="col-lg-4">
    <div class="card"><div class="card-header">Set temporary password</div><div class="card-body">
        <form method="post" action="<?= e(url('/users/' . $u['id'] . '/password')) ?>" data-confirm="Set a new temporary password for this user?">
            <?= csrf_field() ?>
            <input class="form-control mb-2" type="password" name="password" placeholder="New temporary password" required minlength="8" autocomplete="new-password">
            <div class="form-text mb-2">The user must change it at next login. Share it securely.</div>
            <button class="btn btn-outline-danger btn-sm" type="submit"><i class="fa-solid fa-key me-1"></i>Reset password</button>
        </form>
    </div></div>
</div>
<?php endif; ?>
</div>
