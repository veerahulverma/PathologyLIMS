<div class="page-header">
    <div><h1>Referring Doctors</h1><div class="subtitle">Doctors who refer patients to the laboratory</div></div>
    <?php if (can('doctors.manage')): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/doctors/create')) ?>"><i class="fa-solid fa-plus me-1"></i>Add doctor</a><?php endif; ?>
</div>
<div class="card">
    <div class="card-body border-bottom filter-bar"><form class="row g-2" method="get">
        <div class="col-md-6"><input class="form-control" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search name, mobile, hospital"></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100"><i class="fa-solid fa-magnifying-glass"></i> Search</button></div>
    </form></div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Name</th><th>Qualification</th><th>Hospital / Clinic</th><th>Mobile</th><th>Patients</th><th>Reports</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($p->items as $d): ?>
            <tr>
                <td><a href="<?= e(url('/doctors/' . $d['id'])) ?>"><strong><?= e($d['name']) ?></strong></a><div class="small text-muted"><?= e($d['specialization']) ?></div></td>
                <td class="small"><?= e($d['qualification']) ?></td><td class="small"><?= e($d['hospital']) ?></td><td><?= e($d['mobile']) ?></td>
                <td><?= (int) $d['patients_count'] ?></td><td><?= (int) $d['reports_count'] ?></td>
                <td><?= (int) $d['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-light" href="<?= e(url('/doctors/' . $d['id'])) ?>" title="Reports & revenue"><i class="fa-solid fa-chart-simple"></i></a>
                    <?php if (can('doctors.manage')): ?>
                        <a class="btn btn-sm btn-light" href="<?= e(url('/doctors/' . $d['id'] . '/edit')) ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                        <form class="d-inline" method="post" action="<?= e(url('/doctors/' . $d['id'] . '/toggle')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="Toggle status"><i class="fa-solid fa-power-off"></i></button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$p->items): ?><tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-user-doctor"></i>No doctors yet</div></td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <div class="card-footer bg-white"><?= $p->links($_GET) ?></div>
</div>
