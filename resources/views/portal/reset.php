<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
    <div class="card"><div class="card-header">Enter OTP &amp; new password</div><div class="card-body">
        <form method="post" action="<?= e(url('/portal/reset')) ?>"><?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">6-digit OTP</label><input class="form-control text-center fs-5" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" autofocus></div>
            <div class="mb-3"><label class="form-label">New password</label><input class="form-control" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
            <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="password_confirmation" required autocomplete="new-password"></div>
            <button class="btn btn-primary w-100">Set new password</button>
        </form>
        <div class="text-center small mt-3">OTP valid for 10 minutes. <a href="<?= e(url('/portal/forgot')) ?>">Request a new OTP</a></div>
    </div></div>
</div></div>
