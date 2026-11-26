<?php
use App\Services\Settings;
[$label, $icon, $fields] = $sections[$section];
$iconClass = fn ($i) => (str_starts_with($i, 'fa-whatsapp') ? 'fa-brands ' : 'fa-solid ') . $i;
?>
<div class="page-header"><div><h1>Settings</h1><div class="subtitle">Laboratory configuration and integrations</div></div></div>
<div class="row g-3">
    <div class="col-lg-3">
        <div class="list-group">
            <?php foreach ($sections as $key => $s): ?>
                <a class="list-group-item list-group-item-action<?= $key === $section ? ' active' : '' ?>" href="<?= e(url('/settings/' . $key)) ?>"><i class="<?= e($iconClass($s[1])) ?> fa-fw me-2"></i><?= e($s[0]) ?></a>
            <?php endforeach; ?>
            <?php if (can('settings.design')): ?><a class="list-group-item list-group-item-action" href="<?= e(url('/report-templates')) ?>"><i class="fa-solid fa-palette fa-fw me-2"></i>Report designer</a><?php endif; ?>
            <?php if (can('notifications.manage')): ?><a class="list-group-item list-group-item-action" href="<?= e(url('/notification-templates')) ?>"><i class="fa-solid fa-message fa-fw me-2"></i>Message templates</a><?php endif; ?>
            <?php if (can('tests.view')): ?><a class="list-group-item list-group-item-action" href="<?= e(url('/test-categories')) ?>"><i class="fa-solid fa-layer-group fa-fw me-2"></i>Test categories</a><?php endif; ?>
            <?php if (can('roles.manage')): ?><a class="list-group-item list-group-item-action" href="<?= e(url('/roles')) ?>"><i class="fa-solid fa-user-shield fa-fw me-2"></i>User permissions</a><?php endif; ?>
            <?php if (can('backup.manage')): ?><a class="list-group-item list-group-item-action" href="<?= e(url('/backups')) ?>"><i class="fa-solid fa-database fa-fw me-2"></i>Backups</a><?php endif; ?>
        </div>
    </div>
    <div class="col-lg-9">
        <?php if (in_array($section, ['whatsapp', 'sms', 'email'], true)): ?>
            <?php $drv = $section === 'email' ? $driver['mail'] : $driver['notification']; $live = $section === 'email' ? $drv === 'smtp' : $drv === 'live'; ?>
            <div class="alert <?= $live ? 'alert-success' : 'alert-warning' ?> small">
                <i class="fa-solid fa-plug me-1"></i>Transport mode: <strong><?= e($drv) ?></strong>.
                <?= $live ? 'Messages are sent to the real provider using the credentials below.'
                    : 'Messages are only written to storage/logs (no real delivery). Set ' . ($section === 'email' ? 'MAIL_DRIVER=smtp' : 'NOTIFICATION_DRIVER=live') . ' in .env for production.' ?>
            </div>
        <?php endif; ?>
        <?php if ($section === 'whatsapp'): ?>
            <div class="alert alert-info small">Webhook callback URL for delivery status (Meta App → WhatsApp → Configuration): <span class="code"><?= e($webhookUrl) ?></span>
                <button class="btn btn-sm btn-link p-0 ms-1" type="button" data-copy="<?= e($webhookUrl) ?>"><i class="fa-regular fa-copy"></i></button></div>
        <?php endif; ?>
        <div class="card"><div class="card-header"><i class="<?= e($iconClass($icon)) ?> me-1"></i><?= e($label) ?></div><div class="card-body">
            <form method="post" action="<?= e(url('/settings/' . $section)) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
                <div class="row g-3">
                <?php foreach ($fields as $key => $f): [$flabel, $type] = $f; $val = (string) Settings::get($key, ''); ?>
                    <?php if ($type === 'bool'): ?>
                        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="<?= e($key) ?>" value="1" id="<?= e($key) ?>"<?= checked($val === '1') ?>>
                            <label class="form-check-label" for="<?= e($key) ?>"><?= e($flabel) ?></label></div></div>
                    <?php elseif ($type === 'textarea'): ?>
                        <div class="col-12"><label class="form-label" for="<?= e($key) ?>"><?= e($flabel) ?></label><textarea class="form-control" name="<?= e($key) ?>" id="<?= e($key) ?>" rows="3"><?= e($val) ?></textarea></div>
                    <?php elseif ($type === 'select'): ?>
                        <div class="col-md-6"><label class="form-label" for="<?= e($key) ?>"><?= e($flabel) ?></label><select class="form-select" name="<?= e($key) ?>" id="<?= e($key) ?>">
                            <?php foreach ($f[3] as $ok => $ol): ?><option value="<?= e($ok) ?>"<?= selected($ok, $val) ?>><?= e($ol) ?></option><?php endforeach; ?></select></div>
                    <?php elseif ($type === 'template'): ?>
                        <div class="col-md-6"><label class="form-label"><?= e($flabel) ?></label><select class="form-select" name="<?= e($key) ?>">
                            <?php foreach ($templates as $t): ?><option value="<?= (int) $t['id'] ?>"<?= selected($t['id'], $val) ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
                    <?php elseif ($type === 'channels'): $sel = explode(',', $val); ?>
                        <div class="col-12"><label class="form-label d-block"><?= e($flabel) ?></label>
                            <?php foreach (\App\Services\Notifications\NotificationService::CHANNELS as $ck => $cl): ?>
                                <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="<?= e($key) ?>[]" value="<?= e($ck) ?>" id="ch_<?= e($ck) ?>"<?= checked(in_array($ck, $sel, true)) ?>><label class="form-check-label" for="ch_<?= e($ck) ?>"><?= e($cl) ?></label></div>
                            <?php endforeach; ?></div>
                    <?php elseif ($type === 'secret'): $has = Settings::hasValue($key); ?>
                        <div class="col-md-6"><label class="form-label" for="<?= e($key) ?>"><?= e($flabel) ?> <i class="fa-solid fa-lock text-muted small" title="Encrypted at rest"></i></label>
                            <input class="form-control" type="password" name="<?= e($key) ?>" id="<?= e($key) ?>" autocomplete="new-password" placeholder="<?= $has ? '•••••••• (saved - leave blank to keep)' : 'Not set' ?>">
                            <?php if ($has): ?><div class="form-check small mt-1"><input class="form-check-input" type="checkbox" name="<?= e($key) ?>_clear" value="1" id="<?= e($key) ?>_clear"><label class="form-check-label" for="<?= e($key) ?>_clear">Clear saved value</label></div><?php endif; ?></div>
                    <?php elseif ($type === 'image'): ?>
                        <div class="col-md-6"><label class="form-label"><?= e($flabel) ?></label>
                            <?php $uri = \App\Services\PdfService::imageDataUri($val); if ($uri): ?><div class="mb-2"><img src="<?= e($uri) ?>" alt="" style="max-height: 60px; max-width: 200px;" class="border rounded p-1 bg-white"></div><?php endif; ?>
                            <input class="form-control" type="file" name="<?= e($key) ?>" accept="image/png,image/jpeg">
                            <?php if ($uri): ?><div class="form-check small mt-1"><input class="form-check-input" type="checkbox" name="<?= e($key) ?>_remove" value="1" id="<?= e($key) ?>_rm"><label class="form-check-label" for="<?= e($key) ?>_rm">Remove</label></div><?php endif; ?></div>
                    <?php else: ?>
                        <div class="col-md-6"><label class="form-label" for="<?= e($key) ?>"><?= e($flabel) ?></label><input class="form-control" type="<?= $type === 'number' ? 'number' : 'text' ?>" <?= $type === 'number' ? 'step="any"' : '' ?> name="<?= e($key) ?>" id="<?= e($key) ?>" value="<?= e($val) ?>"></div>
                    <?php endif; ?>
                <?php endforeach; ?>
                </div>
                <button class="btn btn-primary mt-3"><i class="fa-solid fa-floppy-disk me-1"></i>Save settings</button>
            </form>
        </div></div>

        <?php if (in_array($section, ['whatsapp', 'sms', 'email'], true)): ?>
        <div class="card mt-3"><div class="card-header">Send a test message</div><div class="card-body">
            <form method="post" action="<?= e(url('/settings-test/' . $section)) ?>" class="row g-2"><?= csrf_field() ?>
                <div class="col-md-6"><input class="form-control" name="recipient" required placeholder="<?= $section === 'email' ? 'you@example.com' : '10-digit mobile e.g. 98XXXXXXXX' ?>"></div>
                <div class="col-md-3"><button class="btn btn-outline-primary w-100"><i class="fa-solid fa-paper-plane me-1"></i>Send test</button></div>
            </form>
            <div class="form-text"><?= $section === 'whatsapp' ? 'Uses Meta\'s pre-approved "hello_world" template when template mode is on.' : 'Uses the saved settings. Do not use real patient data for testing.' ?></div>
        </div></div>
        <?php endif; ?>
    </div>
</div>
