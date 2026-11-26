<?php
/** Shared patient fields. $pt = existing patient array or [] ; $doctors list ; $compact = modal mode */
$pt = $pt ?? [];
$compact = $compact ?? false;
$v = fn ($k, $d = '') => old($k, $pt[$k] ?? $d);
?>
<div class="row g-3">
    <div class="col-4 col-md-2"><label class="form-label">Title</label>
        <select class="form-select" name="title"><?php foreach (\App\Services\PatientService::TITLES as $t): ?><option value="<?= e($t) ?>"<?= selected($t, $v('title')) ?>><?= e($t ?: '-') ?></option><?php endforeach; ?></select></div>
    <div class="col-8 col-md-<?= $compact ? 10 : 6 ?>"><label class="form-label">Patient name *</label><input class="form-control" name="name" value="<?= e($v('name')) ?>" required maxlength="150" autocomplete="off"></div>
    <div class="col-md-<?= $compact ? 4 : 4 ?>"><label class="form-label">Gender *</label>
        <select class="form-select" name="gender" required><option value="">Select</option>
            <?php foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($k, $v('gender')) ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">Date of birth</label><input class="form-control" type="date" name="dob" value="<?= e($v('dob')) ?>" max="<?= date('Y-m-d') ?>"></div>
    <div class="col-md-<?= $compact ? 4 : 4 ?>"><label class="form-label">Age (if DOB unknown)</label>
        <div class="input-group">
            <input class="form-control" type="number" name="age_years" min="0" max="130" value="<?= e($v('age_years')) ?>" placeholder="Y">
            <input class="form-control" type="number" name="age_months" min="0" max="11" value="<?= e($v('age_months') ?: '') ?>" placeholder="M">
            <input class="form-control" type="number" name="age_days" min="0" max="31" value="<?= e($v('age_days') ?: '') ?>" placeholder="D">
        </div></div>
    <div class="col-md-4"><label class="form-label">Mobile *</label><input class="form-control" name="mobile" value="<?= e($v('mobile')) ?>" required inputmode="tel" maxlength="15" pattern="\+?[0-9\s-]{10,15}"></div>
    <div class="col-md-4"><label class="form-label">WhatsApp number</label><input class="form-control" name="whatsapp" value="<?= e($v('whatsapp')) ?>" inputmode="tel" maxlength="15" placeholder="Same as mobile"></div>
    <div class="col-md-4"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($v('email')) ?>"></div>
    <div class="col-md-<?= $compact ? 12 : 6 ?>"><label class="form-label">Referring doctor</label>
        <select class="form-select" name="referring_doctor_id"><option value="">Self / Walk-in</option>
            <?php foreach ($doctors as $d): ?><option value="<?= (int) $d['id'] ?>"<?= selected($d['id'], $v('referring_doctor_id')) ?>><?= e($d['name']) ?><?= $d['qualification'] ? ' (' . e($d['qualification']) . ')' : '' ?></option><?php endforeach; ?></select></div>
    <?php if (!$compact): ?>
    <div class="col-md-6"><label class="form-label">City</label><input class="form-control" name="city" value="<?= e($v('city')) ?>" maxlength="100"></div>
    <div class="col-12"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2" maxlength="500"><?= e($v('address')) ?></textarea></div>
    <div class="col-12"><label class="form-label">Medical history (optional)</label><textarea class="form-control" name="medical_history" rows="2" maxlength="5000" placeholder="Known conditions, medications, allergies..."><?= e($v('medical_history')) ?></textarea></div>
    <div class="col-12"><label class="form-label d-block">Notification preferences</label>
        <?php foreach (['notify_whatsapp' => 'WhatsApp', 'notify_sms' => 'SMS', 'notify_email' => 'Email'] as $k => $l): ?>
            <input type="hidden" name="<?= $k ?>" value="0">
            <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1" id="<?= $k ?>"<?= checked($v($k, 1)) ?>><label class="form-check-label" for="<?= $k ?>"><?= $l ?></label></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if (empty($pt['consent_given'])): ?>
    <div class="col-12">
        <div class="alert alert-info small mb-0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="consent_given" value="1" id="consent<?= $compact ? 'Q' : '' ?>" required>
                <label class="form-check-label" for="consent<?= $compact ? 'Q' : '' ?>"><strong>Patient consent recorded *</strong> - <?= e((string) setting('consent_text', '')) ?></label>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
