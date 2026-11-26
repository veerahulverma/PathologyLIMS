<div class="page-header"><div><h1>Test Packages</h1><div class="subtitle">Bundled tests at a package price</div></div>
    <?php if (can('tests.manage')): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/packages/create')) ?>"><i class="fa-solid fa-plus me-1"></i>Add package</a><?php endif; ?></div>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Code</th><th>Package</th><th>Tests</th><th class="text-end">Individual total</th><th class="text-end">Package price</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($packages as $p): ?>
        <tr><td class="code"><?= e($p['code']) ?></td><td><strong><?= e($p['name']) ?></strong><div class="small text-muted"><?= e($p['description']) ?></div></td>
            <td class="small"><?= e($p['tests']) ?></td><td class="text-end text-muted"><s><?= e(money($p['mrp'])) ?></s></td><td class="text-end fw-semibold"><?= e(money($p['price'])) ?></td>
            <td><?= (int) $p['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
            <td class="text-end"><?php if (can('tests.manage')): ?><a class="btn btn-sm btn-light" href="<?= e(url('/packages/' . $p['id'] . '/edit')) ?>"><i class="fa-solid fa-pen"></i></a><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$packages): ?><tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-box-open"></i>No packages</div></td></tr><?php endif; ?>
    </tbody></table></div></div>
