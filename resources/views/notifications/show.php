<div class="page-header"><div><h1>Notification #<?= (int) $n['id'] ?> <?= status_badge($n['status']) ?></h1><div class="subtitle"><?= e(ucfirst($n['channel'])) ?> · <?= e($n['event']) ?> · <?= e(fmt_datetime($n['created_at'])) ?></div></div>
    <div class="d-flex gap-2"><?php if ($n['status'] === 'failed' && $retryable && can('notifications.manage|reports.notify')): ?>
        <form method="post" action="<?= e(url('/notifications/' . $n['id'] . '/retry')) ?>"><?= csrf_field() ?><button class="btn btn-primary btn-sm"><i class="fa-solid fa-rotate-right me-1"></i>Retry now</button></form><?php endif; ?>
        <a class="btn btn-light btn-sm" href="<?= e(url('/notifications')) ?>">Back</a></div></div>
<div class="row g-3">
    <div class="col-lg-5"><div class="card"><div class="card-body"><dl class="dl-grid small">
        <dt>Recipient</dt><dd><?= e($n['recipient']) ?></dd>
        <dt>Patient</dt><dd><?= e($n['patient_name'] ?? '-') ?></dd>
        <dt>Report</dt><dd><?= $n['report_id'] ? '<a href="' . e(url('/reports/' . $n['report_id'])) . '">' . e($n['report_number']) . '</a>' : '-' ?></dd>
        <dt>Provider</dt><dd><?= e($n['provider'] ?? '-') ?></dd>
        <dt>Provider msg ID</dt><dd class="code"><?= e($n['provider_message_id'] ?? '-') ?></dd>
        <dt>Attempts</dt><dd><?= (int) $n['attempts'] ?></dd>
        <dt>Sent at</dt><dd><?= e(fmt_datetime($n['sent_at'])) ?: '-' ?></dd>
        <dt>Delivered at</dt><dd><?= e(fmt_datetime($n['delivered_at'])) ?: '-' ?></dd>
        <dt>Last error</dt><dd class="text-danger"><?= e($n['last_error'] ?? '-') ?></dd>
    </dl>
    <?php if (!$retryable): ?><div class="alert alert-secondary small mb-0">This message carried a one-time secret (OTP / reset link) and cannot be re-sent. Ask the user to request a new one.</div><?php endif; ?>
    </div></div></div>
    <div class="col-lg-7">
        <div class="card mb-3"><div class="card-header">Message (stored redacted)</div><div class="card-body">
            <?php if ($n['subject']): ?><div class="fw-semibold mb-1"><?= e($n['subject']) ?></div><?php endif; ?>
            <div class="small text-pre"><?= e($n['channel'] === 'email' ? strip_tags((string) $n['body']) : $n['body']) ?></div></div></div>
        <div class="card"><div class="card-header">Delivery log</div><div class="table-responsive"><table class="table table-sm small mb-0">
            <thead><tr><th>When</th><th>Attempt</th><th>Status</th><th>HTTP</th><th>Error / response</th></tr></thead><tbody>
            <?php foreach ($logs as $l): ?><tr><td><?= e(fmt_datetime($l['created_at'])) ?></td><td><?= (int) $l['attempt_no'] ?: 'webhook' ?></td><td><?= status_badge($l['status']) ?></td><td><?= e($l['http_code']) ?></td>
                <td><?php if ($l['error']): ?><div class="text-danger"><?= e($l['error']) ?></div><?php endif; ?><details><summary>Response</summary><pre class="json mb-0"><?= e($l['response']) ?></pre></details></td></tr><?php endforeach; ?>
            </tbody></table></div></div>
    </div>
</div>
