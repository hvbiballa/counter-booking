<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). Telegram tools and recent alerts, outside the main form.
?>
<div class="card mb-3"><div class="card-body">
    <h2 class="section-title">Tools</h2>
    <div class="d-flex gap-2 flex-wrap">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="telegram_find"><button class="btn btn-outline-secondary">Find chat IDs</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="telegram_test"><button class="btn btn-outline-primary">Send test</button></form>
    </div>
</div></div>
<?= $log('telegram') ?>
