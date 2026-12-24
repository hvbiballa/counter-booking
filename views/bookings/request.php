<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url('bookings/requests.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></a>
    <h1 class="page-title flex-grow-1">Online booking</h1>
    <?= request_badge($r['status']) ?>
</div>

<?= error_box($errors) ?>
<?php if ($r['status'] === 'approved' && !$r['handled_by']): ?>
    <div class="alert alert-success py-2"><i class="bi bi-lightning-charge" aria-hidden="true"></i> Confirmed automatically: verified customer.</div>
<?php endif; ?>
<?php if ($r['review_notes'] && in_array($r['status'], ['pending', 'approved'], true) && ($r['booking_status'] ?? 'confirmed') === 'confirmed'): ?>
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <strong>Check:</strong> <?= e($r['review_notes']) ?></div>
<?php endif; ?>
<?php if ($r['booking_id']): ?>
    <div class="alert alert-info py-2">Booking <a href="<?= e(url('bookings/view.php?id=' . $r['booking_id'])) ?>">#<?= (int) $r['booking_id'] ?></a>
        (<?= e(booking_statuses()[$r['booking_status']][0] ?? $r['booking_status']) ?>, <?= e($r['payment_status']) ?>)</div>
<?php endif; ?>

<div class="card mb-3"><div class="card-body">
    <div class="row g-3">
        <?= detail('Pickup', e(format_datetime($r['pickup_at']))) ?>
        <?= detail('Return', e(format_datetime($r['return_at']))) ?>
        <?= detail('Car', e($r['nickname']) . ' <span class="plate ms-1">' . e($r['plate_no']) . '</span>') ?>
        <?php if (locations_on() && $r['pickup_place']): ?><?= detail('Pickup place', place_html($r['pickup_place'])) ?><?= detail('Drop-off place', place_html($r['return_place'] ?: $r['pickup_place'])) ?><?php endif; ?>
        <?= detail('Price', money($r['final_price'] ?? $r['quoted_price']) . ($r['promo_code'] ? ' <small class="text-body-secondary">with ' . e($r['promo_code']) . '</small>' : '')) ?>
        <?= detail('Payment', ($r['payment_status'] ?? '') === 'paid' ? '<span class="text-success">Paid</span>'
            : ($r['proof_file'] ? 'Paid early by DuitNow QR: <a href="' . e(upload_url($r['proof_file'])) . '" target="_blank" rel="noopener">screenshot</a> ' . e(format_dt_short($r['proof_at']))
            : 'When the car is returned' . ($r['pay_method'] === 'qr' ? ' <small class="text-body-secondary">(said they would pay early by QR)</small>' : ''))) ?>
        <?= detail('Received', e(format_dt_short($r['created_at'])) . '<div class="small text-body-secondary">' . ((int) $r['via_account'] ? 'From their account' : 'As a guest (no login)') . '</div>') ?>
    </div>
</div></div>

<h2 class="section-title">Customer</h2>
<div class="card mb-3"><div class="card-body">
    <?php if ($match === 'match' && $matched): ?>
        <p class="small mb-2"><i class="bi bi-person-check text-success" aria-hidden="true"></i> Returning customer: <a href="<?= e(url('customers/view.php?id=' . $matched['id'])) ?>"><?= e($matched['full_name']) ?></a>
            · <?= customer_verified($matched) ? '<span class="text-success"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> IC and licence verified</span>' : '<span class="text-warning-emphasis">IC and licence not verified yet</span>' ?></p>
    <?php elseif ($match === 'mismatch' && $onFile): ?>
        <p class="small text-warning-emphasis mb-2"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> This IC/passport is on file as
            <a href="<?= e(url('customers/view.php?id=' . $onFile['id'])) ?>"><?= e($onFile['full_name']) ?></a> with phone <?= e($onFile['phone']) ?>. Call the customer to make sure it's the same person. Approving links the booking to that record.</p>
    <?php else: ?>
        <p class="small mb-2"><i class="bi bi-person-plus" aria-hidden="true"></i> New customer. Approving adds them to Customers.</p>
    <?php endif; ?>
    <div class="row g-3">
        <?= detail('Name', e($r['full_name'])) ?>
        <?= detail(strtoupper($r['id_type']), e($r['id_number'])) ?>
        <?= detail('Phone', '<a href="' . e(tel_link($r['phone'])) . '">' . e($r['phone']) . '</a>') ?>
        <?= detail('Email', $r['email'] ? e($r['email']) : '<span class="text-body-secondary">—</span>') ?>
        <?= detail('Licence expiry', '<span class="' . ($returnLate ? 'text-danger fw-semibold' : '') . '">' . e(format_date($r['license_expiry'])) . '</span>') ?>
        <?= detail('Faculty', $r['faculty'] ? e($r['faculty']) : '<span class="text-body-secondary">—</span>') ?>
        <?= detail('Emergency contact', $r['emergency_name'] || $r['emergency_phone'] ? e(trim($r['emergency_name'] . ' ' . $r['emergency_phone'])) : '<span class="text-body-secondary">—</span>', 'col-12') ?>
        <?= detail('Terms accepted', e(format_dt_short($r['terms_accepted_at'])) . ' <small class="text-body-secondary">(version ' . (int) $r['terms_version_id'] . ', IP ' . e((string) $r['ip']) . ')</small>', 'col-12') ?>
    </div>
    <div class="row g-3 mt-1">
        <?php foreach ($docs as $label => $file): ?>
            <div class="col-6">
                <small class="text-body-secondary d-block mb-1"><?= e($label) ?></small>
                <?php if (!$file): ?>
                    <span class="text-danger small">Not provided</span>
                <?php elseif (str_ends_with($file, '.pdf')): ?>
                    <a href="<?= e(upload_url($file)) ?>" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Open PDF</a>
                <?php else: ?>
                    <a href="<?= e(upload_url($file)) ?>" target="_blank" rel="noopener"><img src="<?= e(upload_url($file)) ?>" alt="<?= e($label) ?>" class="doc-thumb"></a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <a class="btn btn-whatsapp w-100 mt-3" href="<?= e($wa) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i>WhatsApp the customer</a>
</div></div>

<?php if ($r['status'] === 'pending'): ?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Approve</h2>
        <?php if ($lateCar): ?>
            <div class="alert alert-danger py-2"><i class="bi bi-alarm" aria-hidden="true"></i> <strong><?= e($r['nickname']) ?> is overdue.</strong> It was due back <?= e(format_dt_short($lateCar['return_at'])) ?> from <a href="<?= e(url('bookings/view.php?id=' . $lateCar['id'])) ?>">booking #<?= (int) $lateCar['id'] ?></a> (<?= e($lateCar['full_name']) ?>). Make sure it will be back in time, or choose another car.</div>
        <?php endif; ?>
        <?php if (!$freeCars): ?>
            <p class="text-danger small mb-0">No car is free for this time any more. Decline the request below, or contact the customer for another time.</p>
        <?php else: ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="approve">
                <label class="form-label" for="car_id">Car</label>
                <select class="form-select mb-2" id="car_id" name="car_id">
                    <?php foreach ($freeCars as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" data-price="<?= $groupOf[$c['id']] !== $askedGroup ? e(money($groupPrice[$groupOf[$c['id']]])) : '' ?>" <?= (int) $c['id'] === (int) (post('car_id') ?: $r['car_id']) ? 'selected' : '' ?>><?= e($c['nickname'] . ' (' . $c['plate_no'] . ')') ?><?= (int) $c['id'] === (int) $r['car_id'] ? ' – requested' : '' ?><?= in_array((int) $c['id'], $closeCars, true) ? ' – inside the gap' : '' ?><?= isset($overdue[(int) $c['id']]) ? ' – NOT BACK YET (overdue)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (locations_on()): ?>
                <div class="mb-2"><?= place_field('pickup_place', 'Pickup place', (string) $r['pickup_place'], 'Where the car is') ?></div>
                <div class="mb-3"><?= place_field('return_place', 'Drop-off place', (string) $r['return_place'], 'Same as pickup') ?></div>
                <?php endif; ?>
                <?php if (array_diff($groupOf, [$askedGroup])): ?>
                <fieldset id="carPriceBox" class="border rounded p-2 mb-2">
                    <legend class="fs-6 fw-semibold mb-1">This car has other prices</legend>
                    <div class="form-check"><input class="form-check-input" type="radio" name="car_price" id="cp_old" value="old"><label class="form-check-label" for="cp_old">Keep the requested car's price: <strong><?= money($groupPrice[$askedGroup]) ?></strong></label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="car_price" id="cp_new" value="new"><label class="form-check-label" for="cp_new">Use this car's price: <strong id="cpNew"></strong></label></div>
                    <?php if ($r['promo_code']): ?><div class="form-text">Before promo <?= e($r['promo_code']) ?>.</div><?php endif; ?>
                </fieldset>
                <script>
                (function () {
                    const car = document.getElementById('car_id'), box = document.getElementById('carPriceBox');
                    const sync = () => {
                        const price = (car.selectedOptions[0] || { dataset: {} }).dataset.price || '';
                        box.hidden = !price;
                        document.getElementById('cpNew').textContent = price;
                        box.querySelectorAll('input').forEach(i => { i.disabled = !price; i.required = !!price; });
                    };
                    car.addEventListener('change', sync);
                    sync();
                })();
                </script>
                <?php endif; ?>
                <?php if ($closeCars): ?><div class="form-text mb-2">"Inside the gap" means less than <?= e(gap_label(rental_gap_minutes())) ?> to another rental of that car. You can still approve it.</div><?php endif; ?>
                <?php if (!$carFree): ?><div class="form-text text-warning-emphasis mb-2">The requested car is no longer free; pick another one.</div><?php endif; ?>
                <button class="btn btn-primary btn-lg w-100"><i class="bi bi-check2-circle" aria-hidden="true"></i>Approve and create booking</button>
            </form>
        <?php endif; ?>
    </div></div>
<?php elseif ($r['status'] === 'approved' && $r['booking_id'] && $r['proof_file'] && ($r['payment_status'] ?? '') === 'unpaid' && ($r['booking_status'] ?? '') !== 'cancelled'): ?>
    <a class="btn btn-primary btn-lg w-100 mb-3" href="<?= e(url('payments/create.php?booking_id=' . $r['booking_id'])) ?>"><i class="bi bi-cash-coin" aria-hidden="true"></i>Check the screenshot and record the payment</a>
<?php endif; ?>

<?php if ($r['status'] === 'pending'): ?>
    <div class="d-grid mb-4">
        <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#rejectBox" aria-expanded="false" aria-controls="rejectBox">Decline</button>
        <div class="collapse mt-2" id="rejectBox"><div class="card"><div class="card-body">
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reject">
                <label class="form-label" for="reason">Reason (the customer sees it)</label>
                <input class="form-control mb-2" id="reason" name="reason" maxlength="255" placeholder="e.g. No cars free at that time">
                <button class="btn btn-danger w-100">Decline booking</button>
            </form>
        </div></div></div>
    </div>
<?php endif; ?>
<?php if ($r['status'] === 'rejected'): ?>
    <p class="small text-body-secondary">Declined: <?= e((string) $r['reject_reason']) ?></p>
<?php endif; ?>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
