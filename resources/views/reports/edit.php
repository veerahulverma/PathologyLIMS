<?php
$r = $report;
$canVerify = can('reports.verify');
$canFinalize = can('reports.finalize');
?>
<div class="page-header">
    <div>
        <h1>Result entry · <?= e($r['report_number']) ?> <?= status_badge($r['status']) ?><?= (int) $r['current_version'] > 1 ? ' <span class="badge bg-warning text-dark">Amendment v' . (int) $r['current_version'] . '</span>' : '' ?></h1>
        <div class="subtitle"><strong><?= e($r['patient_name']) ?></strong> · <?= e($r['patient_code']) ?> · <?= e($r['patient_age_text']) ?> / <?= e(gender_label($r['patient_gender'])) ?> · Ref: <?= e($r['doctor_name'] ?? 'Self') ?></div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-light btn-sm" href="<?= e(url('/reports/' . $r['id'])) ?>"><i class="fa-solid fa-eye me-1"></i>Report view</a>
        <a class="btn btn-light btn-sm" target="_blank" href="<?= e(url('/reports/' . $r['id'] . '/pdf')) ?>"><i class="fa-solid fa-file-pdf text-danger me-1"></i>Preview PDF</a>
        <?php if ($addable): ?><button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#addTestModal"><i class="fa-solid fa-plus me-1"></i>Add test</button><?php endif; ?>
    </div>
</div>

<?php if ($r['amendment_reason'] && (int) $r['current_version'] > 1): ?>
    <div class="alert alert-warning small"><i class="fa-solid fa-code-branch me-1"></i><strong>Amendment in progress.</strong> Reason: <?= e($r['amendment_reason']) ?>. The previously finalized version is preserved and will be superseded after re-finalization.</div>
<?php endif; ?>
<div class="small text-muted mb-2"><i class="fa-solid fa-keyboard me-1"></i>Tip: press <kbd>Enter</kbd> to move to the next field, <kbd>Ctrl</kbd>+<kbd>S</kbd> to save. Calculated values and H/L flags update automatically.</div>

<form method="post" action="<?= e(url('/reports/' . $r['id'] . '/results')) ?>" id="results-form" data-no-loading="1">
    <?= csrf_field() ?>
    <?php foreach ($tests as $t): ?>
    <div class="test-block">
        <div class="test-head">
            <div><strong><?= e($t['test_name']) ?></strong> <span class="code small text-muted"><?= e($t['test_code']) ?></span>
                <span class="small text-muted ms-2"><?= e($t['sample_type']) ?><?= $t['method'] ? ' · ' . e($t['method']) : '' ?></span></div>
            <?php if (count($tests) > 1): ?>
            <button class="btn btn-sm btn-link text-danger" type="submit" form="rm-<?= (int) $t['id'] ?>" title="Remove test from report"><i class="fa-solid fa-trash"></i></button>
            <?php endif; ?>
        </div>
        <div class="table-responsive"><table class="table result-table mb-0">
            <thead><tr><th style="width:32%">Investigation</th><th style="width:26%">Result</th><th style="width:10%">Unit</th><th style="width:22%">Reference</th><th style="width:10%">Flag</th></tr></thead>
            <tbody>
            <?php $section = null; foreach ($t['results'] as $res):
                $id = (int) $res['id'];
                $data = 'data-id="' . $id . '" data-test="' . (int) $t['id'] . '" data-code="' . e($res['parameter_code']) . '" data-type="' . e($res['result_type']) . '"'
                    . ' data-min="' . e($res['ref_min']) . '" data-max="' . e($res['ref_max']) . '" data-cmin="' . e($res['critical_min']) . '" data-cmax="' . e($res['critical_max']) . '"'
                    . ' data-normal="' . e($res['normal_text']) . '" data-dp="' . (int) $res['decimal_places'] . '"';
                if ($res['section_heading'] && $res['section_heading'] !== $section): $section = $res['section_heading']; ?>
                <tr class="section-row"><td colspan="5"><?= e($section) ?></td></tr>
            <?php endif; ?>
                <tr>
                    <td class="param-name"><?= e($res['parameter_name']) ?><?= $res['is_required'] ? ' <span class="text-danger">*</span>' : '' ?></td>
                    <td>
                    <?php switch ($res['result_type']):
                        case 'calculated': ?>
                            <input class="form-control form-control-sm result-calc" <?= $data ?> data-formula="<?= e($res['formula']) ?>" value="<?= e($res['value']) ?>" readonly tabindex="-1" title="Calculated: <?= e($res['formula']) ?>">
                        <?php break; case 'select': case 'posneg': ?>
                            <select class="form-select form-select-sm result-input" name="results[<?= $id ?>]" <?= $data ?>>
                                <option value=""></option>
                                <?php foreach ($res['options_list'] as $opt): ?><option value="<?= e($opt) ?>"<?= selected($opt, $res['value']) ?>><?= e($opt) ?></option><?php endforeach; ?>
                            </select>
                        <?php break; case 'textarea': ?>
                            <textarea class="form-control form-control-sm" name="results[<?= $id ?>]" rows="2" maxlength="5000"><?= e($res['value']) ?></textarea>
                        <?php break; case 'numeric': ?>
                            <input class="form-control form-control-sm result-input" name="results[<?= $id ?>]" <?= $data ?> value="<?= e($res['value']) ?>" inputmode="decimal" autocomplete="off">
                        <?php break; default: ?>
                            <input class="form-control form-control-sm result-input" name="results[<?= $id ?>]" <?= $data ?> value="<?= e($res['value']) ?>" autocomplete="off" maxlength="255">
                    <?php endswitch; ?>
                    </td>
                    <td class="small"><?= unit_html($res['unit']) ?></td>
                    <td class="small text-muted"><?= e($res['reference_text']) ?></td>
                    <td id="flag-<?= $id ?>"><?= flag_badge($res['flag']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <div class="row g-2 p-3 pt-2">
            <div class="col-md-6"><label class="form-label small mb-1">Test remarks</label><textarea class="form-control form-control-sm" name="tests[<?= (int) $t['id'] ?>][remarks]" rows="2"><?= e($t['remarks']) ?></textarea></div>
            <div class="col-md-6"><label class="form-label small mb-1">Interpretation</label><textarea class="form-control form-control-sm" name="tests[<?= (int) $t['id'] ?>][interpretation]" rows="2"><?= e($t['interpretation']) ?></textarea></div>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="card mb-3"><div class="card-header">Report details</div><div class="card-body"><div class="row g-3">
        <div class="col-md-3"><label class="form-label small">Sample collected</label><input class="form-control form-control-sm" type="datetime-local" name="sample_collected_at" value="<?= e(dt_local($r['sample_collected_at'])) ?>"></div>
        <div class="col-md-3"><label class="form-label small">Sample received</label><input class="form-control form-control-sm" type="datetime-local" name="sample_received_at" value="<?= e(dt_local($r['sample_received_at'])) ?>"></div>
        <div class="col-md-3"><label class="form-label small">Technician</label><select class="form-select form-select-sm" name="technician_id"><option value="">-</option>
            <?php foreach ($technicians as $tc): ?><option value="<?= (int) $tc['id'] ?>"<?= selected($tc['id'], $r['technician_id']) ?>><?= e($tc['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label small">Report template</label><select class="form-select form-select-sm" name="template_id">
            <?php foreach ($templates as $tp): ?><option value="<?= (int) $tp['id'] ?>"<?= selected($tp['id'], $r['template_id']) ?>><?= e($tp['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label small">Clinical notes</label><textarea class="form-control form-control-sm" name="clinical_notes" rows="3"><?= e($r['clinical_notes']) ?></textarea></div>
        <div class="col-md-4"><label class="form-label small">Overall interpretation</label><textarea class="form-control form-control-sm" name="interpretation" rows="3"><?= e($r['interpretation']) ?></textarea></div>
        <div class="col-md-4"><label class="form-label small">Remarks</label><textarea class="form-control form-control-sm" name="remarks" rows="3"><?= e($r['remarks']) ?></textarea></div>
    </div></div></div>

    <div class="sticky-actions d-flex flex-wrap gap-2 justify-content-end">
        <button class="btn btn-outline-primary" type="button" id="quick-save"><i class="fa-solid fa-cloud-arrow-up me-1"></i>Quick save</button>
        <button class="btn btn-primary" type="submit" name="action" value="save"><i class="fa-solid fa-floppy-disk me-1"></i>Save draft</button>
        <?php if ($r['status'] === 'draft'): ?>
            <button class="btn btn-warning" type="submit" name="action" value="submit" data-confirm="Save results and submit this report for pathologist verification?"><i class="fa-solid fa-paper-plane me-1"></i>Save &amp; submit for verification</button>
        <?php elseif ($r['status'] === 'pending_verification' && $canVerify && $canFinalize): ?>
            <button class="btn btn-success" type="submit" name="action" value="approve" data-confirm="Save, verify and FINALIZE this report? Results will be locked and the patient notified."><i class="fa-solid fa-circle-check me-1"></i>Save, verify &amp; finalize</button>
        <?php endif; ?>
    </div>
</form>

<?php foreach ($tests as $t): if (count($tests) > 1): ?>
<form id="rm-<?= (int) $t['id'] ?>" method="post" action="<?= e(url('/reports/' . $r['id'] . '/tests/' . $t['id'] . '/remove')) ?>" data-confirm="Remove <?= e($t['test_name']) ?> from this report? Entered results for it will be discarded."><?= csrf_field() ?></form>
<?php endif; endforeach; ?>

<?php if ($addable): ?>
<div class="modal fade" id="addTestModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-scrollable"><div class="modal-content">
    <form method="post" action="<?= e(url('/reports/' . $r['id'] . '/tests')) ?>"><?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Add tests to report</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <p class="small text-muted">Note: adding tests does not change an existing invoice. Bill additional tests from the Billing section.</p>
            <div class="test-picker"><?php $c = null; foreach ($addable as $t): if ($t['category'] !== $c): $c = $t['category']; ?><div class="cat"><?= e($c) ?></div><?php endif; ?>
                <label><input class="form-check-input" type="checkbox" name="test_ids[]" value="<?= (int) $t['id'] ?>"> <?= e($t['name']) ?> <span class="code small text-muted"><?= e($t['code']) ?></span></label>
            <?php endforeach; ?></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Add selected</button></div>
    </form>
</div></div></div>
<?php endif; ?>
