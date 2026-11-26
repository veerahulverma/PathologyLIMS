<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
    <div class="card shadow-sm"><div class="card-body p-4">
        <div class="text-center mb-3"><div class="auth-icon mb-2"><i class="fa-solid fa-hospital-user"></i></div><h1 class="h5 fw-bold">Patient login</h1>
            <p class="small text-muted mb-0">View and download your laboratory reports securely.</p></div>
        <form method="post" action="<?= e(url('/portal/login')) ?>"><?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="identifier">Registered mobile number or Patient ID</label>
                <input class="form-control" id="identifier" name="identifier" value="<?= e(old('identifier')) ?>" required autofocus autocomplete="username"></div>
            <div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password"></div>
            <button class="btn btn-primary w-100"><i class="fa-solid fa-right-to-bracket me-1"></i>Log in</button>
        </form>
        <div class="d-flex justify-content-between small mt-3"><a href="<?= e(url('/portal/forgot')) ?>">Forgot / set password (OTP)</a><a href="<?= e(url('/login')) ?>">Staff login</a></div>
    </div></div>
    <p class="small text-muted text-center mt-3">Don't have a password? Ask the laboratory to enable portal access, or use "Forgot / set password" to receive an OTP on your registered mobile.</p>
</div></div>
