<?php
use App\Core\Session;
use App\Core\View;

$flash = Session::pullFlash();
$lab = (string) setting('lab_name', 'Pathology LIMS');
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($title ?? 'Login') ?> · <?= e($lab) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <div class="auth-card card shadow-sm">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <?php if (setting('lab_logo')): ?>
                    <img src="<?= e(url('/media/logo')) ?>" alt="" class="auth-logo mb-2">
                <?php else: ?>
                    <div class="auth-icon mb-2"><i class="fa-solid fa-microscope"></i></div>
                <?php endif; ?>
                <h1 class="h5 mb-0 fw-bold"><?= e($lab) ?></h1>
                <div class="text-muted small"><?= e((string) setting('lab_tagline', '')) ?></div>
            </div>
            <?php foreach ($flash as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> py-2 small"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
            <?= View::section('content') ?>
        </div>
    </div>
    <div class="text-center text-muted small mt-3">&copy; <?= date('Y') ?> <?= e($lab) ?></div>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
