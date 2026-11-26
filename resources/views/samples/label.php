<?php $s = $sample; ?>
<div class="label-sheet">
    <div class="d-flex gap-2 align-items-center">
        <?php if ($qr): ?><img src="<?= e($qr) ?>" alt="QR" style="width: 20mm; height: 20mm;"><?php endif; ?>
        <div>
            <div class="fw-bold code" style="font-size: 11pt;"><?= e($s['sample_code']) ?></div>
            <div><?= e($s['patient_name']) ?></div>
            <div><?= e($s['patient_code']) ?> · <?= (int) $s['age_years'] ?>Y/<?= e(strtoupper(substr($s['gender'], 0, 1))) ?></div>
            <div><?= e($s['sample_type']) ?> · <?= e($s['report_number']) ?></div>
            <div class="text-muted"><?= e(fmt_datetime($s['collected_at'] ?? $s['created_at'])) ?></div>
        </div>
    </div>
    <div class="mt-1" style="font-size: 7.5pt;"><?= e($s['tests_summary']) ?></div>
</div>
