<div class="page-header"><h1>Change Password</h1></div>
<div class="row"><div class="col-md-7 col-lg-5">
    <?php if ($forced): ?><div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation me-1"></i>You are using a temporary password. Please set a new password to continue.</div><?php endif; ?>
    <div class="card"><div class="card-body">
        <form method="post" action="<?= e(url('/profile/password')) ?>">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Current password</label><input class="form-control" type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="mb-3"><label class="form-label">New password</label><input class="form-control" type="password" name="password" required minlength="8" autocomplete="new-password">
                <div class="form-text">At least <?= (int) setting('password_min_length', 8) ?> characters, with letters and numbers.</div></div>
            <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="password_confirmation" required autocomplete="new-password"></div>
            <button class="btn btn-primary" type="submit">Update password</button>
        </form>
    </div></div>
</div></div>
