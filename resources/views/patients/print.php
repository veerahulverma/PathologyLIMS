<?php $pt = $patient; ?>
<div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-3">
    <div><h4 class="mb-0"><?= e((string) setting('lab_name')) ?></h4><div class="small text-muted"><?= e((string) setting('lab_address')) ?> · <?= e((string) setting('lab_phone')) ?></div></div>
    <div class="text-end small">Printed <?= e(fmt_datetime(date('Y-m-d H:i:s'))) ?></div>
</div>
<h5>Patient Registration Details</h5>
<table class="table table-bordered table-sm">
    <tr><th style="width:30%">Patient ID</th><td><?= e($pt['patient_code']) ?></td></tr>
    <tr><th>Name</th><td><?= e(trim(($pt['title'] ? $pt['title'] . ' ' : '') . $pt['name'])) ?></td></tr>
    <tr><th>Age / Gender</th><td><?= e(\App\Services\ReferenceRangeService::ageText($pt['dob'], (int) $pt['age_years'], (int) $pt['age_months'], (int) $pt['age_days'])) ?> / <?= e(gender_label($pt['gender'])) ?></td></tr>
    <tr><th>Date of birth</th><td><?= e(fmt_date($pt['dob'])) ?: '-' ?></td></tr>
    <tr><th>Mobile / WhatsApp</th><td><?= e($pt['mobile']) ?> / <?= e($pt['whatsapp']) ?></td></tr>
    <tr><th>Email</th><td><?= e($pt['email']) ?: '-' ?></td></tr>
    <tr><th>Address</th><td><?= e(trim($pt['address'] . ' ' . $pt['city'])) ?: '-' ?></td></tr>
    <tr><th>Referring doctor</th><td><?= e($pt['doctor_name'] ?? 'Self') ?></td></tr>
    <tr><th>Registered on</th><td><?= e(fmt_datetime($pt['registered_at'])) ?></td></tr>
    <tr><th>Consent</th><td><?= $pt['consent_given'] ? 'Given on ' . e(fmt_datetime($pt['consent_at'])) . ' (' . e($pt['consent_version']) . ')' : 'Not recorded' ?></td></tr>
</table>
<?php if ($reports): ?>
<h6 class="mt-3">Reports</h6>
<table class="table table-sm table-bordered"><thead><tr><th>Report no.</th><th>Status</th><th>Date</th></tr></thead><tbody>
<?php foreach ($reports as $r): ?><tr><td><?= e($r['report_number']) ?></td><td><?= e(ucwords(str_replace('_', ' ', $r['status']))) ?></td><td><?= e(fmt_date($r['created_at'])) ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php endif; ?>
