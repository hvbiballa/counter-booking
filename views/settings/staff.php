<?php
require APP_ROOT . '/views/layout/header.php';
?>
<h1 class="page-title mb-3">Settings</h1>
<?= error_box($errors) ?>
<form method="post" class="card" data-guard><div class="card-body">
    <?= csrf_field() ?>
    <h2 class="section-title">Gap between rentals</h2>
    <?= gap_fields($s) ?>
    <button class="btn btn-primary w-100 mt-3">Save</button>
</div></form>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
