<div class="page-header"><div><h1>Notification History</h1><div class="subtitle">WhatsApp, SMS and email delivery log. Message bodies never contain the secret download links.</div></div></div>
<div class="card">
    <div class="card-body border-bottom filter-bar"><form class="row g-2" method="get">
        <div class="col-md-3"><input class="form-control" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Recipient, report, patient"></div>
        <div class="col-md-2"><select class="form-select" name="channel"><option value="">All channels</option><?php foreach (['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($k, $_GET['channel'] ?? '') ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><select class="form-select" name="status"><option value="">All statuses</option><?php foreach (['pending', 'sent', 'delivered', 'read', 'failed'] as $s): ?><option value="<?= $s ?>"<?= selected($s, $_GET['status'] ?? '') ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><select class="form-select" name="event"><option value="">All events</option><?php foreach (['report_ready' => 'Report ready', 'registration' => 'Registration', 'otp' => 'OTP', 'password_reset' => 'Password reset'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($k, $_GET['event'] ?? '') ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100"><i class="fa-solid fa-filter"></i></button></div>
    </form></div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>#</th><th>When</th><th>Channel</th><th>Event</th><th>Recipient</th><th>Report / Patient</th><th>Status</th><th>Attempts</th><th></th></tr></thead><tbody>
        <?php foreach ($p->items as $n): ?>
            <tr><td><a href="<?= e(url('/notifications/' . $n['id'])) ?>"><?= (int) $n['id'] ?></a></td><td class="small"><?= e(fmt_datetime($n['created_at'])) ?></td>
                <td><i class="fa-<?= $n['channel'] === 'whatsapp' ? 'brands fa-whatsapp text-success' : ($n['channel'] === 'sms' ? 'solid fa-comment-sms text-primary' : 'solid fa-envelope text-secondary') ?> me-1"></i><?= e(ucfirst($n['channel'])) ?></td>
                <td class="code small"><?= e($n['event']) ?></td><td class="small"><?= e($n['channel'] === 'email' ? $n['recipient'] : mask_mobile($n['recipient'])) ?></td>
                <td class="small"><?php if ($n['report_id']): ?><a href="<?= e(url('/reports/' . $n['report_id'])) ?>"><?= e($n['report_number']) ?></a><br><?php endif; ?><?= e($n['patient_name']) ?></td>
                <td><?= status_badge($n['status']) ?><?php if ($n['last_error']): ?><div class="small text-danger text-truncate" style="max-width: 220px" title="<?= e($n['last_error']) ?>"><?= e($n['last_error']) ?></div><?php endif; ?></td>
                <td><?= (int) $n['attempts'] ?></td>
                <td class="text-end"><?php if ($n['status'] === 'failed' && in_array($n['event'], \App\Services\Notifications\NotificationService::RETRYABLE_EVENTS, true) && can('notifications.manage|reports.notify')): ?>
                    <form method="post" action="<?= e(url('/notifications/' . $n['id'] . '/retry')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-rotate-right me-1"></i>Retry</button></form><?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$p->items): ?><tr><td colspan="9"><div class="empty-state"><i class="fa-solid fa-paper-plane"></i>No notifications yet</div></td></tr><?php endif; ?>
        </tbody></table></div>
    <div class="card-footer bg-white"><?= $p->links($_GET) ?></div>
</div>
