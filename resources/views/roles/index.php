<div class="page-header">
    <div><h1>Roles &amp; Permissions</h1><div class="subtitle">Super Admin always has every permission. Patients only use the patient portal.</div></div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#roleModal"><i class="fa-solid fa-plus me-1"></i>New role</button>
</div>
<div class="row g-3">
<?php foreach ($roles as $role): $locked = $role['slug'] === 'super_admin'; ?>
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-user-shield me-1 text-primary"></i><?= e($role['name']) ?> <span class="badge bg-light text-dark ms-1"><?= (int) $role['users_count'] ?> users</span></span>
                <?php if ($locked): ?><span class="badge bg-dark">All permissions</span><?php endif; ?>
            </div>
            <div class="card-body">
                <p class="small text-muted"><?= e($role['description']) ?></p>
                <form method="post" action="<?= e(url('/roles/' . $role['id'])) ?>">
                    <?= csrf_field() ?>
                    <?php foreach ($grouped as $module => $perms): ?>
                        <div class="mb-2"><div class="small fw-semibold text-uppercase text-muted"><?= e($module) ?></div>
                        <?php foreach ($perms as $perm): $on = $locked || isset($assigned[(int) $role['id']][(int) $perm['id']]); ?>
                            <div class="form-check form-check-inline small">
                                <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= (int) $perm['id'] ?>" id="p<?= (int) $role['id'] ?>_<?= (int) $perm['id'] ?>"<?= checked($on) ?><?= $locked ? ' disabled' : '' ?>>
                                <label class="form-check-label" for="p<?= (int) $role['id'] ?>_<?= (int) $perm['id'] ?>" title="<?= e($perm['slug']) ?>"><?= e($perm['name']) ?></label>
                            </div>
                        <?php endforeach; ?></div>
                    <?php endforeach; ?>
                    <?php if (!$locked): ?><button class="btn btn-primary btn-sm mt-2" type="submit" data-confirm="Update permissions for <?= e($role['name']) ?>? Changes apply immediately to all users with this role."><i class="fa-solid fa-floppy-disk me-1"></i>Save permissions</button><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

<div class="modal fade" id="roleModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
    <form method="post" action="<?= e(url('/roles')) ?>"><?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">New role</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Role name *</label><input class="form-control" name="name" required maxlength="60"></div>
            <div class="mb-3"><label class="form-label">Description</label><input class="form-control" name="description" maxlength="255"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Create</button></div>
    </form>
</div></div></div>
