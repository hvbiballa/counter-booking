<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url('terms.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back to terms"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></a>
    <h1 class="page-title flex-grow-1">Terms history</h1>
    <a href="<?= e(url('terms/edit.php')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-pencil" aria-hidden="true"></i>Edit terms</a>
</div>
<p class="text-body-secondary small">A new version is saved every time the terms are edited and every time prices or distance allowances change.</p>

<div class="list-group">
    <?php foreach ($versions as $v):
        [$label, $cls] = terms_change_types()[$v['change_type']] ?? [$v['change_type'], 'st-cancelled']; ?>
        <a href="<?= e(url('terms/version.php?id=' . $v['id'])) ?>" class="list-group-item list-group-item-action py-3">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="min-w-0">
                    <div class="fw-semibold">Version <?= (int) $v['id'] ?><?= (int) $v['id'] === $latestId ? ' <span class="text-body-secondary fw-normal">(current)</span>' : '' ?></div>
                    <div class="small"><?= e($v['note']) ?></div>
                    <small class="text-body-secondary"><?= e(format_dt_short($v['created_at'])) ?><?= $v['created_by_name'] ? ', by ' . e($v['created_by_name']) : '' ?></small>
                </div>
                <span class="status <?= e($cls) ?>"><?= e($label) ?></span>
            </div>
        </a>
    <?php endforeach; ?>
</div>
<?= pagination($p) ?>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
