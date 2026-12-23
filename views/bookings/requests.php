<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-3 gap-2">
    <h1 class="page-title">Online bookings</h1>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('book.php')) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>Public page</a>
</div>
<?php if (!online_enabled()): ?>
    <div class="alert alert-info py-2">Online booking is switched off<?= is_admin() ? '. Turn it on in <a href="' . e(url('settings/index.php?tab=online')) . '">Settings</a>.' : '.' ?></div>
<?php endif; ?>

<div class="chips chips-wrap mb-3">
    <?php foreach ($tabs as $k => $label): $n = (int) ($counts[$k] ?? 0); ?>
        <a href="?tab=<?= e($k) ?>" class="chip <?= $tab === $k ? 'active' : '' ?>"><?= e($label) ?><?= $k === 'action' ? '<span class="chip-n">' . $n . '</span>' : '' ?></a>
    <?php endforeach; ?>
</div>

<?php $extList = $tab === 'action' ? pending_extensions() : []; ?>
<?php if ($extList): ?>
    <h2 class="section-title">More time requested</h2>
    <div class="list-group mb-3">
        <?php foreach ($extList as $x): ?>
            <a class="list-group-item list-group-item-action py-3" href="<?= e(url('bookings/view.php?id=' . $x['booking_id'])) ?>">
                <div class="d-flex justify-content-between gap-2">
                    <div><div class="fw-semibold"><?= e($x['full_name']) ?> <span class="plate ms-1"><?= e($x['plate_no']) ?></span></div>
                        <div class="small text-body-secondary">Booking #<?= (int) $x['booking_id'] ?>: +<?= (int) $x['extra_hours'] ?>h, return <?= e(format_dt_short($x['old_return_at'])) ?> → <?= e(format_dt_short($x['new_return_at'])) ?></div></div>
                    <div class="fw-semibold">+<?= money($x['extra_price']) ?></div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if ($rows): ?><h2 class="section-title">Online bookings</h2><?php endif; ?>
<?php endif; ?>
<?php if ($claims): ?>
    <h2 class="section-title">Account requests</h2>
    <div class="list-group mb-3">
        <?php foreach ($claims as $cl): ?>
            <a class="list-group-item list-group-item-action py-3" href="<?= e(url('customers/view.php?id=' . $cl['customer_id'])) ?>">
                <div class="fw-semibold"><?= e($cl['full_name']) ?></div>
                <div class="small text-body-secondary"><?= e($cl['phone']) ?>, asked <?= e(format_dt_short($cl['created_at'])) ?></div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if (!$rows && !$extList && !$claims): ?>
    <?= empty_state('bi-globe2', $tab === 'action' ? 'Nothing waiting. New online bookings appear here.' : 'Nothing here yet.') ?>
<?php elseif ($rows): ?>
    <div class="list-group">
        <?php foreach ($rows as $r): ?>
            <a class="list-group-item list-group-item-action py-3" href="<?= e(url('bookings/request.php?id=' . $r['id'])) ?>">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="min-w-0">
                        <div class="fw-semibold"><?= e(format_range($r['pickup_at'], $r['return_at'])) ?></div>
                        <div><?= e($r['full_name']) ?> <span class="plate ms-1"><?= e($r['plate_no']) ?></span></div>
                    </div>
                    <div class="text-end">
                        <?= request_badge($r['status']) ?>
                        <div class="fw-semibold mt-1"><?= money($r['quoted_price']) ?></div>
                    </div>
                </div>
                <div class="small text-body-secondary mt-1">
                    <?= e($r['nickname']) ?>, <?= (int) $r['duration_hours'] ?>h ·
                    <?= ($r['payment_status'] ?? '') === 'paid' ? 'Paid' : ($r['proof_file'] ? '<span class="text-success"><i class="bi bi-receipt" aria-hidden="true"></i> Paid early by QR – check it</span>' : 'Pays at return') ?>
                    · received <?= e(format_dt_short($r['created_at'])) ?>
                    <?php if ($r['status'] === 'approved' && !$r['handled_by']): ?> · <i class="bi bi-lightning-charge" aria-hidden="true"></i> confirmed automatically<?php endif; ?>
                </div>
                <?php if ($r['review_notes'] && $r['status'] === 'pending'): ?>
                    <div class="small text-warning-emphasis mt-1"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= e($r['review_notes']) ?></div>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= pagination($p) ?>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
