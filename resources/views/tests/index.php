<div class="page-header">
    <div><h1>Tests</h1><div class="subtitle">Test catalogue - parameters and reference ranges are fully configurable</div></div>
    <?php if (can('tests.manage')): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/tests/create')) ?>"><i class="fa-solid fa-plus me-1"></i>Add test</a><?php endif; ?>
</div>
<div class="card">
    <div class="card-body border-bottom filter-bar"><form class="row g-2" method="get">
        <div class="col-md-4"><input class="form-control" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search test name or code"></div>
        <div class="col-md-3"><select class="form-select" name="category_id" data-autosubmit><option value="">All categories</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $_GET['category_id'] ?? '') ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><select class="form-select" name="status" data-autosubmit><option value="">Active &amp; inactive</option>
            <option value="active"<?= selected('active', $_GET['status'] ?? '') ?>>Active only</option><option value="inactive"<?= selected('inactive', $_GET['status'] ?? '') ?>>Inactive only</option></select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100"><i class="fa-solid fa-magnifying-glass"></i></button></div>
    </form></div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Code</th><th>Test</th><th>Category</th><th>Sample</th><th>TAT</th><th class="text-end">Price</th><th>Params</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($p->items as $t): ?>
            <tr>
                <td class="code"><?= e($t['code']) ?></td>
                <td><a href="<?= e(url('/tests/' . $t['id'])) ?>"><strong><?= e($t['name']) ?></strong></a></td>
                <td class="small"><?= e($t['category_name']) ?></td>
                <td class="small"><?= e($t['sample_type']) ?><div class="text-muted"><?= e($t['container_type']) ?></div></td>
                <td class="small"><?= e($t['processing_time']) ?></td>
                <td class="text-end"><?= e(money($t['price'])) ?></td>
                <td><span class="badge bg-light text-dark"><?= (int) $t['params_count'] ?></span></td>
                <td><?= (int) $t['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-light" href="<?= e(url('/tests/' . $t['id'])) ?>" title="Parameters & ranges"><i class="fa-solid fa-sliders"></i></a>
                    <?php if (can('tests.manage')): ?>
                    <a class="btn btn-sm btn-light" href="<?= e(url('/tests/' . $t['id'] . '/edit')) ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                    <form class="d-inline" method="post" action="<?= e(url('/tests/' . $t['id'] . '/toggle')) ?>"><?= csrf_field() ?>
                        <button class="btn btn-sm btn-light" title="<?= (int) $t['is_active'] ? 'Deactivate' : 'Activate' ?>"><i class="fa-solid fa-power-off <?= (int) $t['is_active'] ? 'text-success' : 'text-muted' ?>"></i></button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$p->items): ?><tr><td colspan="9"><div class="empty-state"><i class="fa-solid fa-flask"></i>No tests found</div></td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <div class="card-footer bg-white"><?= $p->links($_GET) ?></div>
</div>
