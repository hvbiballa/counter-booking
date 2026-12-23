<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="pub-wrap">
    <?= public_flashes() ?>
    <h1 class="page-title mb-1">Create an account</h1>
    <p class="small text-body-secondary mb-3">Fill this in once. Next time you book, just pick a time and a car. Already have an account? <a href="<?= e(url('my/login.php')) ?>">Log in</a>.</p>
    <?= form_errors($errors, $fe) ?>
    <?php if ($onFile && $wa !== ''): ?>
        <a class="btn btn-whatsapp w-100 mb-3" href="<?= e(whatsapp_message_link($wa, 'Hi, I rented from you before and would like to set up my online account. My name: ' . $form['full_name'] . ', phone: ' . $form['phone'] . '.')) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i>Ask for my account link on WhatsApp</a>
    <?php endif; ?>
    <?php if ($claim): $verifiedBefore = !empty($claim['docs_verified_at']); ?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Welcome back</h2>
        <div class="fw-semibold"><?= e($claim['full_name']) ?></div>
        <div class="small text-body-secondary"><?= e($claim['phone']) ?> · <?= e(strtoupper($claim['id_type'])) ?> ending <?= e(substr($claim['id_number'], -4)) ?></div>
        <p class="small mt-2 mb-3">We found your details from a previous rental. To keep them safe, our staff send a link to set your password to the WhatsApp number we have on file.</p>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="claim">
            <button class="btn btn-primary btn-lg w-100 mb-2">Ask for my account link</button>
        </form>
        <p class="small text-body-secondary mb-1">Name wrong, or a new phone number? Message us and we'll fix it.</p>
        <button class="btn btn-link btn-sm p-0" form="forgetClaim">Not you? Start over</button>
    </div></div>
    <form method="post" id="forgetClaim" class="d-none"><?= csrf_field() ?><input type="hidden" name="action" value="forget"></form>
    <?php else: ?>
    <div class="card mb-3" id="lookup"><div class="card-body">
        <h2 class="section-title">Booked with us before?</h2>
        <p class="small text-body-secondary mb-2">Use your saved details: enter your phone number and the last 4 digits of your IC/passport.</p>
        <?php if ($lookupErr): ?><div class="alert alert-danger py-2 small"><?= e($lookupErr) ?></div><?php endif; ?>
        <form method="post" class="row g-2 align-items-end" action="<?= e(url('my/signup.php' . ($next !== 'my/index.php' ? '?next=' . rawurlencode($next) : ''))) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="lookup">
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="col-7"><label class="form-label small mb-1" for="lookup_phone">Phone number</label>
                <input class="form-control" type="tel" id="lookup_phone" name="lookup_phone" value="<?= e($lookupPhone) ?>" autocomplete="tel"></div>
            <div class="col-5"><label class="form-label small mb-1" for="lookup_last4">IC last 4</label>
                <input class="form-control text-uppercase" id="lookup_last4" name="lookup_last4" maxlength="4" autocomplete="off"></div>
            <div class="col-12"><button class="btn btn-outline-primary w-100">Use my saved details</button></div>
        </form>
    </div></div>
    <h2 class="section-title">New here?</h2>
    <form method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="d-none" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>

        <div class="card mb-3"><div class="card-body">
            <h2 class="section-title">Your details</h2>
            <div class="row g-3">
                <div class="col-12"><label class="form-label" for="full_name">Full name (as on IC/passport)</label>
                    <input class="form-control<?= inv($fe, 'full_name') ?>" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" autocomplete="name" required><?= fmsg($fe, 'full_name') ?></div>
                <div class="col-5 col-sm-4"><label class="form-label" for="id_type">ID type</label>
                    <select class="form-select" id="id_type" name="id_type" data-id-type="id_number">
                        <option value="ic" <?= $form['id_type'] === 'ic' ? 'selected' : '' ?>>IC</option>
                        <option value="passport" <?= $form['id_type'] === 'passport' ? 'selected' : '' ?>>Passport</option>
                    </select></div>
                <div class="col-7 col-sm-8"><label class="form-label" for="id_number">IC / passport no.</label>
                    <input class="form-control text-uppercase<?= inv($fe, 'id_number') ?>" id="id_number" name="id_number" value="<?= e($form['id_number']) ?>" required><?= fmsg($fe, 'id_number') ?></div>
                <div class="col-sm-6"><label class="form-label" for="phone">Phone (WhatsApp) <span class="optional">– you log in with this</span></label>
                    <input class="form-control<?= inv($fe, 'phone') ?>" type="tel" id="phone" name="phone" value="<?= e($form['phone']) ?>" autocomplete="tel" required><?= fmsg($fe, 'phone') ?></div>
                <div class="col-sm-6"><label class="form-label" for="email">Email <span class="optional">(optional, for reminders and password reset)</span></label>
                    <input class="form-control<?= inv($fe, 'email') ?>" type="email" id="email" name="email" value="<?= e($form['email']) ?>" autocomplete="email"><?= fmsg($fe, 'email') ?></div>
                <div class="col-sm-6"><label class="form-label" for="license_expiry">Driving licence expiry</label>
                    <input class="form-control<?= inv($fe, 'license_expiry') ?>" type="date" id="license_expiry" name="license_expiry" value="<?= e($form['license_expiry']) ?>" required><?= fmsg($fe, 'license_expiry') ?></div>
                <?php if (setting_on('ask_faculty')): ?><div class="col-sm-6"><label class="form-label" for="faculty">Faculty <span class="optional">(optional)</span></label>
                    <input class="form-control" id="faculty" name="faculty" value="<?= e($form['faculty']) ?>"></div><?php endif; ?>
                <div class="col-sm-6"><label class="form-label" for="emergency_name">Emergency contact name <span class="optional">(optional)</span></label>
                    <input class="form-control" id="emergency_name" name="emergency_name" autocomplete="off" value="<?= e($form['emergency_name']) ?>"></div>
                <div class="col-sm-6"><label class="form-label" for="emergency_phone">Emergency contact phone <span class="optional">(optional)</span></label>
                    <input class="form-control<?= inv($fe, 'emergency_phone') ?>" type="tel" id="emergency_phone" name="emergency_phone" autocomplete="off" value="<?= e($form['emergency_phone']) ?>"><?= fmsg($fe, 'emergency_phone') ?></div>
            </div>
        </div></div>

        <div class="card mb-3"><div class="card-body">
            <h2 class="section-title">Documents</h2>
            <p class="small text-body-secondary">A clear photo of each. Bring the originals at your first pickup; once we've checked them, your bookings can be confirmed instantly.</p>
            <div class="row g-3">
                <div class="col-sm-6"><label class="form-label" for="ic_file">IC / passport photo</label>
                    <input class="form-control" type="file" data-compress id="ic_file" name="ic_file" accept="image/jpeg,image/png,image/webp,application/pdf" required></div>
                <div class="col-sm-6"><label class="form-label" for="license_file">Driving licence photo</label>
                    <input class="form-control" type="file" data-compress id="license_file" name="license_file" accept="image/jpeg,image/png,image/webp,application/pdf" required></div>
            </div>
        </div></div>

        <div class="card mb-3"><div class="card-body">
            <h2 class="section-title">Password</h2>
            <div class="row g-3">
                <div class="col-sm-6"><label class="form-label" for="password">Password <span class="optional">(at least 8 characters)</span></label>
                    <div class="input-group"><input class="form-control<?= inv($fe, 'password') ?>" type="password" id="password" name="password" autocomplete="new-password" required><?= password_toggle('password') ?></div><?= fmsg($fe, 'password') ?></div>
                <div class="col-sm-6"><label class="form-label" for="password2">Password again</label>
                    <div class="input-group"><input class="form-control" type="password" id="password2" name="password2" autocomplete="new-password" required><?= password_toggle('password2') ?></div></div>
            </div>
        </div></div>

        <div class="form-check mb-3">
            <input class="form-check-input<?= inv($fe, 'accept_terms') ?>" type="checkbox" id="accept_terms" name="accept_terms" <?= isset($_POST['accept_terms']) ? 'checked' : '' ?> required>
            <label class="form-check-label" for="accept_terms">I have read and accept the <a href="<?= e(url('terms.php')) ?>" target="_blank" rel="noopener">terms of use</a>.</label>
            <?= fmsg($fe, 'accept_terms') ?>
        </div>
        <button class="btn btn-primary btn-lg w-100 mb-4">Create my account</button>
    </form>
    <?php endif; ?>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
