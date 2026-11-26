<h2 class="h6 text-center text-muted mb-3">Reset your password</h2>
<p class="small text-muted">Enter your staff email address. If an active account exists, we will email you a link to set a new password (valid for 60 minutes).</p>
<form method="post" action="<?= e(url('/forgot-password')) ?>">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" id="email" name="email" required autofocus>
    </div>
    <button class="btn btn-primary w-100" type="submit">Send reset link</button>
</form>
<div class="text-center mt-3 small"><a href="<?= e(url('/login')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back to login</a></div>
