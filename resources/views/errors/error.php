<div class="auth-wrap">
    <div class="card shadow-sm auth-card text-center">
        <div class="card-body p-5">
            <div class="display-4 fw-bold text-primary mb-2"><?= (int) $status ?></div>
            <p class="lead mb-4"><?= e($message) ?></p>
            <a href="<?= e(url('/')) ?>" class="btn btn-light me-2" data-action="back"><i class="fa-solid fa-arrow-left me-1"></i>Go back</a>
            <a href="<?= e(url('/')) ?>" class="btn btn-primary"><i class="fa-solid fa-house me-1"></i>Home</a>
        </div>
    </div>
</div>
