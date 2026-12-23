<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="auth-wrap">
    <div class="card auth-card">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <div class="brand mb-1">
                    <?= staff_brand() ?>
                </div>
                <h1 class="fs-6 fw-normal text-body-secondary m-0">Staff log in</h1>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($step2): ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="2fa">
                <div class="mb-3">
                    <label class="form-label" for="code">6-digit code from your authenticator app</label>
                    <input class="form-control form-control-lg text-center" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" pattern="[0-9 ]*" required autofocus style="letter-spacing:.3em">
                </div>
                <button class="btn btn-primary w-100">Continue</button>
                <p class="text-center small mt-3 mb-0"><a href="?cancel=1" class="text-body-secondary">Use another account</a> · Lost your phone? Ask the admin to turn off 2-step login.</p>
            </form>
            <?php else: ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input class="form-control" id="username" name="username" value="<?= e($username) ?>"
                           autocomplete="username" autocapitalize="none" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group"><input class="form-control" id="password" name="password" type="password"
                           autocomplete="current-password" required><?= password_toggle('password') ?></div>
                </div>
                <button class="btn btn-primary w-100">Log in</button>
            </form>
            <?php endif; ?>
            <p class="text-center small mt-3 mb-0"><a href="<?= e(url('terms.php')) ?>" class="text-body-secondary">Terms of use</a></p>
        </div>
    </div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
