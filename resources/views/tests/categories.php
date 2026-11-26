<div class="page-header"><div><h1>Test Categories</h1><div class="subtitle">Each category can use its own report template</div></div>
    <?php if (can('tests.manage')): ?><button class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#newCat"><i class="fa-solid fa-plus me-1"></i>Add category</button><?php endif; ?></div>
<?php if (can('tests.manage')): ?>
<div class="collapse mb-3" id="newCat"><div class="card"><div class="card-body">
    <form method="post" action="<?= e(url('/test-categories')) ?>" class="row g-2"><?= csrf_field() ?>
        <div class="col-md-3"><input class="form-control" name="name" placeholder="Category name *" required></div>
        <div class="col-md-3"><input class="form-control" name="department" placeholder="Department"></div>
        <div class="col-md-3"><select class="form-select" name="report_template_id"><option value="">Default template</option><?php foreach ($templates as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-1"><input class="form-control" type="number" name="sort_order" placeholder="#"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Add</button></div>
    </form>
</div></div></div>
<?php endif; ?>
<?php if (can('tests.manage')): foreach ($categories as $c): ?>
<form method="post" action="<?= e(url('/test-categories/' . $c['id'])) ?>" id="cat<?= (int) $c['id'] ?>"><?= csrf_field() ?></form>
<?php endforeach; endif; ?>
<div class="card"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Name</th><th>Department</th><th>Report template</th><th>Order</th><th>Tests</th><th>Active</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($categories as $c): ?>
        <tr>
        <?php if (can('tests.manage')): ?>
            <td><input class="form-control form-control-sm" form="cat<?= (int) $c['id'] ?>" name="name" value="<?= e($c['name']) ?>" required></td>
            <td><input class="form-control form-control-sm" form="cat<?= (int) $c['id'] ?>" name="department" value="<?= e($c['department']) ?>"></td>
            <td><select class="form-select form-select-sm" form="cat<?= (int) $c['id'] ?>" name="report_template_id"><option value="">Default template</option>
                <?php foreach ($templates as $t): ?><option value="<?= (int) $t['id'] ?>"<?= selected($t['id'], $c['report_template_id']) ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></td>
            <td style="width:90px"><input class="form-control form-control-sm" type="number" form="cat<?= (int) $c['id'] ?>" name="sort_order" value="<?= (int) $c['sort_order'] ?>"></td>
            <td><a href="<?= e(url('/tests?category_id=' . $c['id'])) ?>"><?= (int) $c['tests_count'] ?></a></td>
            <td><input type="hidden" form="cat<?= (int) $c['id'] ?>" name="is_active" value="0"><input class="form-check-input" type="checkbox" form="cat<?= (int) $c['id'] ?>" name="is_active" value="1"<?= checked($c['is_active']) ?>></td>
            <td><button class="btn btn-sm btn-primary" form="cat<?= (int) $c['id'] ?>"><i class="fa-solid fa-floppy-disk"></i></button></td>
        <?php else: ?>
            <td><?= e($c['name']) ?></td><td><?= e($c['department']) ?></td><td><?= e($c['template_name'] ?? 'Default') ?></td><td><?= (int) $c['sort_order'] ?></td>
            <td><a href="<?= e(url('/tests?category_id=' . $c['id'])) ?>"><?= (int) $c['tests_count'] ?></a></td><td><?= $c['is_active'] ? 'Yes' : 'No' ?></td><td></td>
        <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody></table></div></div>
