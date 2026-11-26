<div class="page-header"><div><h1>Audit Trail</h1><div class="subtitle">Append-only record of every significant action</div></div></div>
<div class="card">
    <div class="card-body border-bottom filter-bar"><form class="row g-2" method="get">
        <div class="col-md-3"><input class="form-control" name="action" value="<?= e($_GET['action'] ?? '') ?>" placeholder="Action e.g. report."></div>
        <div class="col-md-2"><select class="form-select" name="entity_type"><option value="">All entities</option><?php foreach ($entities as $en): ?><option<?= selected($en, $_GET['entity_type'] ?? '') ?>><?= e($en) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><select class="form-select" name="user_id"><option value="">All users</option><?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"<?= selected($u['id'], $_GET['user_id'] ?? '') ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-6 col-md-2"><input class="form-control" type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>"></div>
        <div class="col-6 col-md-2"><input class="form-control" type="date" name="to" value="<?= e($_GET['to'] ?? '') ?>"></div>
        <div class="col-md-1"><button class="btn btn-outline-primary w-100"><i class="fa-solid fa-filter"></i></button></div>
    </form></div>
    <div class="table-responsive"><table class="table table-sm table-hover">
        <thead><tr><th>When</th><th>User</th><th>Action</th><th>Entity</th><th>Description</th><th>IP</th><th></th></tr></thead><tbody>
        <?php foreach ($p->items as $a): ?>
            <tr><td class="small text-nowrap"><?= e(fmt_datetime($a['created_at'])) ?></td><td class="small"><?= e($a['user_name'] ?? 'System') ?></td><td class="code small"><?= e($a['action']) ?></td>
                <td class="small"><?= e($a['entity_type']) ?><?= $a['entity_id'] ? ' #' . (int) $a['entity_id'] : '' ?></td><td class="small"><?= e($a['description']) ?></td><td class="code small"><?= e($a['ip_address']) ?></td>
                <td><?php if ($a['old_values'] || $a['new_values']): ?><button class="btn btn-sm btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#ad<?= (int) $a['id'] ?>"><i class="fa-solid fa-code-compare"></i></button><?php endif; ?></td></tr>
            <?php if ($a['old_values'] || $a['new_values']): ?>
            <tr class="collapse" id="ad<?= (int) $a['id'] ?>"><td colspan="7"><div class="row g-2"><div class="col-md-6"><div class="small fw-semibold">Before</div><pre class="json"><?= e(json_encode(json_decode((string) $a['old_values']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre></div>
                <div class="col-md-6"><div class="small fw-semibold">After</div><pre class="json"><?= e(json_encode(json_decode((string) $a['new_values']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre></div></div></td></tr>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if (!$p->items): ?><tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-clipboard-list"></i>No entries</div></td></tr><?php endif; ?>
        </tbody></table></div>
    <div class="card-footer bg-white"><?= $p->links($_GET) ?></div>
</div>
