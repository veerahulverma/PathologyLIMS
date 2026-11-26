<?php
/**
 * A4 pathology report template (Dompdf + browser print).
 * Variables: $report, $tests, $layout, $lab, $logo, $stamp, $signature, $signer, $qr, $watermark, $isPrint
 * All dynamic values are escaped with e().
 */
$L = $layout;
$font = e($L['font_family'] ?? 'DejaVu Sans');
$fs = max(7, min(14, (int) ($L['font_size'] ?? 10)));
$primary = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $L['primary_color']) ? $L['primary_color'] : '#0d6efd';
$thBg = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $L['table_header_bg']) ? $L['table_header_bg'] : '#e9f2ff';
$abn = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $L['abnormal_color']) ? $L['abnormal_color'] : '#c1121f';
$mt = (int) $L['margin_top']; $mb = (int) $L['margin_bottom']; $ml = (int) $L['margin_left']; $mr = (int) $L['margin_right'];
$showHeader = !empty($L['show_header']);
$headerBlock = $showHeader ? 24 : max(0, (int) $L['header_height']);
$patientBlock = 27;
$titleBlock = 8;
$topSpace = $mt + $headerBlock + $titleBlock + $patientBlock + 6;
$unitFmt = fn ($u) => preg_replace('/\^(-?\d+)/', '<sup>$1</sup>', e($u));
$flagText = ['H' => 'H', 'L' => 'L', 'HH' => 'H*', 'LL' => 'L*', 'A' => '*'];
$tableLines = ($L['table_style'] ?? 'lines') === 'grid';
$renderFooter = function () use ($L, $lab, $report, $qr) { ?>
<div class="fixed-bottom">
    <?php if (!empty($L['show_footer'])): ?>
    <div class="footer-line"><?= e($lab['report_footer_text']) ?></div>
    <?php endif; ?>
    <div class="muted" style="margin-top: 1mm;">Printed: <?= e(fmt_datetime(date('Y-m-d H:i:s'))) ?> &nbsp;|&nbsp; Report <?= e($report['report_number']) ?><?= $qr ? ' &nbsp;|&nbsp; Scan QR to verify authenticity' : '' ?></div>
</div>
<?php };
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= e($report['report_number']) ?> - <?= e($report['patient_name']) ?></title>
<style>
    @page { margin: <?= $topSpace ?>mm <?= $mr ?>mm <?= $mb + 12 ?>mm <?= $ml ?>mm; }
    * { box-sizing: border-box; }
    body { font-family: '<?= $font ?>', 'DejaVu Sans', sans-serif; font-size: <?= $fs ?>pt; color: #1f2933; margin: 0; }
    .fixed-top { position: fixed; top: -<?= $topSpace - $mt ?>mm; left: 0; right: 0; height: <?= $topSpace - $mt - 2 ?>mm; }
    .fixed-bottom { position: fixed; bottom: -<?= $mb + 8 ?>mm; left: 0; right: 0; height: <?= $mb + 4 ?>mm; font-size: <?= $fs - 2.5 ?>pt; color: #555; }
    .lab-header { height: <?= $headerBlock ?>mm; border-bottom: 2px solid <?= $primary ?>; overflow: hidden; }
    .lab-header table { width: 100%; border-collapse: collapse; }
    .lab-name { font-size: <?= $fs + 7 ?>pt; font-weight: bold; color: <?= $primary ?>; letter-spacing: .3px; }
    .lab-tag { font-size: <?= $fs - 1 ?>pt; color: #555; font-style: italic; }
    .lab-meta { font-size: <?= $fs - 2 ?>pt; color: #333; line-height: 1.35; }
    .title { height: <?= $titleBlock ?>mm; text-align: center; font-weight: bold; font-size: <?= $fs + 2 ?>pt; color: <?= $primary ?>; padding-top: 1.5mm; letter-spacing: 1px; }
    .patient { width: 100%; border: 1px solid #c9d3df; border-collapse: collapse; font-size: <?= $fs - 1.5 ?>pt; table-layout: fixed; }
    .patient td { padding: 1mm 1.8mm; vertical-align: middle; white-space: nowrap; overflow: hidden; height: 5.2mm; }
    .patient .lbl { color: #5b6b7b; width: 15%; }
    .patient .val { font-weight: bold; width: <?= $qr ? 29 : 35 ?>%; }
    .patient .qr { width: 12%; text-align: right; }
    .results { width: 100%; border-collapse: collapse; margin-top: 2mm; }
    .results th { background: <?= $thBg ?>; color: #1f2933; text-align: left; font-size: <?= $fs - 1 ?>pt; padding: 1.6mm 2mm; border-top: 1px solid <?= $primary ?>; border-bottom: 1px solid <?= $primary ?>; }
    .results td { padding: 1.3mm 2mm; vertical-align: top; <?= $tableLines ? 'border: 1px solid #d5dde6;' : 'border-bottom: 0.5px solid #e3e8ee;' ?> }
    .test-name { font-size: <?= $fs + 1.5 ?>pt; font-weight: bold; color: <?= $primary ?>; margin-top: 4mm; padding-bottom: 1mm; border-bottom: 1px solid #d5dde6; }
    .test-meta { font-size: <?= $fs - 2 ?>pt; color: #666; margin-top: .5mm; }
    .section td { font-weight: bold; background: #f6f8fa; text-transform: uppercase; font-size: <?= $fs - 1.5 ?>pt; letter-spacing: .4px; }
    .abn { color: <?= $abn ?>; <?= !empty($L['bold_abnormal']) ? 'font-weight: bold;' : '' ?> }
    .flag { font-size: <?= $fs - 2 ?>pt; color: <?= $abn ?>; font-weight: bold; }
    .bold { font-weight: bold; }
    .muted { color: #6b7785; }
    .note { margin-top: 2.5mm; font-size: <?= $fs - 1 ?>pt; }
    .note b { color: #333; }
    .pre { white-space: pre-wrap; }
    .end { text-align: center; margin-top: 5mm; font-size: <?= $fs - 1 ?>pt; color: #555; letter-spacing: 1px; }
    .sign { width: 100%; margin-top: 10mm; page-break-inside: avoid; }
    .sign td { vertical-align: bottom; font-size: <?= $fs - 1 ?>pt; }
    .sign img.sig { max-height: 16mm; max-width: 45mm; }
    .sign img.stamp { max-height: 24mm; max-width: 30mm; }
    .watermark { position: fixed; top: 35%; left: 5%; width: 90%; text-align: center; font-size: 54pt; color: rgba(200, 30, 30, 0.12); transform: rotate(-30deg); font-weight: bold; }
    .amended { border: 1px solid #f0ad4e; background: #fff8e6; padding: 1.5mm 2.5mm; font-size: <?= $fs - 1 ?>pt; margin-top: 2mm; }
    .page-break { page-break-before: always; }
    .footer-line { border-top: 1px solid #c9d3df; padding-top: 1mm; }
    sup { font-size: 70%; }
    <?php if ($isPrint): ?>
    @page { margin: <?= $mt ?>mm <?= $mr ?>mm <?= $mb ?>mm <?= $ml ?>mm; }
    .fixed-top, .fixed-bottom { position: static; height: auto; }
    .fixed-bottom { margin-top: 6mm; }
    .watermark { position: fixed; }
    @media screen { body { background: #e9edf2; } .sheet { background: #fff; max-width: 210mm; margin: 8mm auto; padding: 10mm; box-shadow: 0 0 6px rgba(0,0,0,.2); } .print-bar { text-align: center; padding: 8px; } .print-bar button { padding: 6px 18px; font-size: 14px; cursor: pointer; } }
    @media print { .print-bar { display: none; } .sheet { padding: 0; } }
    <?php endif; ?>
</style>
</head>
<body>
<?php if ($isPrint): ?><div class="print-bar"><button type="button" data-action="print">Print report</button></div><div class="sheet"><?php endif; ?>
<?php if ($watermark): ?><div class="watermark"><?= e($watermark) ?></div><?php endif; ?>

<div class="fixed-top">
    <?php if ($showHeader): ?>
    <div class="lab-header">
        <table><tr>
            <?php if (!empty($L['show_logo']) && $logo): ?>
                <td style="width: 26mm; vertical-align: middle;"><img src="<?= $logo ?>" style="max-height: 22mm; max-width: 24mm;" alt="logo"></td>
            <?php endif; ?>
            <td style="vertical-align: middle;">
                <div class="lab-name"><?= e($lab['lab_name']) ?></div>
                <?php if ($lab['lab_tagline']): ?><div class="lab-tag"><?= e($lab['lab_tagline']) ?></div><?php endif; ?>
            </td>
            <td style="text-align: right; vertical-align: middle; width: 42%;" class="lab-meta">
                <?= e($lab['lab_address']) ?><br>
                <?php if ($lab['lab_phone']): ?>Ph: <?= e($lab['lab_phone']) ?><?php endif; ?>
                <?php if ($lab['lab_email']): ?> | <?= e($lab['lab_email']) ?><?php endif; ?><br>
                <?php if ($lab['lab_website']): ?><?= e($lab['lab_website']) ?> <?php endif; ?>
                <?php if ($lab['lab_registration_no']): ?><?= e($lab['lab_registration_no']) ?><?php endif; ?>
            </td>
        </tr></table>
    </div>
    <?php else: ?>
    <div style="height: <?= $headerBlock ?>mm;"></div>
    <?php endif; ?>
    <div class="title"><?= e($L['title'] ?? 'LABORATORY REPORT') ?></div>
    <table class="patient">
        <tr>
            <td class="lbl">Patient Name</td><td class="val"><?= e($report['patient_name']) ?></td>
            <td class="lbl">Report No.</td><td class="val"><?= e($report['report_number']) ?><?= (int) $report['current_version'] > 1 ? ' (v' . (int) $report['current_version'] . ')' : '' ?></td>
            <?php if ($qr): ?><td rowspan="4" class="qr"><img src="<?= $qr ?>" style="width: 19mm; height: 19mm;" alt="QR"></td><?php endif; ?>
        </tr>
        <tr>
            <td class="lbl">Age / Gender</td><td class="val"><?= e($report['patient_age_text']) ?> / <?= e(gender_label($report['patient_gender'])) ?></td>
            <td class="lbl">Patient ID</td><td class="val"><?= e($report['patient_code']) ?></td>
        </tr>
        <tr>
            <td class="lbl">Referred By</td><td class="val"><?= e($report['doctor_name'] ? 'Dr. ' . preg_replace('/^Dr\.?\s*/i', '', $report['doctor_name']) : 'Self') ?></td>
            <td class="lbl">Collected On</td><td class="val"><?= e(fmt_datetime($report['sample_collected_at'])) ?: '-' ?></td>
        </tr>
        <tr>
            <td class="lbl">Received On</td><td class="val"><?= e(fmt_datetime($report['sample_received_at'])) ?: '-' ?></td>
            <td class="lbl">Reported On</td><td class="val"><?= e(fmt_datetime($report['reported_at'] ?? null)) ?: '-' ?></td>
        </tr>
    </table>
</div>

<?php if (!$isPrint): ?>
<?php $renderFooter(); ?>
<?php endif; ?>

<main>
<?php if ((int) $report['current_version'] > 1 && $report['amendment_reason']): ?>
    <div class="amended"><b>AMENDED REPORT (Version <?= (int) $report['current_version'] ?>)</b> - this report supersedes all previous versions. Reason: <?= e($report['amendment_reason']) ?></div>
<?php endif; ?>

<?php foreach ($tests as $i => $test): ?>
    <?php $breakBefore = $i > 0 && (!empty($test['print_new_page']) || !empty($L['page_break_per_test'])); ?>
    <div class="<?= $breakBefore ? 'page-break' : '' ?>">
        <div class="test-name"><?= e($test['test_name']) ?></div>
        <?php if (!empty($L['show_method']) && ($test['method'] || $test['sample_type'])): ?>
            <div class="test-meta"><?= $test['sample_type'] ? 'Sample: ' . e($test['sample_type']) : '' ?><?= $test['method'] ? ($test['sample_type'] ? ' &nbsp;|&nbsp; ' : '') . 'Method: ' . e($test['method']) : '' ?></div>
        <?php endif; ?>
        <?php
        $numericCols = false;
        foreach ($test['results'] as $r) {
            if ($r['result_type'] !== 'textarea') { $numericCols = true; break; }
        }
        ?>
        <table class="results">
            <?php if ($numericCols): ?>
            <thead><tr><th style="width: 40%;">Investigation</th><th style="width: 20%;">Result</th><th style="width: 13%;">Unit</th><th style="width: 27%;">Biological Ref. Interval</th></tr></thead>
            <?php endif; ?>
            <tbody>
            <?php $lastSection = null; foreach ($test['results'] as $r): ?>
                <?php if ($r['value'] === null || $r['value'] === '') { if ($r['result_type'] === 'textarea' || $r['result_type'] === 'text') { continue; } } ?>
                <?php if ($r['section_heading'] && $r['section_heading'] !== $lastSection): $lastSection = $r['section_heading']; ?>
                    <tr class="section"><td colspan="4"><?= e($r['section_heading']) ?></td></tr>
                <?php endif; ?>
                <?php if ($r['result_type'] === 'textarea'): ?>
                    <tr><td colspan="4"><div class="bold"><?= e($r['parameter_name']) ?></div><div class="pre <?= $r['is_bold'] ? 'bold' : '' ?>"><?= e($r['value']) ?></div></td></tr>
                <?php else: ?>
                    <?php $isAbn = !empty($r['flag']); ?>
                    <tr>
                        <td class="<?= $r['is_bold'] ? 'bold' : '' ?>"><?= e($r['parameter_name']) ?></td>
                        <td class="<?= $isAbn ? 'abn' : ($r['is_bold'] ? 'bold' : '') ?>">
                            <?= ($r['value'] === null || $r['value'] === '') ? '<span class="muted">-</span>' : e($r['value']) ?>
                            <?php if ($isAbn && !empty($L['show_flags'])): ?> <span class="flag"><?= e($flagText[$r['flag']] ?? '') ?></span><?php endif; ?>
                        </td>
                        <td><?= $unitFmt($r['unit']) ?></td>
                        <td><?= e($r['reference_text']) ?></td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($test['remarks']): ?><div class="note"><b>Remarks:</b> <span class="pre"><?= e($test['remarks']) ?></span></div><?php endif; ?>
        <?php if ($test['interpretation']): ?><div class="note"><b>Interpretation:</b> <span class="pre"><?= e($test['interpretation']) ?></span></div><?php endif; ?>
    </div>
<?php endforeach; ?>

<?php if ($report['clinical_notes']): ?><div class="note"><b>Clinical Notes:</b> <span class="pre"><?= e($report['clinical_notes']) ?></span></div><?php endif; ?>
<?php if ($report['interpretation']): ?><div class="note"><b>Interpretation:</b> <span class="pre"><?= e($report['interpretation']) ?></span></div><?php endif; ?>
<?php if ($report['remarks']): ?><div class="note"><b>Remarks:</b> <span class="pre"><?= e($report['remarks']) ?></span></div><?php endif; ?>
<?php if (!empty($L['show_flags'])): ?><div class="note muted" style="font-size: <?= $fs - 2.5 ?>pt;">H = High, L = Low, * = Critical / abnormal value. Abnormal results are highlighted.</div><?php endif; ?>

<div class="end"><?= e($lab['report_end_text']) ?></div>

<?php if (!empty($L['show_signature'])): ?>
<table class="sign"><tr>
    <td style="width: 34%;">
        <?php if (!empty($L['show_technician']) && $report['technician_name']): ?>
            <div style="height: 16mm;"></div>
            <b><?= e($report['technician_name']) ?></b><br><span class="muted">Lab Technician</span>
        <?php endif; ?>
    </td>
    <td style="width: 30%; text-align: center;">
        <?php if (!empty($L['show_stamp']) && $stamp && $report['status'] === 'finalized'): ?><img class="stamp" src="<?= $stamp ?>" alt="stamp"><?php endif; ?>
    </td>
    <td style="width: 36%; text-align: right;">
        <?php if ($signature && $report['status'] === 'finalized'): ?><img class="sig" src="<?= $signature ?>" alt="signature"><br><?php else: ?><div style="height: 16mm;"></div><?php endif; ?>
        <?php if ($signer): ?>
            <b><?= e($signer['name']) ?></b><?= $signer['qualification'] ? ', ' . e($signer['qualification']) : '' ?><br>
            <span class="muted"><?= e($signer['designation'] ?: ($L['signature_label'] ?? 'Pathologist')) ?></span>
            <?php if ($signer['registration_no']): ?><br><span class="muted">Reg. No: <?= e($signer['registration_no']) ?></span><?php endif; ?>
        <?php else: ?>
            <b><?= e($L['signature_label'] ?? 'Pathologist') ?></b><br><span class="muted">Authorized Signatory</span>
        <?php endif; ?>
    </td>
</tr></table>
<?php endif; ?>
</main>
<?php if ($isPrint): ?><?php $renderFooter(); ?></div><script src="<?= e(asset('js/print.js')) ?>"></script><?php endif; ?>
</body>
</html>
