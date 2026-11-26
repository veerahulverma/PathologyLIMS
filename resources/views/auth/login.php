<h2 class="h6 text-center text-muted mb-3">Staff sign in</h2>
<form method="post" action="<?= e(url('/login')) ?>" autocomplete="on" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa-regular fa-envelope"></i></span>
            <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autofocus autocomplete="username">
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
            <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
        </div>
    </div>
    <button class="btn btn-primary w-100" type="submit"><i class="fa-solid fa-right-to-bracket me-1"></i> Sign in</button>
</form>
<div class="d-flex justify-content-between mt-3 small">
    <a href="<?= e(url('/forgot-password')) ?>">Forgot password?</a>
    <a href="<?= e(url('/portal/login')) ?>"><i class="fa-solid fa-hospital-user me-1"></i>Patient portal</a>
</div>
