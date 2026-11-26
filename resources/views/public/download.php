<h2 class="h6 text-center text-muted mb-3"><i class="fa-solid fa-shield-halved me-1"></i>Secure report download</h2>
<?php if (!$check['ok']): ?>
    <?php $msg = match ($check['reason'] ?? 'invalid') {
        'expired'     => 'This download link has expired.',
        'used'        => 'This download link has already been used. For your security each link works only once.',
        'revoked'     => 'This download link is no longer valid.',
        'unavailable' => 'This report is currently not available for download.',
        default       => 'This download link is invalid.',
    }; ?>
    <div class="alert alert-warning"><?= e($msg) ?></div>
    <p class="small text-muted">You can view all your reports any time in the patient portal, or contact the laboratory at <?= e((string) setting('lab_phone')) ?> for a new link.</p>
    <a class="btn btn-primary w-100" href="<?= e(url('/portal/login')) ?>">Go to patient portal</a>
<?php else: ?>
    <p class="text-center mb-3">Report <strong><?= e($check['token']['report_number']) ?></strong> is ready.</p>
    <form method="post" action="<?= e(url('/r/' . $token)) ?>" data-no-loading="1">
        <?= csrf_field() ?>
        <?php if ($needsVerification): ?>
        <div class="mb-3">
            <label class="form-label" for="mobile_last4">Enter the last 4 digits of your registered mobile number</label>
            <input class="form-control text-center fs-5" id="mobile_last4" name="mobile_last4" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" required autocomplete="off">
        </div>
        <?php endif; ?>
        <button class="btn btn-success w-100" type="submit"><i class="fa-solid fa-file-arrow-down me-1"></i> Download PDF report</button>
    </form>
    <p class="small text-muted mt-3 mb-0"><i class="fa-solid fa-circle-info me-1"></i>This link can be used <strong>only once</strong> and expires on <?= e(fmt_datetime($check['token']['expires_at'])) ?>. Save the PDF after downloading.</p>
<?php endif; ?>
