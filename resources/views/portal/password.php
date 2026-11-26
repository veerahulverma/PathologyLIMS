<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
    <?php if ($forced): ?><div class="alert alert-warning">You are using a temporary password. Please choose a new password.</div><?php endif; ?>
    <div class="card"><div class="card-header">Change password</div><div class="card-body">
        <form method="post" action="<?= e(url('/portal/password')) ?>"><?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Current password</label><input class="form-control" type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="mb-3"><label class="form-label">New password</label><input class="form-control" type="password" name="password" required minlength="8" autocomplete="new-password"><div class="form-text">At least <?= (int) setting('password_min_length', 8) ?> characters with letters and numbers.</div></div>
            <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="password_confirmation" required autocomplete="new-password"></div>
            <button class="btn btn-primary w-100">Update password</button>
        </form>
    </div></div>
</div></div>
