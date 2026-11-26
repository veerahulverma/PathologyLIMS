<div class="page-header">
    <div><h1>Patients</h1><div class="subtitle"><?= ($_GET['archived'] ?? '') === '1' ? 'Archived patients' : 'Active patients' ?></div></div>
    <?php if (can('patients.create')): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/patients/create')) ?>"><i class="fa-solid fa-user-plus me-1"></i>Register patient</a><?php endif; ?>
</div>
<div class="card">
    <div class="card-body border-bottom filter-bar">
        <form class="row g-2" method="get">
            <div class="col-md-4"><input class="form-control" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Name, mobile, patient ID, email"></div>
            <div class="col-6 col-md-2"><input class="form-control" type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>" title="Registered from"></div>
            <div class="col-6 col-md-2"><input class="form-control" type="date" name="to" value="<?= e($_GET['to'] ?? '') ?>" title="Registered to"></div>
            <div class="col-md-2"><select class="form-select" name="doctor_id"><option value="">All doctors</option>
                <?php foreach ($doctors as $d): ?><option value="<?= (int) $d['id'] ?>"<?= selected($d['id'], $_GET['doctor_id'] ?? '') ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-outline-primary flex-fill"><i class="fa-solid fa-magnifying-glass"></i></button>
                <?php if (can('patients.delete')): ?>
                <a class="btn btn-light flex-fill" href="<?= e(url('/patients', ['archived' => ($_GET['archived'] ?? '') === '1' ? '' : '1'])) ?>" title="Toggle archived"><i class="fa-solid fa-box-archive"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Patient ID</th><th>Name</th><th>Age / Gender</th><th>Mobile</th><th>Referred by</th><th>Reports</th><th>Registered</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($p->items as $pt): ?>
            <tr>
                <td><a class="code" href="<?= e(url('/patients/' . $pt['id'])) ?>"><?= e($pt['patient_code']) ?></a></td>
                <td><strong><?= e(trim(($pt['title'] ? $pt['title'] . ' ' : '') . $pt['name'])) ?></strong></td>
                <td><?= e(\App\Services\ReferenceRangeService::ageText($pt['dob'], (int) $pt['age_years'], (int) $pt['age_months'], (int) $pt['age_days'])) ?> / <?= e(gender_label($pt['gender'])) ?></td>
                <td><?= e($pt['mobile']) ?></td>
                <td class="small"><?= e($pt['doctor_name'] ?? 'Self') ?></td>
                <td><span class="badge bg-light text-dark"><?= (int) $pt['reports_count'] ?></span></td>
                <td class="small text-muted"><?= e(fmt_date($pt['registered_at'])) ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-light" href="<?= e(url('/patients/' . $pt['id'])) ?>" title="View"><i class="fa-solid fa-eye"></i></a>
                    <?php if (can('patients.edit') && !$pt['anonymized_at']): ?><a class="btn btn-sm btn-light" href="<?= e(url('/patients/' . $pt['id'] . '/edit')) ?>" title="Edit"><i class="fa-solid fa-pen"></i></a><?php endif; ?>
                    <?php if (can('reports.create') && !$pt['archived_at']): ?><a class="btn btn-sm btn-primary" href="<?= e(url('/reports/create?patient_id=' . $pt['id'])) ?>" title="New report"><i class="fa-solid fa-file-circle-plus"></i></a><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$p->items): ?><tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-hospital-user"></i>No patients found</div></td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <div class="card-footer bg-white"><?= $p->links($_GET) ?></div>
</div>
