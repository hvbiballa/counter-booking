<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="pub-wrap">
    <?= public_flashes() ?>
    <a class="small d-inline-block mb-2" href="<?= e(url('my/index.php')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> My bookings</a>
    <?= error_box($errors) ?>

    <div class="card mb-3"><div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <h1 class="page-title"><span class="visually-hidden">Booking </span><span class="plate plate-lg"><?= e($code) ?></span></h1>
            <?= status_badge($b['status'], $b['return_at']) ?>
        </div>
        <?= trip_progress('approved', $b['status']) ?>
        <?php if ($b['status'] === 'ongoing' && strtotime($b['return_at']) < time()): ?>
            <div class="alert alert-danger py-2 small">Your return time has passed. Please return the car as soon as possible; late returns are charged.</div>
        <?php endif; ?>
        <div class="row g-2">
            <?= detail('Car', e($b['model']) . ' <span class="text-body-secondary">' . e(implode(', ', array_filter([car_nickname($b), $b['status'] === 'ongoing' ? $b['plate_no'] : '']))) . '</span>', 'col-12') ?>
            <?= detail('Pickup', e(format_datetime($b['pickup_at']))) ?>
            <?= detail('Return', e(format_datetime($b['return_at']))) ?>
            <?= detail('Duration', e(format_hours((int) $b['duration_hours']))) ?>
            <?= detail('Distance included', $b['km_allowance'] !== null ? number_format((int) $b['km_allowance']) . ' km' : '—') ?>
                <?php [$from, $to] = booking_places($b); if ($from !== '' && ($to !== '' || $b['status'] === 'confirmed')): ?>
                    <?= detail('Pickup location', place_html($from), 'col-12') ?>
                    <?php if ($to !== ''): ?><?= detail('Return the car to', place_html($to), 'col-12') ?><?php endif; ?>
                <?php endif; ?>
        </div>
    </div></div>

    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Price</h2>
        <div class="d-flex justify-content-between small"><span>Rental (<?= e($b['price_breakdown']) ?>)</span><span><?= money($b['base_price']) ?></span></div>
        <?php if ((float) $b['surcharge'] > 0): ?>
            <div class="d-flex justify-content-between small"><span><?= e(date('l', strtotime($b['pickup_at']))) ?> surcharge</span><span><?= money($b['surcharge']) ?></span></div>
        <?php endif; ?>
        <?php if ((float) $b['discount'] > 0): ?>
            <div class="d-flex justify-content-between small text-success"><span>Promo<?= $b['promo_code'] ? ' ' . e($b['promo_code']) : '' ?></span><span>−<?= money($b['discount']) ?></span></div>
        <?php endif; ?>
        <div class="d-flex justify-content-between fw-semibold border-top mt-1 pt-1"><span>Rental total</span><span><?= money($b['final_price']) ?></span></div>
        <?php foreach ($payments as $pay): ?>
            <div class="d-flex justify-content-between small"><span><?= $pay['kind'] === 'refund' ? 'Refunded' : 'Paid' ?> by <?= e(payment_methods()[$pay['method']] ?? $pay['method']) ?>, <?= e(format_dt_short($pay['paid_at'])) ?></span><span><?= money(abs((float) $pay['amount'])) ?></span></div>
        <?php endforeach; ?>
        <?php if ($payments && $balance > 0 && $b['status'] !== 'cancelled'): ?><div class="d-flex justify-content-between fw-semibold"><span>Still to pay</span><span><?= money($balance) ?></span></div><?php endif; ?>
        <?php if ((float) $b['deposit_held'] > 0): ?><div class="d-flex justify-content-between small"><span>Deposit we hold for you</span><span><?= money($b['deposit_held']) ?></span></div><?php endif; ?>
        <div class="small mt-1">
            <?php if ($b['payment_status'] === 'paid'): ?>
                <span class="text-success"><i class="bi bi-check-circle" aria-hidden="true"></i> Paid</span>
            <?php elseif ($b['status'] === 'completed'): ?>
                <span class="text-danger"><i class="bi bi-info-circle" aria-hidden="true"></i> Not paid yet. Please pay at the counter or contact us.</span>
            <?php elseif (in_array($b['status'], ['confirmed', 'ongoing'], true)): ?>
                <span class="text-body-secondary">You pay when you return the car (cash or DuitNow).</span>
            <?php endif; ?>
        </div>

        <?php if ($charges): ?>
            <h3 class="h6 mt-3 mb-1">Extra charges</h3>
            <?php foreach ($charges as $ch): ?>
                <div class="d-flex justify-content-between small <?= $ch['waived'] ? 'text-body-secondary' : '' ?>">
                    <span><?= e($ch['description']) ?><?= $ch['waived'] ? ' (waived)' : ($ch['paid_at'] ? ' (paid)' : '') ?></span>
                    <span class="<?= $ch['waived'] ? 'text-decoration-line-through' : '' ?>"><?= money($ch['amount']) ?></span>
                </div>
            <?php endforeach; ?>
            <?php if ($due > 0): ?>
                <div class="d-flex justify-content-between fw-semibold text-danger border-top mt-1 pt-1"><span>Extra charges to pay</span><span><?= money($due) ?></span></div>
            <?php endif; ?>
        <?php endif; ?>
    </div></div>

    <?php if ($ext): ?>
        <div class="card mb-3 border-warning"><div class="card-body">
            <h2 class="section-title">More time requested</h2>
            <p class="small mb-2">+<?= (int) $ext['extra_hours'] ?>h, until <?= e(format_dt_short($ext['new_return_at'])) ?><?= (float) $ext['extra_price'] > 0 ? ', about +' . money($ext['extra_price']) : '' ?>. Waiting for our staff to confirm.</p>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="extend_cancel">
                <button class="btn btn-outline-secondary btn-sm">Withdraw request</button></form>
        </div></div>
    <?php elseif ($canExtend): ?>
        <div class="card mb-3"><div class="card-body">
            <h2 class="section-title">Need more time?</h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="extend">
                <label class="form-label" for="extra_hours">Extra hours</label>
                <input class="form-control mb-1" id="extra_hours" name="extra_hours" inputmode="numeric" value="<?= e(post('extra_hours')) ?>" required>
                <?= hour_chips('extra_hours', [1, 2, 3, 6, 12, 24]) ?>
                <label class="form-label mt-2" for="note">Note <span class="optional">(optional)</span></label>
                <input class="form-control mb-2" id="note" name="note" maxlength="255" value="<?= e(post('note')) ?>">
                <button class="btn btn-primary w-100">Ask for more time</button>
                <div class="form-text">Extra time is <?= money(booking_rates($b)['ext']) ?> for each hour. We check the car is free and confirm the new price. Until we confirm, please plan to return on time.</div>
            </form>
        </div></div>
    <?php endif; ?>
    <?php foreach ($history as $x): ?>
        <p class="small text-body-secondary mb-2"><i class="bi bi-hourglass" aria-hidden="true"></i> More time (+<?= (int) $x['extra_hours'] ?>h):
            <?= $x['status'] === 'approved' ? '<span class="text-success">approved</span>, new return ' . e(format_dt_short($x['new_return_at'])) . ((float) $x['extra_price'] > 0 ? ', +' . money($x['extra_price']) : '')
                : e($x['status']) . ($x['reason'] ? ': ' . e($x['reason']) : '') ?></p>
    <?php endforeach; ?>

    <?php if ($canPay): $payOpen = (bool) $req['proof_file']; ?>
        <?php if (!$payOpen): ?>
            <button class="btn btn-outline-secondary w-100 mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#pay" aria-expanded="false" aria-controls="pay">
                <i class="bi bi-qr-code" aria-hidden="true"></i>Prefer to pay now? Pay by DuitNow QR</button>
        <?php endif; ?>
        <div class="card mb-3 <?= $payOpen ? '' : 'collapse' ?>" id="pay"><div class="card-body">
            <h2 class="section-title">Pay early by DuitNow QR <span class="optional">(optional)</span></h2>
            <?php if ($req['proof_file']): ?>
                <p class="text-success small mb-2"><i class="bi bi-check-circle" aria-hidden="true"></i> Payment proof received <?= e(format_dt_short($req['proof_at'])) ?>. We'll check it soon.</p>
            <?php endif; ?>
            <div class="d-flex flex-column flex-sm-row gap-3 align-items-sm-start">
                <img src="<?= e(upload_url($qr)) ?>" alt="DuitNow QR code" class="pub-qr">
                <div>
                    <div class="fs-4 fw-bold"><?= money($balance) ?></div>
                    <div class="small text-body-secondary mb-2">Reference: <?= e($code) ?></div>
                    <?php if (setting('payment_details') !== ''): ?><div class="small mb-2" style="white-space: pre-line"><?= e(setting('payment_details')) ?></div><?php endif; ?>
                </div>
            </div>
            <form method="post" enctype="multipart/form-data" class="mt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="proof">
                <label class="form-label" for="proof"><?= $req['proof_file'] ? 'Upload a different screenshot' : 'After paying, upload the screenshot' ?></label>
                <input class="form-control mb-2" type="file" id="proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                <button class="btn btn-primary w-100">Send payment proof</button>
            </form>
        </div></div>
    <?php endif; ?>

    <div class="d-grid gap-2 mb-3">
        <a class="btn btn-outline-secondary" href="<?= e(url('agreement.php?code=' . $code)) ?>" target="_blank" rel="noopener"><i class="bi bi-file-earmark-text" aria-hidden="true"></i>Rental agreement</a>
        <?php if ($wa !== ''): ?>
            <a class="btn btn-whatsapp" href="<?= e(whatsapp_message_link($wa, 'Hi, about my booking ' . $code . ' (' . $me['full_name'] . ', ' . format_dt_short($b['pickup_at']) . ').')) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i>Message us on WhatsApp</a>
        <?php endif; ?>
        <?php if ($canCancel): ?>
            <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#cancelBox" aria-expanded="false" aria-controls="cancelBox">Cancel this booking</button>
            <div class="collapse" id="cancelBox"><div class="card"><div class="card-body">
                <p class="small mb-2">Cancel booking <?= e($code) ?> for <?= e(format_dt_short($b['pickup_at'])) ?>?</p>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cancel">
                    <button class="btn btn-danger w-100">Yes, cancel it</button></form>
            </div></div></div>
        <?php endif; ?>
    </div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
