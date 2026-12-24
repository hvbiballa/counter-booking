<?php
    require APP_ROOT . '/views/layout/header.php';
    ?>
    <div class="pub-wrap">
        <?= public_flashes() ?>
        <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
        <?= error_box($errors) ?>

        <div class="card mb-3"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <h1 class="page-title"><?= $r['booking_id'] ? 'Your booking' : 'Booking request' ?></h1>
                <?= request_badge($r['status']) ?>
            </div>
            <?php if ($r['booking_id']): ?><p class="mb-3"><span class="plate plate-lg"><?= e(booking_code((int) $r['booking_id'])) ?></span></p><?php endif; ?>
            <?= trip_progress($r['status'], $r['booking_status'] ?? null) ?>
            <p class="mb-3"><?= e(request_status_text($r)) ?></p>
            <div class="row g-2">
                <?= detail('Car', e($r['model']) . ' <span class="text-body-secondary">' . e(car_nickname($r)) . '</span>', 'col-12') ?>
                <?= detail('Pickup', e(format_datetime($r['pickup_at']))) ?>
                <?= detail('Return', e(format_datetime($r['return_at']))) ?>
                <?= detail('Duration', e(format_hours((int) $r['duration_hours']))) ?>
                <?= detail('Price', '<strong>' . money($amount) . '</strong>' . (($r['payment_status'] ?? '') === 'paid' ? ' <span class="status st-completed">Paid</span>' : '')) ?>
                <?php [$from, $to] = booking_places($r); if ($from !== ''): ?>
                    <?= detail('Pickup location', $r['booking_id'] || $to === '' ? place_html($from) : e(place_public($from)), 'col-12') ?>
                    <?php if ($to !== ''): ?><?= detail('Return the car to', place_html($to), 'col-12') ?><?php endif; ?>
                <?php endif; ?>
            </div>
        </div></div>

        <?php if ($canPay): $payOpen = $r['proof_file'] || $r['pay_method'] === 'qr'; ?>
            <?php if (!$payOpen): ?>
                <button class="btn btn-outline-secondary w-100 mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#pay" aria-expanded="false" aria-controls="pay">
                    <i class="bi bi-qr-code" aria-hidden="true"></i>Prefer to pay now? Pay by DuitNow QR</button>
            <?php endif; ?>
            <div class="card mb-3 <?= $payOpen ? '' : 'collapse' ?>" id="pay"><div class="card-body">
                <h2 class="section-title">Pay early by DuitNow QR <span class="optional">(optional)</span></h2>
                <?php if ($r['proof_file']): ?>
                    <p class="text-success mb-2"><i class="bi bi-check-circle" aria-hidden="true"></i> Payment proof received <?= e(format_dt_short($r['proof_at'])) ?>. We'll check it soon.</p>
                <?php else: ?>
                    <p class="small mb-2">You can also pay when you return the car. Your booking does not depend on paying now.</p>
                <?php endif; ?>
                <div class="d-flex flex-column flex-sm-row gap-3 align-items-sm-start">
                    <?php if ($qr): ?>
                        <img src="<?= e(upload_url($qr)) ?>" alt="DuitNow QR code" class="pub-qr">
                    <?php endif; ?>
                    <div>
                        <div class="fs-4 fw-bold"><?= money($toPay) ?></div>
                        <div class="small text-body-secondary mb-2">Reference: <?= $r['booking_id'] ? e(booking_code((int) $r['booking_id'])) : e($r['full_name']) ?></div>
                        <?php if (setting('payment_details') !== ''): ?><div class="small mb-2" style="white-space: pre-line"><?= e(setting('payment_details')) ?></div><?php endif; ?>
                    </div>
                </div>
                <form method="post" enctype="multipart/form-data" class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="proof">
                    <label class="form-label" for="proof"><?= $r['proof_file'] ? 'Upload a different screenshot' : 'After paying, upload the screenshot' ?></label>
                    <input class="form-control mb-2" type="file" id="proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                    <button class="btn btn-primary w-100">Send payment proof</button>
                </form>
            </div></div>
        <?php endif; ?>

        <div class="card mb-3"><div class="card-body">
            <h2 class="section-title">What to bring</h2>
            <ul class="mb-0 small">
                <li>Your IC or passport and your driving licence (the originals).</li>
                <li>Come on time. Late returns may be charged.</li>
                <li><a href="<?= e(url('terms.php')) ?>" target="_blank" rel="noopener">Terms of use</a><?= $r['booking_id'] ? ' · <a href="' . e(url('agreement.php?ref=' . $r['token'])) . '" target="_blank" rel="noopener">Rental agreement</a>' : '' ?></li>
            </ul>
        </div></div>

        <div class="d-grid gap-2 mb-3">
            <?php if ($wa !== ''): ?>
                <a class="btn btn-whatsapp" href="<?= e(whatsapp_message_link($wa, 'Hi, about my booking' . ($r['booking_id'] ? ' ' . booking_code((int) $r['booking_id']) : '') . ' (' . $r['full_name'] . ', ' . format_dt_short($r['pickup_at']) . ').')) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i>Message us on WhatsApp</a>
            <?php endif; ?>
            <?php if ($canCancel): ?>
                <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#cancelBox" aria-expanded="false" aria-controls="cancelBox">Cancel this booking</button>
                <div class="collapse" id="cancelBox"><div class="card"><div class="card-body">
                    <p class="small mb-2">Are you sure? The car becomes free for others.</p>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="btn btn-danger w-100">Yes, cancel my booking</button></form>
                </div></div></div>
            <?php endif; ?>
        </div>
        <div class="card mb-3"><div class="card-body py-2 small d-flex align-items-center gap-2">
            <i class="bi bi-bookmark text-body-secondary" aria-hidden="true"></i>
            <span class="flex-grow-1">Save this page's link to check your booking later.</span>
            <button class="btn btn-outline-secondary btn-sm text-nowrap" type="button" data-copy="<?= e(app_link('book.php?ref=' . $r['token'])) ?>"><i class="bi bi-link-45deg" aria-hidden="true"></i>Copy link</button>
        </div></div>
        <p class="small text-body-secondary text-center"><?= current_customer() ? '<a href="' . e(url('my/index.php')) . '">My bookings</a> · ' : '<a href="' . e(url('my/signup.php')) . '">Create an account</a> to see all your bookings in one place · ' ?><a href="<?= e(url('book.php')) ?>">Make another booking</a></p>
    </div>
    <?php
    require APP_ROOT . '/views/layout/footer.php';
