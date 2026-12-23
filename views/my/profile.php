<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="pub-wrap">
    <?= public_flashes() ?>
    <h1 class="page-title mb-3">My profile</h1>
    <?= error_box($errors) ?>

    <div class="card mb-3"><div class="card-body">
        <div class="row g-2">
            <?= detail('Name', e($me['full_name'])) ?>
            <?= detail(strtoupper($me['id_type']), e($me['id_number'])) ?>
        </div>
        <div class="small text-body-secondary mt-2">To correct your name or IC/passport, message us.
            <?= customer_verified($me) ? '<span class="text-success ms-1"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Documents verified</span>' : '' ?></div>
    </div></div>

    <form method="post" class="card mb-3"><div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="details">
        <h2 class="section-title">Contact details</h2>
        <div class="row g-3">
            <div class="col-sm-6"><label class="form-label" for="phone">Phone (WhatsApp) <span class="optional">– your login</span></label>
                <input class="form-control" type="tel" id="phone" name="phone" value="<?= e($form['phone']) ?>" autocomplete="tel" required></div>
            <div class="col-sm-6"><label class="form-label" for="email">Email <span class="optional">(optional)</span></label>
                <input class="form-control" type="email" id="email" name="email" value="<?= e($form['email']) ?>" autocomplete="email"></div>
            <?php if (setting_on('ask_faculty')): ?><div class="col-sm-6"><label class="form-label" for="faculty">Faculty <span class="optional">(optional)</span></label>
                <input class="form-control" id="faculty" name="faculty" value="<?= e($form['faculty']) ?>"></div><?php endif; ?>
            <div class="col-sm-6"><label class="form-label" for="emergency_name">Emergency contact name <span class="optional">(optional)</span></label>
                <input class="form-control" id="emergency_name" name="emergency_name" autocomplete="off" value="<?= e($form['emergency_name']) ?>"></div>
            <div class="col-sm-6"><label class="form-label" for="emergency_phone">Emergency contact phone <span class="optional">(optional)</span></label>
                <input class="form-control" type="tel" id="emergency_phone" name="emergency_phone" autocomplete="off" value="<?= e($form['emergency_phone']) ?>"></div>
            <div class="col-sm-6"><label class="form-label" for="current_password_d">Current password <span class="optional">(only if you change your phone)</span></label>
                <div class="input-group"><input class="form-control" type="password" id="current_password_d" name="current_password" autocomplete="current-password"><?= password_toggle('current_password_d') ?></div></div>
        </div>
        <button class="btn btn-primary mt-3">Save details</button>
    </div></form>

    <form method="post" enctype="multipart/form-data" class="card mb-3" id="license"><div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="license">
        <h2 class="section-title">Driving licence</h2>
        <p class="small mb-2">Current licence valid until <strong><?= e(format_date($me['license_expiry'])) ?></strong>.
            Renewed it? Upload the new one; we'll check the original at your next pickup.</p>
        <div class="row g-3">
            <div class="col-sm-6"><label class="form-label" for="license_expiry">New expiry date</label>
                <input class="form-control" type="date" id="license_expiry" name="license_expiry" required></div>
            <div class="col-sm-6"><label class="form-label" for="license_file">Photo of the new licence</label>
                <input class="form-control" type="file" id="license_file" name="license_file" accept="image/jpeg,image/png,image/webp,application/pdf" data-compress required></div>
        </div>
        <button class="btn btn-outline-primary mt-3">Update licence</button>
    </div></form>

    <form method="post" class="card mb-4"><div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="password">
        <h2 class="section-title">Password</h2>
        <div class="row g-3">
            <div class="col-12"><label class="form-label" for="current_password">Current password</label>
                <div class="input-group"><input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password" required><?= password_toggle('current_password') ?></div></div>
            <div class="col-sm-6"><label class="form-label" for="password">New password</label>
                <div class="input-group"><input class="form-control" type="password" id="password" name="password" autocomplete="new-password" required><?= password_toggle('password') ?></div></div>
            <div class="col-sm-6"><label class="form-label" for="password2">New password again</label>
                <div class="input-group"><input class="form-control" type="password" id="password2" name="password2" autocomplete="new-password" required><?= password_toggle('password2') ?></div></div>
        </div>
        <button class="btn btn-outline-primary mt-3">Change password</button>
    </div></form>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
