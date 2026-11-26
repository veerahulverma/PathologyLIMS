<div class="page-header">
    <div><h1>Users</h1><div class="subtitle">Staff accounts and their roles</div></div>
    <?php if (can('users.manage')): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/users/create')) ?>"><i class="fa-solid fa-user-plus me-1"></i>Add user</a><?php endif; ?>
</div>
<div class="card">
    <div class="card-body border-bottom filter-bar">
        <form class="row g-2" method="get">
            <div class="col-md-5"><input class="form-control" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search name, email, mobile"></div>
            <div class="col-md-4"><select class="form-select" name="role_id" data-autosubmit><option value="">All roles</option>
                <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"<?= selected($r['id'], $_GET['role_id'] ?? '') ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><button class="btn btn-outline-primary w-100"><i class="fa-solid fa-filter me-1"></i>Filter</button></div>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last login</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($p->items as $u): ?>
            <tr>
                <td><strong><?= e($u['name']) ?></strong><div class="small text-muted"><?= e($u['designation']) ?></div></td>
                <td><?= e($u['email']) ?><div class="small text-muted"><?= e($u['mobile']) ?></div></td>
                <td><span class="badge bg-soft-primary"><?= e($u['role_name']) ?></span></td>
                <td><?= (int) $u['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
                <td class="small text-muted"><?= e(fmt_datetime($u['last_login_at'])) ?: 'Never' ?></td>
                <td class="text-end text-nowrap">
                    <?php if (can('users.manage') && ($u['role_slug'] !== 'super_admin' || \App\Core\Auth::isSuperAdmin())): ?>
                        <a class="btn btn-sm btn-light" href="<?= e(url('/users/' . $u['id'] . '/edit')) ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                        <?php if ((int) $u['id'] !== \App\Core\Auth::id()): ?>
                        <form class="d-inline" method="post" action="<?= e(url('/users/' . $u['id'] . '/toggle')) ?>" data-confirm="<?= (int) $u['is_active'] ? 'Deactivate this user? They will no longer be able to log in.' : 'Activate this user?' ?>"><?= csrf_field() ?>
                            <button class="btn btn-sm btn-light" title="<?= (int) $u['is_active'] ? 'Deactivate' : 'Activate' ?>"><i class="fa-solid <?= (int) $u['is_active'] ? 'fa-user-slash text-danger' : 'fa-user-check text-success' ?>"></i></button>
                        </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$p->items): ?><tr><td colspan="6"><div class="empty-state"><i class="fa-solid fa-users"></i>No users found</div></td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <div class="card-footer bg-white"><?= $p->links($_GET) ?></div>
</div>
