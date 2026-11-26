<h2 class="h6 text-center text-muted mb-3">Report authenticity check</h2>
<?php if (!$row): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> No report matches this QR code. The document may not be genuine.</div>
<?php elseif ($row['status'] === 'cancelled'): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-ban me-1"></i> Report <strong><?= e($row['report_number']) ?></strong> has been <strong>cancelled</strong> by the laboratory and is not valid.</div>
<?php elseif ($row['status'] !== 'finalized'): ?>
    <div class="alert alert-warning"><i class="fa-solid fa-hourglass-half me-1"></i> Report <strong><?= e($row['report_number']) ?></strong> is not finalized. Printed copies are drafts and are not valid.</div>
<?php else: ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check me-1"></i> This is a genuine report issued by <?= e((string) setting('lab_name')) ?>.</div>
    <dl class="dl-grid">
        <dt>Report no.</dt><dd><?= e($row['report_number']) ?></dd>
        <dt>Patient</dt><dd><?= e($masked) ?></dd>
        <dt>Finalized on</dt><dd><?= e(fmt_datetime($row['finalized_at'])) ?></dd>
        <dt>Version</dt><dd>v<?= (int) $row['current_version'] ?><?= (int) $row['current_version'] > 1 ? ' (amended - only this version is valid)' : '' ?></dd>
    </dl>
    <p class="small text-muted mt-3 mb-0">Results are not shown here to protect patient privacy. Compare the details above with the printed report.</p>
<?php endif; ?>
