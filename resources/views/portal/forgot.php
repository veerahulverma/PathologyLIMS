<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
    <div class="card"><div class="card-header">Forgot / set password</div><div class="card-body">
        <p class="small text-muted">Enter your registered mobile number or Patient ID. We will send a 6-digit OTP by SMS to your registered mobile number.</p>
        <form method="post" action="<?= e(url('/portal/forgot')) ?>"><?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Mobile number or Patient ID</label><input class="form-control" name="identifier" required autofocus></div>
            <button class="btn btn-primary w-100">Send OTP</button>
        </form>
        <div class="text-center small mt-3"><a href="<?= e(url('/portal/login')) ?>">Back to login</a></div>
    </div></div>
</div></div>
