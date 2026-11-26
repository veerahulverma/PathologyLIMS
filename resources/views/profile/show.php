<div class="page-header"><h1>My Profile</h1><a class="btn btn-outline-primary btn-sm" href="<?= e(url('/profile/password')) ?>"><i class="fa-solid fa-key me-1"></i>Change password</a></div>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card"><div class="card-body">
            <form method="post" action="<?= e(url('/profile')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Full name *</label><input class="form-control" name="name" value="<?= e($user['name']) ?>" required maxlength="150"></div>
                    <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" value="<?= e($user['email']) ?>" disabled></div>
                    <div class="col-md-6"><label class="form-label">Mobile</label><input class="form-control" name="mobile" value="<?= e($user['mobile']) ?>"></div>
                    <div class="col-md-6"><label class="form-label">Role</label><input class="form-control" value="<?= e($user['role_name']) ?>" disabled></div>
                    <div class="col-md-6"><label class="form-label">Designation</label><input class="form-control" name="designation" value="<?= e($user['designation']) ?>" placeholder="e.g. Consultant Pathologist"></div>
                    <div class="col-md-6"><label class="form-label">Qualification</label><input class="form-control" name="qualification" value="<?= e($user['qualification']) ?>" placeholder="e.g. MBBS, MD (Pathology)"></div>
                    <div class="col-md-6"><label class="form-label">Medical registration no.</label><input class="form-control" name="registration_no" value="<?= e($user['registration_no']) ?>"></div>
                    <div class="col-md-6"><label class="form-label">Signature image (PNG/JPG)</label><input class="form-control" type="file" name="signature" accept="image/png,image/jpeg">
                        <div class="form-text">Printed on reports you verify/finalize.</div></div>
                    <?php if ($user['signature_path']): ?><div class="col-12"><span class="badge bg-success"><i class="fa-solid fa-signature me-1"></i>Signature on file</span></div><?php endif; ?>
                </div>
                <button class="btn btn-primary mt-3" type="submit">Save profile</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-header">Recent logins</div>
            <div class="table-responsive"><table class="table table-sm">
                <thead><tr><th>When</th><th>IP</th><th>Result</th></tr></thead><tbody>
                <?php foreach ($logins as $l): ?>
                    <tr><td class="small"><?= e(fmt_datetime($l['created_at'])) ?></td><td class="small code"><?= e($l['ip_address']) ?></td>
                        <td><?= $l['success'] ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">' . e($l['failure_reason']) . '</span>' ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div></div>
    </div>
</div>
