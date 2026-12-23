<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="pub-wrap">
    <?= public_flashes() ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="page-title">Hi, <?= e(first_name($me['full_name'])) ?></h1>
        <a class="btn btn-primary d-none d-md-inline-flex" href="<?= e(url('book.php')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i>Book a car</a>
    </div>

    <?php if ($next): $out = $next['status'] === 'ongoing'; $late = $out && strtotime($next['return_at']) < time(); ?>
        <a class="card next-card mb-3 <?= $late ? 'is-late' : '' ?>" href="<?= e(url('my/booking.php?code=' . booking_code($next))) ?>">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="small text-body-secondary"><?= $out ? 'You have the car' : 'Next pickup' ?></div>
                    <?= status_badge($next['status'], $next['return_at']) ?>
                </div>
                <div class="next-when"><?= $out ? ($late ? 'Return time passed' : 'Return ' . e($when($next['return_at']))) : 'Pickup ' . e($when($next['pickup_at'])) ?></div>
                <div class="fw-semibold"><?= e(format_dt_short($out ? $next['return_at'] : $next['pickup_at'])) ?></div>
                <div class="small text-body-secondary mt-1"><?= e($next['model']) ?><?= car_nickname($next) !== '' ? ' (' . e(car_nickname($next)) . ')' : '' ?><?= $out ? ', ' . e($next['plate_no']) : '' ?> · <?= e(hours_label((int) $next['duration_hours'])) ?> · <?= money($next['final_price']) ?><?= $next['payment_status'] === 'paid' ? ', paid' : '' ?></div>
                <?php if ((int) $next['ext_pending']): ?><div class="small text-warning-emphasis mt-1"><i class="bi bi-hourglass-split" aria-hidden="true"></i> More time requested</div><?php endif; ?>
                <div class="small text-primary mt-2"><?= $out ? 'Details, more time, payment' : 'Details, payment, cancel' ?> <i class="bi bi-chevron-right" aria-hidden="true"></i></div>
            </div>
        </a>
    <?php endif; ?>

    <?php if ($lic !== 'ok'): ?>
        <div class="alert alert-<?= $lic === 'expired' ? 'danger' : 'warning' ?> py-2 small">Your driving licence <?= $lic === 'expired' ? 'expired' : 'expires' ?> on <?= e(format_date($me['license_expiry'])) ?>.
            <a href="<?= e(url('my/profile.php#license')) ?>">Update your licence</a></div>
    <?php endif; ?>
    <?php if ($owed > 0): ?>
        <div class="alert alert-warning py-2 small"><i class="bi bi-cash-coin" aria-hidden="true"></i> You have <?= money($owed) ?> to pay. Please settle it at the counter or contact us.</div>
    <?php endif; ?>
    <div class="small mb-3 <?= customer_verified($me) ? 'text-success' : 'text-body-secondary' ?>">
        <?php if (customer_verified($me)): ?>
            <i class="bi bi-patch-check-fill" aria-hidden="true"></i> IC and licence verified<?php if (setting('online_mode') === 'approval'): ?>.<?php elseif (online_standing_clear(online_standing((int) $me['id']))): ?>: your next booking is confirmed instantly.<?php else: ?>. Our staff will confirm your next booking.<?php endif; ?>
        <?php else: ?>
            <i class="bi bi-info-circle" aria-hidden="true"></i> We check your original IC and licence at your next pickup. Until then, our staff confirm your bookings.
        <?php endif; ?>
    </div>

    <?php if ($waiting): ?>
        <h2 class="section-title">Waiting for confirmation</h2>
        <div class="list-group mb-3">
            <?php foreach ($waiting as $r): ?>
                <?= $row($r, url('book.php?ref=' . $r['token']), request_badge('pending')) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!$active && !$waiting): ?>
        <?= empty_state('bi-calendar2-plus', 'No upcoming bookings.', 'Book a car', 'book.php') ?>
    <?php elseif ($rest): ?>
        <h2 class="section-title">Also coming up</h2>
        <div class="list-group mb-3">
            <?php foreach ($rest as $b): ?>
                <?= $row($b, url('my/booking.php?code=' . booking_code($b)), status_badge($b['status']),
                    ($b['payment_status'] === 'paid' ? ' · paid' : '') . ((int) $b['ext_pending'] ? ' · more time requested' : '')) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($past): ?>
        <h2 class="section-title mt-3">Past</h2>
        <div class="list-group mb-3">
            <?php foreach ($past as $b): ?>
                <?= $row($b, url('my/booking.php?code=' . booking_code($b)), status_badge($b['status'])) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
