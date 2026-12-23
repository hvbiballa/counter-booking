<?php
require APP_ROOT . '/views/layout/header.php';
?>
<h1 class="page-title mb-3">Payments</h1>

<div class="chips mb-2">
    <?php foreach (['' => 'All'] + payment_methods() as $key => $label): ?>
        <a href="?<?= e(http_build_query(['method' => $key, 'q' => $search])) ?>"
           class="chip <?= $method === $key ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<form class="mb-3">
    <input type="hidden" name="method" value="<?= e($method) ?>">
    <div class="input-group">
        <input class="form-control" type="search" name="q" value="<?= e($search) ?>" placeholder="Customer or booking #id">
        <button class="btn btn-outline-secondary" aria-label="Search"><i class="bi bi-search"></i></button>
    </div>
</form>

<p class="small text-body-secondary">To record a payment, open the booking and tap <strong>Record payment</strong>. <a href="<?= e(url('bookings/index.php?tab=unpaid')) ?>">See unpaid bookings</a></p>

<?php if (!$payments): ?>
    <?= empty_state('bi-cash-coin', $search !== '' || $method !== '' ? 'No payments match.' : 'No payments recorded yet.') ?>
<?php else: ?>
    <div class="list-group">
        <?php foreach ($payments as $pay): ?>
            <a href="<?= e(url('bookings/view.php?id=' . $pay['booking_id'])) ?>" class="list-group-item list-group-item-action py-3">
                <div class="d-flex justify-content-between">
                    <span class="fw-semibold text-truncate">#<?= (int) $pay['booking_id'] ?>, <?= e($pay['full_name']) ?><?= $pay['kind'] !== 'rental' ? ' <small class="text-body-secondary fw-normal">' . e($pay['kind'] === 'charges' ? 'extra charges' : lcfirst(payment_kinds()[$pay['kind']])) . '</small>' : '' ?></span>
                    <span class="fw-semibold text-nowrap"><?= money($pay['amount']) ?></span>
                </div>
                <div class="d-flex justify-content-between small text-body-secondary">
                    <span><?= e(payment_methods()[$pay['method']] ?? (string) $pay['method']) ?>, <?= e(format_dt_short($pay['paid_at'])) ?></span>
                    <span><?= $pay['proof_file'] ? '<i class="bi bi-paperclip" aria-hidden="true"></i> Proof' : '' ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= pagination($p) ?>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
