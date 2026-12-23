<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). Test email and recent emails, outside the main form.
?>
<div class="card mb-3"><div class="card-body">
    <h2 class="section-title">Send a test</h2>
    <form method="post" class="input-group">
        <?= csrf_field() ?><input type="hidden" name="action" value="email_test">
        <input class="form-control" type="email" name="test_email" autocomplete="email" placeholder="your@email.com" aria-label="Send a test email to">
        <button class="btn btn-outline-primary">Send</button>
    </form>
</div></div>
<?= $log('email') ?>
