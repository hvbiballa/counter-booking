<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="pub-wrap pub-narrow">
    <?= public_flashes() ?>
    <div class="card"><div class="card-body">
        <h1 class="page-title mb-3">Forgot password</h1>
        <?php if ($sent): ?>
            <p>If your account has an email address, we've sent you a link to set a new password. Check your inbox and spam folder.</p>
            <p class="mb-3">No email on your account? Message us and we'll send you a link on WhatsApp.</p>
        <?php else: ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-3"><label class="form-label" for="phone">Your phone number</label>
                    <input class="form-control form-control-lg" type="tel" id="phone" name="phone" value="<?= e($phone) ?>" autocomplete="tel" required autofocus></div>
                <button class="btn btn-primary btn-lg w-100 mb-3">Send me a link</button>
            </form>
            <p class="small text-body-secondary">We email the link if your account has an email. Otherwise message us and we'll send it on WhatsApp.</p>
        <?php endif; ?>
        <?php if ($wa !== ''): ?>
            <a class="btn btn-whatsapp w-100" href="<?= e(whatsapp_message_link($wa, 'Hi, I forgot my password. Please send me a link to set a new one. My phone: ' . $phone)) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i>Ask on WhatsApp</a>
        <?php endif; ?>
        <p class="small mt-3 mb-0"><a class="small d-inline-block" href="<?= e(url('my/login.php')) ?>">Back to log in</a></p>
    </div></div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
