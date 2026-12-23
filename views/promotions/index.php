<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="page-title">Promotions</h1>
    <a href="<?= e(url('promotions/edit.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Add promo</a>
</div>

<?php if (!$promos): ?>
    <?= empty_state('bi-ticket-perforated', 'No promo codes yet.', 'Add promo', 'promotions/edit.php') ?>
<?php endif; ?>

<div class="list-group">
    <?php foreach ($promos as $p):
        if (!$p['is_active']) {
            $state = ['Inactive', 'st-cancelled'];
        } elseif ($today < $p['start_date']) {
            $state = ['Upcoming', 'st-confirmed'];
        } elseif ($today > $p['end_date']) {
            $state = ['Expired', 'st-cancelled'];
        } elseif ($p['max_uses'] !== null && (int) $p['uses'] >= (int) $p['max_uses']) {
            $state = ['Used up', 'st-cancelled'];
        } else {
            $state = ['Running', 'st-completed'];
        }
        ?>
        <a href="<?= e(url('promotions/edit.php?id=' . $p['id'])) ?>" class="list-group-item list-group-item-action py-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="fw-bold"><?= e($p['code']) ?></span>
                    <span class="text-body-secondary"><?= e(promo_label($p)) ?></span>
                    <div class="small"><?= e($p['name']) ?></div>
                </div>
                <span class="status <?= $state[1] ?>"><?= $state[0] ?></span>
            </div>
            <div class="small text-body-secondary mt-1">
                <?= e(format_date($p['start_date'])) ?> – <?= e(format_date($p['end_date'])) ?>.
                Used <?= (int) $p['uses'] ?><?= $p['max_uses'] !== null ? ' of ' . (int) $p['max_uses'] : '' ?> times<?= $p['max_uses_per_customer'] !== null ? ', max ' . (int) $p['max_uses_per_customer'] . ' per customer' : '' ?>.
            </div>
        </a>
    <?php endforeach; ?>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
