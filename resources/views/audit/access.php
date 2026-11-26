<div class="page-header"><div><h1>Report Access Logs</h1><div class="subtitle">Every PDF view, print, portal download and one-time link attempt</div></div></div>
<div class="card">
    <div class="card-body border-bottom filter-bar"><form class="row g-2" method="get">
        <div class="col-md-3"><select class="form-select" name="access_type"><option value="">All access types</option>
            <?php foreach (['staff_pdf', 'staff_print', 'staff_version_pdf', 'portal_download', 'portal_denied', 'token_view', 'token_download'] as $t): ?><option<?= selected($t, $_GET['access_type'] ?? '') ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><select class="form-select" name="success"><option value="">All results</option><option value="1"<?= selected('1', $_GET['success'] ?? '') ?>>Allowed</option><option value="0"<?= selected('0', $_GET['success'] ?? '') ?>>Denied</option></select></div>
        <div class="col-6 col-md-3"><input class="form-control" type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>"></div>
        <div class="col-6 col-md-3"><input class="form-control" type="date" name="to" value="<?= e($_GET['to'] ?? '') ?>"></div>
        <div class="col-md-1"><button class="btn btn-outline-primary w-100"><i class="fa-solid fa-filter"></i></button></div>
    </form></div>
    <div class="table-responsive"><table class="table table-sm table-hover">
        <thead><tr><th>When</th><th>Report</th><th>Type</th><th>User</th><th>Result</th><th>IP</th><th>Browser</th></tr></thead><tbody>
        <?php foreach ($p->items as $l): ?>
            <tr><td class="small text-nowrap"><?= e(fmt_datetime($l['created_at'])) ?></td><td><?= $l['report_id'] ? '<a href="' . e(url('/reports/' . $l['report_id'])) . '">' . e($l['report_number']) . '</a>' : '-' ?></td>
                <td class="code small"><?= e($l['access_type']) ?></td><td class="small"><?= e($l['user_name'] ?? ($l['token_id'] ? 'One-time link' : '-')) ?></td>
                <td><?= $l['success'] ? '<span class="badge bg-success">Allowed</span>' : '<span class="badge bg-danger">' . e($l['reason'] ?: 'Denied') . '</span>' ?></td>
                <td class="code small"><?= e($l['ip_address']) ?></td><td class="small text-muted text-truncate" style="max-width: 240px;" title="<?= e($l['user_agent']) ?>"><?= e($l['user_agent']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <div class="card-footer bg-white"><?= $p->links($_GET) ?></div>
</div>
