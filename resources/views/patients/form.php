<?php $editing = (bool) $patient; ?>
<div class="page-header">
    <div><h1><?= e($title) ?></h1><?php if ($editing): ?><div class="subtitle code"><?= e($patient['patient_code']) ?></div><?php endif; ?></div>
    <a class="btn btn-light btn-sm" href="<?= e(url($editing ? '/patients/' . $patient['id'] : '/patients')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>
<div class="card"><div class="card-body">
    <form method="post" action="<?= e(url($editing ? '/patients/' . $patient['id'] : '/patients')) ?>">
        <?= csrf_field() ?>
        <?= \App\Core\View::partial('patients/_fields', ['pt' => $patient ?? [], 'doctors' => $doctors]) ?>
        <div class="d-flex gap-2 mt-4 flex-wrap">
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i><?= $editing ? 'Save changes' : 'Register patient' ?></button>
            <?php if (!$editing && can('reports.create')): ?>
                <button class="btn btn-success" type="submit" name="next" value="report"><i class="fa-solid fa-file-circle-plus me-1"></i>Register &amp; create report</button>
            <?php endif; ?>
        </div>
    </form>
</div></div>
