<?php $cur = (string) setting('currency_symbol', '₹'); $cat = null; ?>
<div class="page-header"><div><h1>New Invoice</h1><div class="subtitle">Bill tests, packages or other charges</div></div></div>
<form method="post" action="<?= e(url('/invoices')) ?>">
<?= csrf_field() ?>
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card mb-3"><div class="card-header">Patient</div><div class="card-body" data-patient-picker>
            <input type="hidden" name="patient_id" value="<?= (int) ($patient['id'] ?? 0) ?: '' ?>">
            <div class="position-relative mb-2"><input class="form-control patient-search-input" placeholder="Search patient by name, mobile or ID" autocomplete="off"><div class="list-group patient-results shadow-sm"></div></div>
            <div class="selected-patient d-flex justify-content-between"<?= $patient ? '' : ' hidden' ?>>
                <div><div class="fw-semibold sp-name"><?= e($patient['name'] ?? '') ?></div><div class="small text-muted sp-meta"><?= e(($patient['patient_code'] ?? '') . ' · ' . ($patient['mobile'] ?? '')) ?></div></div>
                <button type="button" class="btn btn-sm btn-light sp-clear"><i class="fa-solid fa-xmark"></i></button></div>
            <div class="mt-3"><label class="form-label">Referring doctor</label><select class="form-select" name="doctor_id"><option value="">Self</option>
                <?php foreach ($doctors as $d): ?><option value="<?= (int) $d['id'] ?>"<?= selected($d['id'], $patient['referring_doctor_id'] ?? '') ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
        </div></div>
        <div class="card mb-3"><div class="card-header">Tests &amp; packages</div><div class="card-body">
            <?php if ($packages): ?><div class="d-flex flex-wrap gap-2 mb-3"><?php foreach ($packages as $pk): ?>
                <label class="btn btn-sm btn-outline-secondary"><input class="form-check-input me-1 pkg-check" type="checkbox" name="package_ids[]" value="<?= (int) $pk['id'] ?>" data-price="<?= e($pk['price']) ?>" data-name="<?= e($pk['name']) ?>"
                    data-tests="<?= e(implode(',', \App\Core\Database::instance()->column('SELECT test_id FROM test_package_items WHERE package_id = ?', [$pk['id']]))) ?>"><?= e($pk['name']) ?> · <?= e(money($pk['price'])) ?></label>
            <?php endforeach; ?></div><?php endif; ?>
            <input class="form-control form-control-sm mb-2" id="test-filter" placeholder="Filter tests...">
            <div class="test-picker"><?php foreach ($tests as $t): if ($t['category'] !== $cat): $cat = $t['category']; ?><div class="cat"><?= e($cat) ?></div><?php endif; ?>
                <label><input class="form-check-input test-check" type="checkbox" name="test_ids[]" value="<?= (int) $t['id'] ?>" data-price="<?= e($t['price']) ?>" data-name="<?= e($t['name']) ?>">
                    <span><?= e($t['name']) ?> <span class="code small text-muted"><?= e($t['code']) ?></span> <span class="badge bg-soft-success covered" hidden>in package</span></span><span class="price"><?= e(money($t['price'])) ?></span></label>
            <?php endforeach; ?></div>
            <div class="mt-3">
                <div class="d-flex justify-content-between align-items-center mb-2"><span class="small fw-semibold">Other charges (e.g. home collection)</span>
                    <button class="btn btn-sm btn-light" type="button" data-add-row="#extra-rows" data-template="#extra-tpl"><i class="fa-solid fa-plus me-1"></i>Add charge</button></div>
                <div id="extra-rows"></div>
                <template id="extra-tpl"><div class="row g-2 mb-2 extra-row row-item"><div class="col-7"><input class="form-control form-control-sm extra-desc" name="extra_desc[]" placeholder="Description"></div>
                    <div class="col-4"><input class="form-control form-control-sm extra-price" type="number" step="0.01" min="0" name="extra_price[]" placeholder="Amount"></div>
                    <div class="col-1"><button class="btn btn-sm btn-light text-danger" type="button" data-remove-row><i class="fa-solid fa-xmark"></i></button></div></div></template>
            </div>
        </div></div>
    </div>
    <div class="col-xl-4">
        <div class="card order-summary" id="order-summary" data-tax="<?= e($taxRate) ?>"><div class="card-header">Summary</div><div class="card-body">
            <ul class="list-unstyled small mb-3" id="sum-lines"></ul>
            <div class="d-flex justify-content-between"><span>Items</span><span id="sum-count">0</span></div>
            <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= e($cur) ?><span id="sum-subtotal">0.00</span></span></div>
            <div class="input-group input-group-sm my-2"><span class="input-group-text">Discount</span><input class="form-control" type="number" step="0.01" min="0" name="discount_value" value="0">
                <select class="form-select" name="discount_type" style="max-width: 90px"><option value="fixed"><?= e($cur) ?></option><option value="percent">%</option></select></div>
            <div class="d-flex justify-content-between small"><span>Discount</span><span>- <?= e($cur) ?><span id="sum-discount">0.00</span></span></div>
            <div class="d-flex justify-content-between small"><span><?= e((string) setting('tax_label', 'Tax')) ?> (<?= e($taxRate) ?>%)</span><span><?= e($cur) ?><span id="sum-tax">0.00</span></span></div>
            <div class="d-flex justify-content-between fs-5 fw-bold mt-2"><span>Total</span><span><?= e($cur) ?><span id="sum-total">0.00</span></span></div>
            <?php if (can('billing.payment')): ?>
            <hr><label class="form-label small mb-1">Payment received</label>
            <div class="input-group input-group-sm mb-2"><span class="input-group-text"><?= e($cur) ?></span><input class="form-control" type="number" step="0.01" min="0" name="payment_amount" value="0"></div>
            <div class="form-check small mb-2"><input class="form-check-input" type="checkbox" id="pay-full"><label class="form-check-label" for="pay-full">Full payment</label></div>
            <div class="row g-2"><div class="col-6"><select class="form-select form-select-sm" name="payment_method"><?php foreach (\App\Services\BillingService::METHODS as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><input class="form-control form-control-sm" name="payment_reference" placeholder="Txn ref."></div></div>
            <?php endif; ?>
            <textarea class="form-control form-control-sm mt-2" name="notes" rows="2" placeholder="Notes (optional)"></textarea>
            <button class="btn btn-success w-100 mt-3"><i class="fa-solid fa-check me-1"></i>Create invoice</button>
        </div></div>
    </div>
</div>
</form>
