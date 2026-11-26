<div class="page-header"><div><h1>Database Backups</h1><div class="subtitle">Compressed SQL dumps stored in storage/backups (not web accessible)</div></div>
    <form method="post" action="<?= e(url('/backups')) ?>"><?= csrf_field() ?><button class="btn btn-primary btn-sm"><i class="fa-solid fa-database me-1"></i>Create backup now</button></form></div>
<div class="alert alert-info small">
    <strong>Restore</strong> (from a server shell, after stopping access to the application): <span class="code">php bin/restore.php storage/backups/&lt;file&gt;.sql.gz --force</span><br>
    Also copy <span class="code">storage/uploads</span> (logo, signatures) and <span class="code">storage/reports</span> (archived finalized PDFs) to your off-site backup. Schedule <span class="code">php bin/backup.php</span> daily via cron and keep copies off the server.
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>File</th><th>Created</th><th class="text-end">Size</th><th class="text-end">Actions</th></tr></thead><tbody>
    <?php foreach ($backups as $b): ?>
        <tr><td class="code small"><?= e($b['name']) ?></td><td class="small"><?= e(fmt_datetime(date('Y-m-d H:i:s', $b['time']))) ?></td><td class="text-end small"><?= e(number_format($b['size'] / 1024, 1)) ?> KB</td>
            <td class="text-end text-nowrap"><a class="btn btn-sm btn-light" href="<?= e(url('/backups/download', ['name' => $b['name']])) ?>"><i class="fa-solid fa-download"></i></a>
                <form class="d-inline" method="post" action="<?= e(url('/backups/delete')) ?>" data-confirm="Delete backup <?= e($b['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="name" value="<?= e($b['name']) ?>"><button class="btn btn-sm btn-light text-danger"><i class="fa-solid fa-trash"></i></button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$backups): ?><tr><td colspan="4"><div class="empty-state"><i class="fa-solid fa-database"></i>No backups yet</div></td></tr><?php endif; ?>
    </tbody></table></div></div>
