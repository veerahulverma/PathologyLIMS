<?php $p = $patient; ?>
<div class="row justify-content-center"><div class="col-lg-7">
<div class="card"><div class="card-header d-flex justify-content-between"><span>My profile</span><a class="small" href="<?= e(url('/portal/password')) ?>">Change password</a></div><div class="card-body">
    <dl class="dl-grid">
        <dt>Patient ID</dt><dd><?= e($p['patient_code']) ?></dd>
        <dt>Name</dt><dd><?= e(trim(($p['title'] ? $p['title'] . ' ' : '') . $p['name'])) ?></dd>
        <dt>Age / Gender</dt><dd><?= e(\App\Services\ReferenceRangeService::ageText($p['dob'], (int) $p['age_years'], (int) $p['age_months'], (int) $p['age_days'])) ?> / <?= e(gender_label($p['gender'])) ?></dd>
        <dt>Date of birth</dt><dd><?= e(fmt_date($p['dob'])) ?: '-' ?></dd>
        <dt>Mobile</dt><dd><?= e($p['mobile']) ?></dd>
        <dt>Email</dt><dd><?= e($p['email']) ?: '-' ?></dd>
        <dt>Address</dt><dd><?= e(trim($p['address'] . ' ' . $p['city'])) ?: '-' ?></dd>
        <dt>Referring doctor</dt><dd><?= e($p['doctor_name'] ?? 'Self') ?></dd>
        <dt>Consent</dt><dd><?= $p['consent_given'] ? 'Given on ' . e(fmt_datetime($p['consent_at'])) : 'Not recorded' ?></dd>
    </dl>
    <p class="small text-muted mb-0">To correct your details, or to request access, correction or erasure of your personal data under the DPDP Act, 2023, please contact the laboratory at <?= e((string) setting('lab_phone')) ?> / <?= e((string) setting('lab_email')) ?>.</p>
</div></div>
</div></div>
