<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="terms-wrap">
    <div class="terms-head">
        <div class="flex-grow-1">
            <h1 class="page-title">Terms of use</h1>
            <div class="text-body-secondary small"><?= e(terms_business()) ?> car rental. Last updated <?= e(format_date($terms['created_at'])) ?>.</div>
        </div>
    </div>

    <?php if ($admin): ?>
        <div class="d-flex gap-2 mb-3 no-print">
            <a href="<?= e(url('terms/edit.php')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-pencil" aria-hidden="true"></i>Edit terms</a>
            <a href="<?= e(url('terms/history.php')) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history" aria-hidden="true"></i>Version history</a>
        </div>
    <?php endif; ?>

    <div class="terms">
        <?= $view['summary'] ?>
        <?php if ($view['toc']): ?>
            <nav class="no-print" aria-label="Contents"><ol class="terms-toc"><?= $view['toc'] ?></ol></nav>
        <?php endif; ?>
        <?= $view['body'] ?>
        <p class="no-print mt-4"><button type="button" class="btn btn-outline-secondary btn-sm" data-print><i class="bi bi-printer" aria-hidden="true"></i>Print these terms</button></p>
    </div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
