<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-3 gap-2">
    <h1 class="page-title flex-grow-1">Staff</h1>
    <a href="<?= e(url('activity.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-clock-history" aria-hidden="true"></i>Activity</a>
    <a href="<?= e(url('staff/edit.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Add staff</a>
</div>

<div class="list-group">
    <?php foreach ($users as $u): ?>
        <a href="<?= e(url('staff/edit.php?id=' . $u['id'])) ?>"
           class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 <?= $u['is_active'] ? '' : 'text-body-secondary' ?>">
            <i class="bi bi-person-circle fs-3"></i>
            <div class="flex-grow-1 min-w-0">
                <div class="fw-semibold text-truncate">
                    <?= e($u['name']) ?>
                    <?php if ((int) $u['id'] === (int) $me['id']): ?><small class="text-body-secondary">(you)</small><?php endif; ?>
                </div>
                <small class="text-body-secondary">@<?= e($u['username']) ?>, <?= $u['last_active'] ? 'last active ' . e(format_dt_short($u['last_active'])) : 'no activity yet' ?></small>
            </div>
            <div class="text-end">
                <span class="status <?= $u['role'] === 'admin' ? 'st-confirmed' : 'st-cancelled' ?> text-capitalize"><?= e($u['role']) ?></span>
                <?php if ($u['is_active']): ?>
                    <div class="small text-body-secondary mt-1"><?= $u['totp_enabled'] ? '<i class="bi bi-shield-check text-success" aria-hidden="true"></i> 2-step on' : '2-step off' ?></div>
                <?php endif; ?>
                <?php if (!$u['is_active']): ?>
                    <span class="status st-no_show mt-1">Inactive</span>
                <?php endif; ?>
            </div>
        </a>
    <?php endforeach; ?>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
