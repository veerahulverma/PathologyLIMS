<?php
use App\Core\Auth;
use App\Core\Session;
use App\Core\View;

$flash = Session::pullFlash();
$lab = (string) setting('lab_name', 'Pathology LIMS');
$me = Auth::patientUser();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'Patient Portal') ?> · <?= e($lab) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="portal-body">
<nav class="navbar navbar-expand portal-nav">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(url($me ? '/portal' : '/portal/login')) ?>">
            <i class="fa-solid fa-microscope me-2"></i><?= e($lab) ?> <span class="badge text-bg-light ms-1 fw-normal">Patient Portal</span>
        </a>
        <?php if ($me): ?>
        <div class="ms-auto d-flex align-items-center gap-2">
            <a class="btn btn-sm btn-outline-light d-none d-sm-inline-block" href="<?= e(url('/portal')) ?>"><i class="fa-solid fa-file-medical me-1"></i>Reports</a>
            <a class="btn btn-sm btn-outline-light d-none d-sm-inline-block" href="<?= e(url('/portal/profile')) ?>"><i class="fa-regular fa-user me-1"></i>Profile</a>
            <form action="<?= e(url('/portal/logout')) ?>" method="post" class="m-0"><?= csrf_field() ?>
                <button class="btn btn-sm btn-light" type="submit"><i class="fa-solid fa-right-from-bracket"></i><span class="d-none d-sm-inline ms-1">Logout</span></button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container py-4 portal-main">
    <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert"><?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endforeach; ?>
    <?= View::section('content') ?>
</main>
<footer class="text-center text-muted small py-4">
    <?= e((string) setting('lab_address', '')) ?><br><?= e((string) setting('lab_phone', '')) ?> · <?= e((string) setting('lab_email', '')) ?>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
