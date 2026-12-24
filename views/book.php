<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="pub-wrap pub-wide">
    <?= public_flashes() ?>
    <?= booking_steps($step) ?>

    <?php if ($step === 1): ?>
    <!-- Step 1: when -->
    <div class="book-when mt-4">
        <div>
            <h1 class="page-title mb-4">When do you need the car?</h1>
            <?php if ($windowErr): ?><div class="alert alert-warning"><?= e($windowErr) ?></div><?php endif; ?>
            <?= trip_form($pickup, $hours, 'See available cars') ?>
        </div>
        <aside class="book-side returning mb-0">
            <h2>What you need</h2>
            <ul>
                <li>Your IC or passport, and a driving licence that is valid until you return the car.</li>
                <li>A photo of each, the first time you book. Bring the originals when you collect the car.</li>
                <li>Nothing to pay now. You pay when you return the car.</li>
            </ul>
        </aside>
    </div>
    <?php elseif ($step === 2): ?>
    <!-- Step 2: which car -->
    <div class="trip-line mt-4">
        <div><strong><?= e(format_range($pickup, $returnAt)) ?></strong><small><?= e(hours_label($hours)) ?><?= $price ? ', ' . number_format($price['km']) . ' km included' : '' ?></small></div>
        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#changeTime" aria-expanded="false" aria-controls="changeTime">Change time</button>
        <div class="collapse" id="changeTime"><?= trip_form($pickup, $hours, 'Update') ?></div>
    </div>
    <div class="pick-head" id="cars">
        <h1 class="page-title"><?= $freeCars ? count($freeCars) . ' car' . (count($freeCars) === 1 ? '' : 's') . ' free' : 'No cars free' ?></h1>
        <?php if ($price): ?><div class="text-sm-end"><div class="pick-price"><?= money_short($price['total']) ?></div>
            <small><?= $price['surcharge'] > 0 ? 'any car, includes ' . e(date('l', strtotime($pickup))) . ' +' . (float) $price['pct'] . '%' : 'total, any car' ?></small></div><?php endif; ?>
    </div>
    <?php if (!$freeCars): ?>
        <p>Every car is booked for part of that time. A different time or fewer hours may work.</p>
        <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#changeTime" aria-controls="changeTime">Try another time</button>
    <?php else: ?>
        <div class="pick-grid">
            <?php foreach ($freeCars as $c): ?>
                <a class="pick" href="<?= e(url(trip_url($pickup, $hours, (int) $c['id']))) ?>">
                    <?= car_picture($c) ?>
                    <span class="pick-cap"><span><strong><?= e($c['model']) ?></strong><small><?= e(implode(', ', array_filter([car_nickname($c), (string) (int) $c['year']]))) ?></small><?php if (!$price): ?><small><b class="pick-cost"><?= money_short($c['price']['total']) ?></b>, <?= number_format($c['price']['km']) ?> km<?= $c['price']['surcharge'] > 0 ? ', includes ' . e(date('l', strtotime($pickup))) . ' +' . (float) $c['price']['pct'] . '%' : '' ?></small><?php endif; ?><?php if ($places): ?><small>Pickup: <?= e(place_public($c['place_at'])) ?></small><?php endif; ?></span><span class="btn btn-primary btn-sm px-3">Choose</span></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php else: ?>
    <!-- Step 3: details -->
    <div class="book-cols mt-4" id="details">
        <div>
        <h1 class="page-title mb-4"><?= $who ? 'Check and book' : 'Your details' ?></h1>
        <?= form_errors($errors, $fe) ?>

        <?php if (!$who): ?>
            <div class="returning" id="lookup">
                <h2 class="section-title mb-1">Booked with us before?</h2>
                <p class="small text-body-secondary mb-2">Skip typing your details.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-primary" href="<?= e($loginNext) ?>"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>Log in</a>
                    <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#lookupBox" aria-expanded="<?= $lookupErr ? 'true' : 'false' ?>" aria-controls="lookupBox">
                        <i class="bi bi-telephone" aria-hidden="true"></i>Use phone + IC</button>
                </div>
                <div class="collapse <?= $lookupErr ? 'show' : '' ?>" id="lookupBox">
                    <form method="post" class="row g-2 align-items-end mt-1" action="<?= e(url(trip_url($pickup, $hours, (int) $car['id']))) ?>#lookup">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="lookup">
                        <p class="small text-body-secondary mb-0 col-12">Enter your phone number and the last 4 digits of your IC/passport.</p>
                        <?php if ($lookupErr): ?><div class="col-12"><div class="alert alert-danger py-2 small mb-0"><?= e($lookupErr) ?></div></div><?php endif; ?>
                        <div class="col-7"><label class="form-label small mb-1" for="lookup_phone">Phone number</label>
                            <input class="form-control" type="tel" id="lookup_phone" name="lookup_phone" value="<?= e($lookupPhone) ?>" autocomplete="tel" placeholder="012-345 6789"></div>
                        <div class="col-5"><label class="form-label small mb-1" for="lookup_last4">IC last 4</label>
                            <input class="form-control text-uppercase" id="lookup_last4" name="lookup_last4" maxlength="4" autocomplete="off" placeholder="5555"></div>
                        <div class="col-12"><button class="btn btn-outline-primary w-100">Fill in my details</button></div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" novalidate data-validate action="<?= e(url(trip_url($pickup, $hours, (int) $car['id']))) ?>">
            <?= csrf_field() ?>
            <div class="d-none" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>

            <?php if ($who): $licShort = $who['license_expiry'] < substr($returnAt, 0, 10); ?>
            <div class="part">
                <h2 class="section-title">Booking as</h2>
                <div class="fw-semibold"><?= e($who['full_name']) ?></div>
                <div class="small text-body-secondary"><?= e($who['phone']) ?> · <?= e(strtoupper($who['id_type'])) ?> ending <?= e(substr($who['id_number'], -4)) ?>
                    · licence until <span class="<?= $licShort ? 'text-danger fw-semibold' : '' ?>"><?= e(format_date($who['license_expiry'])) ?></span></div>
                <?php if ($licShort): ?>
                    <div class="alert alert-warning py-2 small mt-2 mb-0">Your licence on file expires before the return date.
                        <?= $me ? '<a href="' . e(url('my/profile.php#license')) . '">Update your licence</a> first, or staff will check it.' : 'Bring your renewed licence; our staff will check it.' ?></div>
                <?php endif; ?>
                <?php if ($me): ?>
                    <a class="small d-inline-block mt-2" href="<?= e(url('my/profile.php')) ?>">Edit my details</a>
                <?php else: ?>
                    <div class="small mt-2">Details from your last booking. Something changed? Tell our staff when they confirm.
                        <button class="btn btn-link btn-sm p-0 align-baseline" form="forgetLookup">Not you? Start over</button></div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="part">
                <h2 class="section-title">About you</h2>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label" for="full_name">Full name <span class="optional">(as on IC/passport)</span></label>
                        <input class="form-control<?= inv($fe, 'full_name') ?>" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" autocomplete="name" autocapitalize="words" maxlength="150" required><?= fmsg($fe, 'full_name') ?></div>
                    <div class="col-5 col-sm-4"><label class="form-label" for="id_type">ID type</label>
                        <select class="form-select" id="id_type" name="id_type" data-id-type="id_number">
                            <option value="ic" <?= $form['id_type'] === 'ic' ? 'selected' : '' ?>>IC</option>
                            <option value="passport" <?= $form['id_type'] === 'passport' ? 'selected' : '' ?>>Passport</option>
                        </select></div>
                    <div class="col-7 col-sm-8"><label class="form-label" for="id_number">IC / passport no.</label>
                        <input class="form-control text-uppercase<?= inv($fe, 'id_number') ?>" id="id_number" name="id_number" value="<?= e($form['id_number']) ?>" <?= $form['id_type'] === 'ic' ? 'inputmode="numeric" placeholder="990101015555"' : '' ?> autocomplete="off" maxlength="20" required><?= fmsg($fe, 'id_number') ?></div>
                    <div class="col-sm-6"><label class="form-label" for="phone">Phone <span class="optional">(WhatsApp)</span></label>
                        <input class="form-control<?= inv($fe, 'phone') ?>" type="tel" id="phone" name="phone" value="<?= e($form['phone']) ?>" autocomplete="tel" placeholder="012-345 6789" required><?= fmsg($fe, 'phone') ?></div>
                    <div class="col-sm-6"><label class="form-label" for="license_expiry">Driving licence expiry</label>
                        <input class="form-control<?= inv($fe, 'license_expiry') ?>" type="date" id="license_expiry" name="license_expiry" value="<?= e($form['license_expiry']) ?>" min="<?= e(today()) ?>" required><?= fmsg($fe, 'license_expiry') ?></div>
                    <div class="col-sm-6"><label class="form-label" for="email">Email <span class="optional">(optional, for reminders)</span></label>
                        <input class="form-control<?= inv($fe, 'email') ?>" type="email" id="email" name="email" value="<?= e($form['email']) ?>" autocomplete="email" inputmode="email"><?= fmsg($fe, 'email') ?></div>
                    <?php if (setting_on('ask_faculty')): ?><div class="col-sm-6"><label class="form-label" for="faculty">Faculty <span class="optional">(optional)</span></label>
                        <input class="form-control" id="faculty" name="faculty" value="<?= e($form['faculty']) ?>"></div><?php endif; ?>
                    <div class="col-12">
                        <button class="btn btn-link btn-sm px-0 <?= $showEmergency ? 'd-none' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#emergencyBox" aria-expanded="<?= $showEmergency ? 'true' : 'false' ?>" aria-controls="emergencyBox">+ Add an emergency contact <span class="optional">(optional)</span></button>
                        <div class="collapse <?= $showEmergency ? 'show' : '' ?>" id="emergencyBox"><div class="row g-3">
                            <div class="col-sm-6"><label class="form-label" for="emergency_name">Emergency contact name</label>
                                <input class="form-control" id="emergency_name" name="emergency_name" value="<?= e($form['emergency_name']) ?>"></div>
                            <div class="col-sm-6"><label class="form-label" for="emergency_phone">Emergency contact phone</label>
                                <input class="form-control<?= inv($fe, 'emergency_phone') ?>" type="tel" id="emergency_phone" name="emergency_phone" value="<?= e($form['emergency_phone']) ?>"><?= fmsg($fe, 'emergency_phone') ?></div>
                        </div></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!$who || !$who['ic_file'] || !$who['license_file']): ?>
            <div class="part">
                <h2 class="section-title">Documents</h2>
                <p class="small text-body-secondary">A clear photo of each. Bring the originals at pickup.</p>
                <div class="row g-3">
                    <?php if (!$who || !$who['ic_file']): ?>
                    <div class="col-sm-6"><label class="form-label" for="ic_file">IC / passport photo</label>
                        <input class="form-control<?= inv($fe, 'ic_file') ?>" type="file" id="ic_file" name="ic_file" accept="image/jpeg,image/png,image/webp,application/pdf" data-compress><?= fmsg($fe, 'ic_file') ?></div>
                    <?php endif; ?>
                    <?php if (!$who || !$who['license_file']): ?>
                    <div class="col-sm-6"><label class="form-label" for="license_file">Driving licence photo</label>
                        <input class="form-control<?= inv($fe, 'license_file') ?>" type="file" id="license_file" name="license_file" accept="image/jpeg,image/png,image/webp,application/pdf" data-compress><?= fmsg($fe, 'license_file') ?></div>
                    <?php endif; ?>
                </div>
                <?php if (!$who): ?><p class="small text-body-secondary mt-2 mb-0">Rented from us before and we have your copies? You can leave these empty.</p><?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($places): $here = place_listed($car['place_at']); ?>
            <div class="part">
                <h2 class="section-title">Pickup and return</h2>
                <p class="mb-3">Collect the car at <strong><?= $here ? e($here['name']) : 'a place we tell you when we confirm' ?></strong><?= $here && $here['address'] !== '' ? ', ' . e($here['address']) : '' ?>.
                    <?php if ($here && safe_link($here['maps_url']) !== ''): ?><a href="<?= e(safe_link($here['maps_url'])) ?>" target="_blank" rel="noopener">Open map</a><?php endif; ?></p>
                <label class="form-label" for="return_place">Return the car to</label>
                <select class="form-select<?= inv($fe, 'return_place') ?>" id="return_place" name="return_place">
                    <?php foreach (locations() as $l): ?><option value="<?= e($l['name']) ?>" <?= place_same($l['name'], $form['return_place']) ? 'selected' : '' ?>><?= e($l['name'] . ($l['address'] !== '' ? ', ' . $l['address'] : '')) ?></option><?php endforeach; ?>
                </select><?= fmsg($fe, 'return_place') ?>
                <div class="form-text">Every place is free of charge.</div>
            </div>
            <?php endif; ?>

            <div class="part">
                <h2 class="section-title">Payment</h2>
                <div class="pay-options mb-3" role="radiogroup" aria-label="When to pay">
                    <label class="pay-option" for="pay_counter">
                        <input class="form-check-input" type="radio" name="pay_method" id="pay_counter" value="counter" <?= $form['pay_method'] === 'counter' ? 'checked' : '' ?> data-qr-toggle>
                        <span><strong>Pay when you return the car</strong><small>Cash or DuitNow at the counter</small></span>
                    </label>
                    <?php if ($qrReady): ?>
                    <label class="pay-option" for="pay_qr">
                        <input class="form-check-input" type="radio" name="pay_method" id="pay_qr" value="qr" <?= $form['pay_method'] === 'qr' ? 'checked' : '' ?> data-qr-toggle>
                        <span><strong>Pay now by DuitNow QR</strong><small>Optional – your booking doesn't depend on it</small></span>
                    </label>
                    <?php endif; ?>
                </div>
                <?php if ($qrReady): ?>
                    <div class="pay-qr-box mb-3" id="qrBox">
                        <div class="d-flex flex-column flex-sm-row gap-3 align-items-sm-start">
                            <img src="<?= e(upload_url(setting('duitnow_qr_file'))) ?>" alt="DuitNow QR code" class="pub-qr" loading="lazy">
                            <div class="small">
                                <div class="fs-5 fw-bold"><?= money($price['total']) ?></div>
                                <?php if (setting('payment_details') !== ''): ?><div style="white-space: pre-line"><?= e(setting('payment_details')) ?></div><?php endif; ?>
                                <div class="text-body-secondary mt-1">With a promo code, the total is updated after you book.</div>
                            </div>
                        </div>
                        <label class="form-label mt-2" for="proof">Payment screenshot <span class="optional">(now, or later from your booking link)</span></label>
                        <input class="form-control" type="file" id="proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" data-compress>
                    </div>
                <?php endif; ?>
                <label class="form-label" for="promo_code">Promo code <span class="optional">(optional)</span></label>
                <input class="form-control text-uppercase<?= inv($fe, 'promo_code') ?>" id="promo_code" name="promo_code" value="<?= e($form['promo_code']) ?>" style="max-width: 220px" autocomplete="off"><?= fmsg($fe, 'promo_code') ?>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input<?= inv($fe, 'accept_terms') ?>" type="checkbox" id="accept_terms" name="accept_terms" <?= isset($_POST['accept_terms']) ? 'checked' : '' ?> required>
                <label class="form-check-label" for="accept_terms">I have read and accept the <a href="<?= e(url('terms.php')) ?>" target="_blank" rel="noopener">terms of use</a>, including the distance allowance and late return rules.</label>
                <?= fmsg($fe, 'accept_terms') ?>
            </div>
            <div class="book-bar">
                <button class="btn btn-primary btn-lg w-100">Book now · <?= money($price['total']) ?></button>
            </div>
            <p class="small text-body-secondary text-center mt-2"><?= $me ? 'You can follow and cancel it under My bookings.' : 'Our staff confirm guest bookings. You get a private link to follow yours.' ?></p>
        </form>
        <?php if ($lookup): ?>
            <form method="post" id="forgetLookup" class="d-none"><?= csrf_field() ?><input type="hidden" name="action" value="forget_lookup"></form>
        <?php endif; ?>
        </div>
        <aside class="book-sum">
            <div class="sum-card">
                <?= car_picture($car) ?>
                <div class="sum-body">
                    <strong><?= e($car['model']) ?></strong> <span class="text-body-secondary"><?= e(car_nickname($car)) ?></span>
                    <div class="small text-body-secondary mb-1"><?= e(format_range($pickup, $returnAt)) ?></div>
                    <div class="sum-row sum-more"><span>Length</span><span><?= e(hours_label($hours)) ?></span></div>
                    <div class="sum-row sum-more"><span>Distance included</span><span><?= number_format($price['km']) ?> km</span></div>
                    <?php if ($places): ?><div class="sum-row sum-more"><span>Pickup</span><span class="text-end"><?= e(place_public($car['place_at'])) ?></span></div><?php endif; ?>
                    <?php if ($price['surcharge'] > 0): ?><div class="sum-row sum-more"><span><?= e(date('l', strtotime($pickup))) ?> +<?= (float) $price['pct'] ?>%</span><span><?= money($price['surcharge']) ?></span></div><?php endif; ?>
                    <div class="sum-row sum-total"><span>Total</span><strong><?= money_short($price['total']) ?></strong></div>
                    <a class="small" href="<?= e(url(trip_url($pickup, $hours))) ?>">Change car or time</a>
                </div>
            </div>
        </aside>
    </div>
    <?php endif; ?>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
