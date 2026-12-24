<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url('bookings/view.php?id=' . $id)) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back"><i class="bi bi-arrow-left fs-5"></i></a>
    <h1 class="page-title">Hand over car</h1>
</div>

<div class="card">
    <div class="card-body">
        <p class="mb-3">
            <strong><?= e($b['full_name']) ?></strong> takes <strong><?= e($b['nickname']) ?></strong> <span class="plate"><?= e($b['plate_no']) ?></span><br>
            <small class="text-body-secondary">Return due <?= e(format_datetime($b['return_at'])) ?></small>
        </p>
        <?= error_box($errors) ?>
        <?php foreach ($maintAlerts as $a): ?>
            <div class="alert <?= $a['state'] === 'overdue' ? 'alert-danger' : 'alert-warning' ?> py-2">
                <i class="bi bi-wrench-adjustable" aria-hidden="true"></i>
                <strong><?= e($a['label']) ?>:</strong> <?= e(maintenance_due_text($a)) ?>.<?= is_admin() ? '' : ' Tell the admin before handing over the car.' ?>
            </div>
        <?php endforeach; ?>
        <?php foreach (car_document_alerts($b) as $d): ?>
            <div class="alert alert-danger py-2"><i class="bi bi-file-earmark-x" aria-hidden="true"></i> <?= e($d) ?>.</div>
        <?php endforeach; ?>
        <?php if (!$blocked): ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <?php if ($needsReview || $unverified): ?>
                <div class="alert <?= $needsReview ? 'alert-warning' : 'alert-light border' ?> review-box">
                    <?php if ($needsReview): ?>
                        <strong>Online booking: check the customer first.</strong>
                    <?php else: ?>
                        <strong>IC and licence not verified yet.</strong> <span class="optional">(optional)</span>
                    <?php endif; ?>
                    Check the original IC/passport and driving licence<?= $b['ic_file'] || $b['license_file'] ? ' against the uploaded copies: '
                        . ($b['ic_file'] ? '<a href="' . e(upload_url($b['ic_file'])) . '" target="_blank" rel="noopener">IC/passport</a>' : 'no IC copy') . ', '
                        . ($b['license_file'] ? '<a href="' . e(upload_url($b['license_file'])) . '" target="_blank" rel="noopener">license</a>' : 'no licence copy') : '' ?>.
                    Once verified, their online bookings can be confirmed instantly.
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="reviewed" name="reviewed">
                        <label class="form-check-label" for="reviewed">I checked the original IC/passport and licence, and they match this customer.</label>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($place !== ''): ?>
            <div class="mb-3">
                <?php foreach ($moves as $m): ?><div class="alert alert-warning py-2 small"><?= e($m) ?></div><?php endforeach; ?>
                <?= place_field('pickup_place', 'Handed over at', $place) ?>
            </div>
            <?php endif; ?>
            <div class="mb-3">
                <label class="form-label" for="mileage_pickup">Mileage at pickup (km)</label>
                <input class="form-control form-control-lg" id="mileage_pickup" name="mileage_pickup" value="<?= e($mileage) ?>" inputmode="numeric" required autofocus>
                <div class="form-text">Car's last recorded mileage: <?= number_format((int) $b['current_mileage']) ?> km</div>
            </div>
            <div class="mb-3">
                <label class="form-label d-block">How did pickup go? <span class="optional">(optional)</span></label>
                <?= tag_chips_input(booking_tag_keys('pickup'), $tags) ?>
                <?php if ($b['pickup_at'] < now()): ?>
                    <div class="form-text">Pickup was booked for <?= e(format_dt_short($b['pickup_at'])) ?>.</div>
                <?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="photos">Photos of the car <?= $minPhotos ? '<span class="text-danger">(at least ' . $minPhotos . ')</span>' : '<span class="optional">(optional)</span>' ?></label>
                <input class="form-control" type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple capture="environment">
                <div class="form-text">Front, back, both sides, and any existing scratches. Proof if there's a damage dispute later.</div>
            </div>
            <?php if ($b['payment_status'] === 'unpaid'): ?>
                <div class="alert alert-light border py-2 small"><i class="bi bi-cash-coin" aria-hidden="true"></i> Not paid yet: <?= money($b['final_price']) ?>. You can <a href="<?= e(url('payments/create.php?booking_id=' . $id)) ?>">record the payment</a> before or after handover.</div>
            <?php endif; ?>
            <button class="btn btn-primary btn-lg w-100">Car handed over</button>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
