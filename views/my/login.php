<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="pub-wrap pub-narrow">
    <?= public_flashes() ?>
    <div class="card"><div class="card-body">
        <h1 class="page-title mb-3">Log in</h1>
        <?= error_box($errors) ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="mb-3"><label class="form-label" for="phone">Phone number</label>
                <input class="form-control form-control-lg" type="tel" id="phone" name="phone" value="<?= e($phone) ?>" autocomplete="tel" placeholder="e.g. 012-345 6789" required autofocus></div>
            <div class="mb-3"><label class="form-label" for="password">Password</label>
                <div class="input-group"><input class="form-control form-control-lg" type="password" id="password" name="password" autocomplete="current-password" required><?= password_toggle('password') ?></div></div>
            <button class="btn btn-primary btn-lg w-100 mb-3">Log in</button>
        </form>
        <div class="under-links small">
            <a href="<?= e(url('my/forgot.php')) ?>">Forgot password?</a>
            <a href="<?= e(url('my/signup.php' . ($next !== 'my/index.php' ? '?next=' . rawurlencode($next) : ''))) ?>">Create an account</a>
        </div>
    </div></div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
