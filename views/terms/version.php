<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="terms-wrap">
    <div class="d-flex align-items-center gap-2 mb-2">
        <a href="<?= e(url('terms/history.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back to history"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></a>
        <h1 class="page-title flex-grow-1">Version <?= $id ?><?= $isCurrent ? ' (current)' : '' ?></h1>
    </div>
    <div class="alert <?= $isCurrent ? 'alert-success' : 'alert-info' ?>">
        <strong><?= e($typeLabel) ?>:</strong> <?= e($v['note']) ?><br>
        <small>Saved <?= e(format_dt_short($v['created_at'])) ?><?= $v['created_by_name'] ? ' by ' . e($v['created_by_name']) : '' ?>. Prices shown are the prices at that time.</small>
    </div>
    <?php if (!$isCurrent): ?>
        <form method="post" class="mb-3 no-print">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="restore">
            <button class="btn btn-outline-primary w-100"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>Restore this text as the current version</button>
            <div class="form-text">The current prices stay as they are. The restore is saved as a new version.</div>
        </form>
    <?php endif; ?>

    <div class="terms card"><div class="card-body">
        <?= $view['summary'] ?>
        <?= $view['body'] ?>
    </div></div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
