<div class="page-header"><div><h1>Message Templates</h1><div class="subtitle">Placeholders: {patient_name} {report_number} {secure_download_link} {link_expires_at} {lab_name} {lab_phone} {patient_code} {portal_url} {otp} {user_name} {reset_link}</div></div></div>
<div class="alert alert-info small"><i class="fa-brands fa-whatsapp me-1"></i><strong>WhatsApp:</strong> business-initiated messages must use a template approved in Meta Business Manager. Enter the exact approved template name and language, and list the body variables ({{1}}, {{2}}...) in order as placeholder names.
    <br><i class="fa-solid fa-comment-sms me-1"></i><strong>SMS (India):</strong> the text must match your DLT-registered template exactly; enter its DLT template ID.</div>
<div class="row g-3">
<?php foreach ($templates as $t): ?>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between"><span><i class="fa-<?= $t['channel'] === 'whatsapp' ? 'brands fa-whatsapp text-success' : ($t['channel'] === 'sms' ? 'solid fa-comment-sms text-primary' : 'solid fa-envelope') ?> me-1"></i><?= e($t['name']) ?></span><span class="code small"><?= e($t['event']) ?></span></div>
        <div class="card-body"><form method="post" action="<?= e(url('/notification-templates/' . $t['id'])) ?>"><?= csrf_field() ?>
            <?php if ($t['channel'] === 'email'): ?><div class="mb-2"><label class="form-label small">Subject</label><input class="form-control form-control-sm" name="subject" value="<?= e($t['subject']) ?>"></div><?php endif; ?>
            <div class="mb-2"><label class="form-label small">Body<?= $t['channel'] === 'email' ? ' (HTML)' : '' ?></label><textarea class="form-control form-control-sm code" name="body" rows="<?= $t['channel'] === 'email' ? 6 : 4 ?>" required><?= e($t['body']) ?></textarea></div>
            <?php if ($t['channel'] === 'whatsapp'): ?>
            <div class="row g-2 mb-2">
                <div class="col-md-5"><label class="form-label small">Approved template name</label><input class="form-control form-control-sm" name="wa_template_name" value="<?= e($t['wa_template_name']) ?>" pattern="[a-z0-9_]+"></div>
                <div class="col-md-2"><label class="form-label small">Lang</label><input class="form-control form-control-sm" name="wa_language" value="<?= e($t['wa_language']) ?>"></div>
                <div class="col-md-5"><label class="form-label small">Variables in order</label><input class="form-control form-control-sm" name="wa_params" value="<?= e(implode(',', json_decode((string) $t['wa_params'], true) ?: [])) ?>"></div>
            </div>
            <?php endif; ?>
            <?php if ($t['channel'] === 'sms'): ?><div class="mb-2"><label class="form-label small">DLT template ID</label><input class="form-control form-control-sm" name="dlt_template_id" value="<?= e($t['dlt_template_id']) ?>"></div><?php endif; ?>
            <input type="hidden" name="is_active" value="0"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ta<?= (int) $t['id'] ?>"<?= checked($t['is_active']) ?>><label class="form-check-label small" for="ta<?= (int) $t['id'] ?>">Active</label></div>
            <button class="btn btn-primary btn-sm">Save template</button>
        </form></div></div></div>
<?php endforeach; ?>
</div>
