<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="pub-wrap pub-narrow">
    <?= public_flashes() ?>
    <div class="card"><div class="card-body">
        <h1 class="page-title mb-3">Set your password</h1>
        <?php if (!$c): ?>
            <p class="mb-3">This link has expired or was already used. Ask for a new one.</p>
            <a class="btn btn-primary w-100" href="<?= e(url('my/forgot.php')) ?>">Get a new link</a>
        <?php else: ?>
            <p class="small"><?= e($c['full_name']) ?> · you log in with <strong><?= e($c['phone']) ?></strong></p>
            <?= error_box($errors) ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-3"><label class="form-label" for="password">New password <span class="optional">(at least 8 characters)</span></label>
                    <div class="input-group"><input class="form-control form-control-lg" type="password" id="password" name="password" autocomplete="new-password" required autofocus><?= password_toggle('password') ?></div></div>
                <div class="mb-3"><label class="form-label" for="password2">New password again</label>
                    <div class="input-group"><input class="form-control form-control-lg" type="password" id="password2" name="password2" autocomplete="new-password" required><?= password_toggle('password2') ?></div></div>
                <button class="btn btn-primary btn-lg w-100">Save password</button>
            </form>
        <?php endif; ?>
    </div></div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
