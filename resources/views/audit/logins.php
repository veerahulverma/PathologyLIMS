<div class="page-header"><div><h1>Login Activity</h1><div class="subtitle">Staff and patient sign-in attempts (used for brute-force protection)</div></div></div>
<div class="card">
    <div class="card-body border-bottom filter-bar"><form class="row g-2" method="get">
        <div class="col-md-3"><input class="form-control" name="identifier" value="<?= e($_GET['identifier'] ?? '') ?>" placeholder="Email / mobile / patient ID"></div>
        <div class="col-md-2"><select class="form-select" name="guard"><option value="">Staff &amp; patients</option><option value="staff"<?= selected('staff', $_GET['guard'] ?? '') ?>>Staff</option><option value="patient"<?= selected('patient', $_GET['guard'] ?? '') ?>>Patients</option></select></div>
        <div class="col-md-2"><select class="form-select" name="success"><option value="">All results</option><option value="1"<?= selected('1', $_GET['success'] ?? '') ?>>Successful</option><option value="0"<?= selected('0', $_GET['success'] ?? '') ?>>Failed</option></select></div>
        <div class="col-6 col-md-2"><input class="form-control" type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>"></div>
        <div class="col-6 col-md-2"><input class="form-control" type="date" name="to" value="<?= e($_GET['to'] ?? '') ?>"></div>
        <div class="col-md-1"><button class="btn btn-outline-primary w-100"><i class="fa-solid fa-filter"></i></button></div>
    </form></div>
    <div class="table-responsive"><table class="table table-sm table-hover">
        <thead><tr><th>When</th><th>Portal</th><th>Identifier</th><th>User</th><th>Result</th><th>IP</th><th>Browser</th></tr></thead><tbody>
        <?php foreach ($p->items as $l): ?>
            <tr><td class="small text-nowrap"><?= e(fmt_datetime($l['created_at'])) ?></td><td><span class="badge bg-light text-dark"><?= e($l['guard']) ?></span></td><td class="small"><?= e($l['identifier']) ?></td><td class="small"><?= e($l['user_name'] ?? '-') ?></td>
                <td><?= $l['success'] ? '<span class="badge bg-success">Success</span>' : '<span class="badge bg-danger">' . e($l['failure_reason']) . '</span>' ?></td><td class="code small"><?= e($l['ip_address']) ?></td>
                <td class="small text-muted text-truncate" style="max-width: 260px;" title="<?= e($l['user_agent']) ?>"><?= e($l['user_agent']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <div class="card-footer bg-white"><?= $p->links($_GET) ?></div>
</div>
