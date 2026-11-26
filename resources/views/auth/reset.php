<h2 class="h6 text-center text-muted mb-3">Choose a new password</h2>
<?php if (!$valid): ?>
    <div class="alert alert-danger small">This password reset link is invalid, expired or has already been used.</div>
    <a class="btn btn-primary w-100" href="<?= e(url('/forgot-password')) ?>">Request a new link</a>
<?php else: ?>
<form method="post" action="<?= e(url('/reset-password/' . $token)) ?>">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label" for="password">New password</label>
        <input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
        <div class="form-text">At least <?= (int) setting('password_min_length', 8) ?> characters with letters and numbers.</div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password_confirmation">Confirm new password</label>
        <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary w-100" type="submit">Set password</button>
</form>
<?php endif; ?>
