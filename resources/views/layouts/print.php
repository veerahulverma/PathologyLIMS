<?php use App\Core\View; ?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Print') ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="print-body">
<div class="print-bar no-print text-center p-2"><button type="button" class="btn btn-primary btn-sm" data-action="print">Print</button></div>
<div class="print-sheet"><?= View::section('content') ?></div>
<script src="<?= e(asset('js/print.js')) ?>"></script>
</body>
</html>
