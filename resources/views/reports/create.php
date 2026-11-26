<?php
$cur = (string) setting('currency_symbol', '₹');
$canBill = can('billing.create');
$preAge = $patient ? \App\Services\ReferenceRangeService::ageText($patient['dob'], (int) $patient['age_years'], (int) $patient['age_months'], (int) $patient['age_days']) : '';
?>
<div class="page-header">
    <div><h1>New Registration</h1><div class="subtitle">Select patient &rarr; tests &rarr; sample &rarr; billing. A unique report number is generated on save.</div></div>
</div>
<form method="post" action="<?= e(url('/reports')) ?>" id="order-form">
<?= csrf_field() ?>
<div class="row g-3">
    <div class="col-xl-8">
        <!-- 1. Patient -->
        <div class="card mb-3"><div class="card-header d-flex justify-content-between align-items-center"><span><span class="badge bg-primary me-1">1</span>Patient</span>
            <?php if (can('patients.create')): ?><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#patientModal"><i class="fa-solid fa-user-plus me-1"></i>New patient</button><?php endif; ?></div>
            <div class="card-body" data-patient-picker>
                <input type="hidden" name="patient_id" value="<?= (int) ($patient['id'] ?? 0) ?: '' ?>">
                <div class="position-relative mb-2">
                    <input class="form-control patient-search-input" placeholder="Search patient by name, mobile or Patient ID..." autocomplete="off" aria-label="Search patient">
                    <div class="list-group patient-results shadow-sm"></div>
                </div>
                <div class="selected-patient d-flex justify-content-between align-items-center"<?= $patient ? '' : ' hidden' ?>>
                    <div><div class="fw-semibold sp-name"><?= e($patient ? trim(($patient['title'] ? $patient['title'] . ' ' : '') . $patient['name']) : '') ?></div>
                        <div class="small text-muted sp-meta"><?= e($patient ? $patient['patient_code'] . ' · ' . $preAge . ' · ' . $patient['gender'] . ' · ' . $patient['mobile'] : '') ?></div></div>
                    <button type="button" class="btn btn-sm btn-light sp-clear" title="Change patient"><i class="fa-solid fa-xmark"></i></button>
                </div>
            </div>
        </div>

        <!-- 2. Tests -->
        <div class="card mb-3"><div class="card-header"><span class="badge bg-primary me-1">2</span>Tests &amp; packages</div>
            <div class="card-body">
                <?php if ($packages): ?>
                <div class="mb-3"><div class="small fw-semibold text-muted mb-1">PACKAGES</div>
                    <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($packages as $pk): ?>
                        <label class="btn btn-sm btn-outline-secondary">
                            <input class="form-check-input me-1 pkg-check" type="checkbox" name="package_ids[]" value="<?= (int) $pk['id'] ?>" data-price="<?= e($pk['price']) ?>" data-name="<?= e($pk['name']) ?>" data-tests="<?= e($pk['test_ids']) ?>">
                            <?= e($pk['name']) ?> · <?= e(money($pk['price'])) ?>
                        </label>
                    <?php endforeach; ?></div></div>
                <?php endif; ?>
                <input class="form-control form-control-sm mb-2" id="test-filter" placeholder="Type to filter tests (e.g. CBC, sugar, thyroid)..." aria-label="Filter tests">
                <div class="test-picker">
                    <?php foreach ($grouped as $cat => $tests): ?>
                        <div class="cat"><?= e($cat) ?></div>
                        <?php foreach ($tests as $t): ?>
                        <label>
                            <input class="form-check-input test-check" type="checkbox" name="test_ids[]" value="<?= (int) $t['id'] ?>" data-price="<?= e($t['price']) ?>" data-name="<?= e($t['name']) ?>">
                            <span><?= e($t['name']) ?> <span class="code small text-muted"><?= e($t['code']) ?></span>
                                <span class="badge bg-soft-success covered ms-1" hidden>in package</span>
                                <span class="d-block small text-muted"><?= e($t['sample_type']) ?></span></span>
                            <span class="price"><?= e(money($t['price'])) ?></span>
                        </label>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- 3. Sample & report -->
        <div class="card mb-3"><div class="card-header"><span class="badge bg-primary me-1">3</span>Sample &amp; report details</div>
            <div class="card-body"><div class="row g-3">
                <div class="col-md-6"><label class="form-label">Referring doctor</label><select class="form-select" name="doctor_id"><option value="">Self / Walk-in</option>
                    <?php foreach ($doctors as $d): ?><option value="<?= (int) $d['id'] ?>"<?= selected($d['id'], $patient['referring_doctor_id'] ?? '') ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label">Report template</label><select class="form-select" name="template_id"><option value="">Automatic (by test category)</option>
                    <?php foreach ($templates as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label">Sample collection</label>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="collected_now" value="1" id="cnow" checked><label class="form-check-label" for="cnow">Collected now</label></div>
                    <input class="form-control form-control-sm mt-1" type="datetime-local" name="sample_collected_at" aria-label="Collection date & time"></div>
                <div class="col-md-6"><label class="form-label">Assigned technician</label><select class="form-select" name="technician_id"><option value="">Not assigned</option>
                    <?php foreach ($technicians as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-12"><label class="form-label">Clinical notes / provisional diagnosis</label><textarea class="form-control" name="clinical_notes" rows="2" maxlength="2000"></textarea></div>
            </div></div>
        </div>
    </div>

    <!-- 4. Summary & billing -->
    <div class="col-xl-4">
        <div class="card order-summary" id="order-summary" data-tax="<?= e($taxRate) ?>">
            <div class="card-header"><span class="badge bg-primary me-1">4</span>Order summary</div>
            <div class="card-body">
                <ul class="list-unstyled small mb-3" id="sum-lines"></ul>
                <div class="d-flex justify-content-between"><span>Items</span><span id="sum-count">0</span></div>
                <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= e($cur) ?><span id="sum-subtotal">0.00</span></span></div>
                <?php if ($canBill): ?>
                <hr>
                <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="create_invoice" value="1" id="create_invoice" checked><label class="form-check-label" for="create_invoice">Generate invoice</label></div>
                <div id="billing-fields">
                    <div class="input-group input-group-sm mb-2">
                        <span class="input-group-text">Discount</span>
                        <input class="form-control" type="number" step="0.01" min="0" name="discount_value" value="0">
                        <select class="form-select" name="discount_type" style="max-width: 90px"><option value="fixed"><?= e($cur) ?></option><option value="percent">%</option></select>
                    </div>
                    <div class="d-flex justify-content-between small"><span>Discount</span><span>- <?= e($cur) ?><span id="sum-discount">0.00</span></span></div>
                    <div class="d-flex justify-content-between small"><span><?= e((string) setting('tax_label', 'Tax')) ?> (<?= e($taxRate) ?>%)</span><span><?= e($cur) ?><span id="sum-tax">0.00</span></span></div>
                    <div class="d-flex justify-content-between fs-5 fw-bold mt-2"><span>Total</span><span><?= e($cur) ?><span id="sum-total">0.00</span></span></div>
                    <?php if (can('billing.payment')): ?>
                    <hr>
                    <label class="form-label small mb-1">Payment received</label>
                    <div class="input-group input-group-sm mb-2"><span class="input-group-text"><?= e($cur) ?></span><input class="form-control" type="number" step="0.01" min="0" name="payment_amount" value="0"></div>
                    <div class="form-check small mb-2"><input class="form-check-input" type="checkbox" id="pay-full"><label class="form-check-label" for="pay-full">Full payment</label></div>
                    <div class="row g-2">
                        <div class="col-6"><select class="form-select form-select-sm" name="payment_method"><?php foreach (\App\Services\BillingService::METHODS as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
                        <div class="col-6"><input class="form-control form-control-sm" name="payment_reference" placeholder="Txn / UTR ref."></div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="d-flex justify-content-between fs-5 fw-bold mt-2"><span>Total</span><span><?= e($cur) ?><span id="sum-total">0.00</span></span></div>
                <?php endif; ?>
                <button class="btn btn-success w-100 mt-3" type="submit"><i class="fa-solid fa-check me-1"></i>Create report</button>
            </div>
        </div>
    </div>
</div>
</form>

<?php if (can('patients.create')): ?>
<div class="modal fade" id="patientModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content">
    <form id="quickPatientForm" method="post" action="<?= e(url('/api/patients')) ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Register new patient</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><?= \App\Core\View::partial('patients/_fields', ['pt' => [], 'doctors' => $doctors, 'compact' => true]) ?></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save &amp; select</button></div>
    </form>
</div></div></div>
<?php endif; ?>
