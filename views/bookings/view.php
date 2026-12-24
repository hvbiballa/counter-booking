<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-2">
    <a href="<?= e(url('bookings/index.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back to bookings"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></a>
    <h1 class="page-title flex-grow-1">Booking #<?= $id ?> <small class="text-body-secondary fw-normal fs-6 text-nowrap" title="Reference the customer sees">Ref <?= e(booking_code($b)) ?></small></h1>
    <?= status_badge($b['status'], $b['return_at']) ?>
</div>

<?php if ($pos !== false): ?>
    <div class="steps mb-3" aria-label="Progress">
        <?php foreach ($order as $i => $key):
            $cls = $i < $pos || $b['status'] === 'completed' ? 'done' : ($i === $pos ? 'now' : ''); ?>
            <div class="step <?= $cls ?>"><div class="bar"></div><div class="label"><?= e($steps[$key]) ?></div></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($overdue): ?>
    <div class="alert alert-danger"><i class="bi bi-alarm" aria-hidden="true"></i> Overdue. The car was due back <?= e(format_dt_short($b['return_at'])) ?>.</div>
<?php endif; ?>
<?php if ($onlineReq && $onlineReq['proof_file'] && $b['payment_status'] === 'unpaid' && $b['status'] !== 'cancelled'): ?>
    <div class="alert alert-info"><i class="bi bi-receipt" aria-hidden="true"></i> The customer paid early by QR and uploaded a <a href="<?= e(upload_url($onlineReq['proof_file'])) ?>" target="_blank" rel="noopener">payment screenshot</a>. Check it in the account, then <a href="<?= e(url('payments/create.php?booking_id=' . $id)) ?>">record the payment</a>.</div>
<?php endif; ?>
<?php if ((int) $b['needs_review'] && in_array($b['status'], ['confirmed'], true)): ?>
    <div class="alert alert-warning review-box"><i class="bi bi-person-exclamation" aria-hidden="true"></i> <strong>Online booking: check the customer before handover.</strong>
        Compare the IC/passport and licence with the <a href="<?= e(url('customers/view.php?id=' . $b['customer_id'])) ?>">uploaded copies</a><?= $onlineReq ? ' (<a href="' . e(url('bookings/request.php?id=' . $onlineReq['id'])) . '">request details</a>)' : '' ?>.</div>
<?php endif; ?>
<?php if ($extReq): ?>
    <div class="card mb-3 border-warning"><div class="card-body">
        <h2 class="section-title"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Customer asks for more time</h2>
        <p class="mb-1">+<?= (int) $extReq['extra_hours'] ?>h: return <?= e(format_dt_short($extReq['old_return_at'])) ?> → <strong><?= e(format_dt_short($extQuote['new_return'])) ?></strong>,
            extra <?= money($extQuote['extra_price']) ?><?= $b['payment_status'] === 'paid' ? ' (added as an extra charge, the rental is already paid)' : ' (added to the rental price)' ?>.</p>
        <?php if ($extReq['note']): ?><p class="small mb-1">Note: <?= e($extReq['note']) ?></p><?php endif; ?>
        <p class="small text-body-secondary mb-2">Asked <?= e(format_dt_short($extReq['created_at'])) ?></p>
        <?php if ($extQuote['error']): ?>
            <div class="alert alert-danger py-2 small"><?= e($extQuote['error']) ?></div>
        <?php else: ?>
            <?php if ($extQuote['warning']): ?><div class="alert alert-warning py-2 small"><?= e($extQuote['warning']) ?></div><?php endif; ?>
            <form method="post" action="<?= e(url('bookings/extension.php')) ?>" class="mb-2">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $extReq['id'] ?>">
                <button class="btn btn-primary w-100" name="action" value="approve"><i class="bi bi-check2-circle" aria-hidden="true"></i>Approve more time</button>
            </form>
        <?php endif; ?>
        <form method="post" action="<?= e(url('bookings/extension.php')) ?>" class="d-flex gap-2">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $extReq['id'] ?>">
            <input class="form-control form-control-sm" name="reason" maxlength="255" placeholder="Reason, if declining" aria-label="Reason for declining">
            <button class="btn btn-outline-danger btn-sm text-nowrap" name="action" value="decline">Decline</button>
        </form>
    </div></div>
<?php endif; ?>
<?php if ($overpaid > 0): ?>
    <div class="alert alert-warning"><i class="bi bi-cash-coin" aria-hidden="true"></i> <?= $b['status'] === 'cancelled' ? 'This booking was cancelled after a payment.' : 'The customer paid more than the price.' ?>
        <?= money($overpaid) ?> can be given back<?= is_admin() ? ': <a href="' . e(url('payments/refund.php?booking_id=' . $id . '&for=rental')) . '">record the refund</a>' : '. Ask an admin to record the refund' ?>.</div>
<?php endif; ?>
<?php if ($deposit > 0 && in_array($b['status'], ['completed', 'cancelled', 'no_show'], true)): ?>
    <div class="alert alert-info"><i class="bi bi-safe" aria-hidden="true"></i> We still hold a deposit of <?= money($deposit) ?>. <a href="<?= e(url('payments/refund.php?booking_id=' . $id . '&for=deposit')) ?>">Return it</a><?= $balance + $chargesDue > 0 ? ', or use it for what is owed (see Price)' : '' ?>.</div>
<?php endif; ?>
<?php foreach ($moves as $m): ?>
    <div class="alert alert-warning"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= e($m) ?></div>
<?php endforeach; ?>
<?php if ($licenseWarning): ?>
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Driving licence expires on <?= e(format_date($b['license_expiry'])) ?>, before the return date.</div>
<?php endif; ?>

<div class="cols">
<div class="c-main">
<div class="card mb-3">
    <div class="card-body">
        <div class="trip">
            <div>
                <div class="d">Pickup</div>
                <div class="t"><?= e(date('g:i A', strtotime($b['pickup_at']))) ?></div>
                <div class="d"><?= e(date('D j M Y', strtotime($b['pickup_at']))) ?></div>
            </div>
            <div class="arrow text-center"><i class="bi bi-arrow-right" aria-hidden="true"></i><div class="d small"><?= (int) $b['duration_hours'] ?>h</div></div>
            <div class="end">
                <div class="d">Return</div>
                <div class="t"><?= e(date('g:i A', strtotime($b['return_at']))) ?></div>
                <div class="d"><?= e(date('D j M Y', strtotime($b['return_at']))) ?></div>
            </div>
        </div>
        <?php if (locations_on() && $b['pickup_place']): ?>
        <div class="row g-2 mt-1">
            <?= detail('Pickup place', place_html($b['pickup_place'])) ?>
            <?= detail($b['status'] === 'completed' ? 'Returned to' : 'Drop-off place', place_html($b['return_place'] ?: $b['pickup_place'])) ?>
        </div>
        <?php endif; ?>
        <hr>
        <div class="d-flex align-items-center gap-3">
            <?php if ($b['photo']): ?>
                <img src="<?= e(upload_url($b['photo'])) ?>" alt="" class="car-thumb">
            <?php else: ?>
                <div class="car-thumb car-thumb-empty"><?= car_art() ?></div>
            <?php endif; ?>
            <div class="min-w-0">
                <div class="fw-semibold"><?= e($b['nickname']) ?> <span class="plate ms-1"><?= e($b['plate_no']) ?></span></div>
                <small class="text-body-secondary"><?= e($b['model']) ?></small>
            </div>
        </div>
    </div>
</div>

<!-- Main actions -->
<div class="d-grid gap-2 mb-3">
    <?php if ($b['status'] === 'confirmed'): ?>
        <a href="<?= e(url('bookings/checkout.php?id=' . $id)) ?>" class="btn btn-primary btn-lg"><i class="bi bi-key" aria-hidden="true"></i>Hand over car</a>
    <?php elseif ($b['status'] === 'ongoing'): ?>
        <a href="<?= e(url('bookings/checkin.php?id=' . $id)) ?>" class="btn btn-primary btn-lg"><i class="bi bi-box-arrow-in-down" aria-hidden="true"></i>Car returned</a>
    <?php endif; ?>
    <?php if ($b['status'] !== 'cancelled' && $b['payment_status'] === 'unpaid'): ?>
        <a href="<?= e(url('payments/create.php?booking_id=' . $id)) ?>" class="btn <?= in_array($b['status'], ['confirmed', 'ongoing'], true) ? 'btn-outline-primary' : 'btn-primary btn-lg' ?>"><i class="bi bi-cash-coin" aria-hidden="true"></i>Record payment of <?= money($balance) ?></a>
    <?php endif; ?>
    <?php if (in_array($b['status'], ['confirmed', 'ongoing'], true) && $deposit <= 0): ?>
        <a href="<?= e(url('payments/create.php?booking_id=' . $id . '&for=deposit')) ?>" class="btn btn-outline-secondary"><i class="bi bi-safe" aria-hidden="true"></i>Take a deposit</a>
    <?php endif; ?>
    <?php if (booking_can_edit($b, current_user())): ?>
        <a href="<?= e(url('bookings/form.php?id=' . $id)) ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil" aria-hidden="true"></i>Change booking</a>
    <?php elseif ($b['payment_status'] === 'paid'): ?>
        <div class="small text-body-secondary text-center"><i class="bi bi-lock" aria-hidden="true"></i> Paid. Only an admin can change this booking.</div>
    <?php endif; ?>
</div>

</div>
<div class="c-side">
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <div class="min-w-0">
                <a class="fw-semibold fs-5 text-decoration-none" href="<?= e(url('customers/view.php?id=' . $b['customer_id'])) ?>"><?= e($b['full_name']) ?></a>
                <div class="small text-body-secondary"><?= e(strtoupper($b['id_type']) . ' ' . $b['id_number']) ?>, <?= e($b['phone']) ?></div>
            </div>
        </div>
        <?= contact_buttons($b['phone']) ?>
        <?php if ($waMessages): ?>
            <div class="dropdown mt-2">
                <button class="btn btn-outline-secondary w-100 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-chat-text" aria-hidden="true"></i>Send a ready message on WhatsApp</button>
                <ul class="dropdown-menu w-100">
                    <?php foreach ($waMessages as $label => $link): ?>
                        <li><a class="dropdown-item" href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php if (valid_email($b['email'])): ?><div class="small text-body-secondary mt-1"><i class="bi bi-envelope" aria-hidden="true"></i> <?= e($b['email']) ?><?= email_ready() ? ' – automatic emails on' : '' ?></div><?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="section-title mb-0">Price</h2>
            <?= $b['status'] !== 'cancelled' ? payment_badge($b['payment_status'], $b['paid_amount']) : '' ?>
        </div>
        <div class="quote-row"><span>Rental (<?= e($b['price_breakdown']) ?>)</span><span><?= money($b['base_price']) ?></span></div>
        <?php if ((float) $b['surcharge'] > 0): ?>
            <div class="quote-row"><span><?= e(date('l', strtotime($b['pickup_at']))) ?> surcharge</span><span>+ <?= money($b['surcharge']) ?></span></div>
        <?php endif; ?>
        <?php if ($b['promotion_id']): ?>
            <div class="quote-row"><span>Promo <?= e($b['promo_code']) ?></span><span class="text-success">− <?= money($b['discount']) ?></span></div>
        <?php endif; ?>
        <div class="quote-row quote-total"><span>Total</span><span><?= money($b['final_price']) ?></span></div>

        <?php if ($payments): ?>
            <h3 class="h6 border-top pt-3 mt-3 mb-1">Money</h3>
            <?php foreach ($payments as $pay): ?>
                <div class="charge-row">
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold"><?= e($pay['kind'] === 'rental' ? 'Payment' : payment_kinds()[$pay['kind']]) ?></div>
                        <div class="small text-body-secondary"><?= e(payment_methods()[$pay['method']] ?? $pay['method']) ?>, <?= e(format_dt_short($pay['paid_at'])) ?> (<?= e($pay['recorded_by_name']) ?>)<?= $pay['proof_file'] ? ' · <a href="' . e(upload_url($pay['proof_file'])) . '" target="_blank" rel="noopener">proof</a>' : '' ?></div>
                        <?php if ($pay['note']): ?><div class="small"><?= nl2br(e($pay['note'])) ?></div><?php endif; ?>
                    </div>
                    <div class="amt"><?= money($pay['amount']) ?></div>
                </div>
            <?php endforeach; ?>
            <?php if ($balance > 0 && $b['status'] !== 'cancelled'): ?><div class="quote-row fw-semibold"><span>Still to pay</span><span><?= money($balance) ?></span></div><?php endif; ?>
            <?php if ($deposit > 0): ?><div class="quote-row"><span>Deposit held</span><span><?= money($deposit) ?></span></div><?php endif; ?>
            <?php if ($deposit > 0 && $balance + $chargesDue > 0 && $b['status'] !== 'cancelled'): ?>
                <form method="post" action="<?= e(url('payments/refund.php?booking_id=' . $id)) ?>" class="mt-2">
                    <?= csrf_field() ?><input type="hidden" name="action" value="use_deposit">
                    <button class="btn btn-outline-primary btn-sm w-100">Pay what is owed (<?= money($balance + $chargesDue) ?>) from the deposit</button>
                </form>
            <?php endif; ?>
            <?php if ($canRefund): ?><a class="btn btn-link btn-sm px-0 mt-1" href="<?= e(url('payments/refund.php?booking_id=' . $id)) ?>"><?= is_admin() ? 'Refund or return the deposit' : 'Return the deposit' ?></a><?php endif; ?>
        <?php endif; ?>
    </div>
</div>

</div>
<div class="c-main">
<?php $dist = booking_distance($b); ?>
<?php if ($b['status'] !== 'cancelled'): ?>
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="section-title mb-0">Distance</h2>
            <?php if ($dist['over'] !== null): ?>
                <?= $dist['over'] > 0
                    ? '<span class="status st-overdue">Over by ' . number_format($dist['over']) . ' km</span>'
                    : '<span class="status st-completed">Within allowance</span>' ?>
            <?php endif; ?>
        </div>
        <?php if ($dist['km'] !== null && $dist['allowance']): ?>
            <div class="dist-bar <?= $dist['over'] > 0 ? 'over' : '' ?>" role="img"
                 aria-label="<?= number_format($dist['km']) ?> of <?= number_format($dist['allowance']) ?> km used">
                <div style="width:<?= min(100, round($dist['km'] / $dist['allowance'] * 100)) ?>%"></div>
            </div>
        <?php endif; ?>
        <div class="row g-3">
            <?= detail('Total distance', $dist['km'] !== null ? '<strong>' . number_format($dist['km']) . ' km</strong>' : '<span class="text-body-secondary">After return</span>') ?>
            <?= detail('Average', $dist['avg'] !== null ? number_format($dist['avg'], 1) . ' km/h' : '<span class="text-body-secondary">After return</span>') ?>
            <?= detail('Allowance', $dist['allowance'] !== null
                ? number_format($dist['allowance']) . ' km<div class="small text-body-secondary">'
                  . 'included in ' . e((string) $b['price_breakdown'])
                  . ($dist['estimated'] ? ', estimated from current prices' : '') . '</div>'
                : '<span class="text-body-secondary">–</span>') ?>
            <?= detail('Mileage', $b['mileage_pickup'] !== null
                ? number_format((int) $b['mileage_pickup']) . ' → ' . ($b['mileage_return'] !== null ? number_format((int) $b['mileage_return']) : '…') . ' km'
                : '<span class="text-body-secondary">Recorded at handover</span>') ?>
            <?php if ($b['mileage_return'] !== null): ?>
                <?= detail('Customer rating', stars($b['rating'] !== null ? (int) $b['rating'] : null)) ?>
                <?php if ($b['comments']): ?>
                    <?= detail('Comments', nl2br(e($b['comments'])), 'col-12') ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($canCharge || $charges): ?>
<div class="card mb-3" id="charges">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <h2 class="section-title mb-0">Extra charges</h2>
            <?php if ($chargesDue > 0): ?><span class="status st-no_show">Due <?= money($chargesDue) ?></span><?php elseif ($charges): ?><span class="status st-completed">Settled</span><?php endif; ?>
        </div>
        <?php if (!$charges): ?>
            <p class="small text-body-secondary mb-2">None.</p>
        <?php endif; ?>
        <?php foreach ($charges as $ch): ?>
            <div class="charge-row <?= $ch['waived'] ? 'waived' : '' ?>">
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold"><?= e(charge_types()[$ch['type']] ?? $ch['type']) ?><?= $ch['auto'] ? ' <small class="text-body-secondary fw-normal">(automatic)</small>' : '' ?></div>
                    <div class="small text-body-secondary"><?= e($ch['description']) ?></div>
                    <?php if ($ch['waived']): ?>
                        <div class="small">Waived: <?= e((string) $ch['waive_reason']) ?></div>
                    <?php elseif ($ch['paid_at']): ?>
                        <div class="small text-success">Paid <?= e(payment_methods()[$ch['paid_method']] ?? '') ?>, <?= e(format_dt_short($ch['paid_at'])) ?><?= $ch['paid_by_name'] ? ' (' . e($ch['paid_by_name']) . ')' : '' ?><?= $ch['proof_file'] ? ' · <a href="' . e(upload_url($ch['proof_file'])) . '" target="_blank" rel="noopener">proof</a>' : '' ?></div>
                    <?php endif; ?>
                </div>
                <div class="text-end">
                    <div class="amt"><?= money($ch['amount']) ?></div>
                    <?php if (!$ch['waived'] && !$ch['paid_at']): ?>
                        <button class="btn btn-link btn-sm p-0 text-danger" type="button" data-bs-toggle="collapse" data-bs-target="#waive<?= (int) $ch['id'] ?>">Waive</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!$ch['waived'] && !$ch['paid_at']): ?>
                <div class="collapse" id="waive<?= (int) $ch['id'] ?>">
                    <form method="post" action="<?= e(url('bookings/charges.php')) ?>" class="input-group input-group-sm my-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="waive"><input type="hidden" name="charge_id" value="<?= (int) $ch['id'] ?>"><input type="hidden" name="id" value="<?= $id ?>">
                        <input class="form-control" name="reason" placeholder="Reason, e.g. traffic jam, customer called ahead" maxlength="255" required aria-label="Reason for waiving">
                        <button class="btn btn-outline-danger">Waive</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($chargesDue > 0): ?>
            <form method="post" action="<?= e(url('bookings/charges.php')) ?>" enctype="multipart/form-data" class="border-top pt-3 mt-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="pay"><input type="hidden" name="id" value="<?= $id ?>">
                <div class="row g-2 align-items-end">
                    <div class="col-6"><label class="form-label small" for="pay_method">Paid by</label>
                        <select class="form-select" id="pay_method" name="method"><?php foreach (payment_methods() as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
                    <div class="col-6"><label class="form-label small" for="charge_proof">Proof <span class="optional">(optional)</span></label>
                        <input class="form-control" type="file" id="charge_proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf"></div>
                    <div class="col-12"><button class="btn btn-primary w-100"><i class="bi bi-cash-coin" aria-hidden="true"></i>Record payment of <?= money($chargesDue) ?></button></div>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($canCharge): ?>
            <?php if ($dist['over'] !== null && $dist['over'] > 0 && !has_charge($id, 'extra_km')): ?>
                <form method="post" action="<?= e(url('bookings/charges.php')) ?>" class="border-top pt-3 mt-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="extra_km"><input type="hidden" name="id" value="<?= $id ?>">
                    <div class="small mb-2"><?= number_format($dist['over']) ?> km over the allowance: <?= e(extra_km_rule_text($rates)) ?>.</div>
                    <button class="btn btn-outline-danger w-100"><i class="bi bi-speedometer2" aria-hidden="true"></i>Add extra km charge of <?= money(extra_km_fee($dist['over'], $rates)) ?></button>
                </form>
            <?php endif; ?>
            <?php $lateOnFile = has_charge($id, 'late'); ?>
            <button class="btn btn-link btn-sm px-0 mt-2" type="button" data-bs-toggle="collapse" data-bs-target="#addCharge" aria-expanded="false" aria-controls="addCharge"><i class="bi bi-plus-lg" aria-hidden="true"></i>Add a charge</button>
            <div class="collapse" id="addCharge">
                <form method="post" action="<?= e(url('bookings/charges.php')) ?>" class="row g-2 mt-1" id="chargeForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= $id ?>">
                    <div class="col-12"><label class="form-label small" for="charge_type">Reason</label>
                        <select class="form-select" id="charge_type" name="type" required>
                            <option value="" selected disabled>Choose…</option>
                            <?php foreach (charge_reasons() as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?>
                        </select></div>

                    <!-- Saman (Summon) -->
                    <div class="col-6" data-for="fine" hidden><label class="form-label small" for="fine_at">Time of saman</label>
                        <input class="form-control" type="datetime-local" id="fine_at" name="fine_at" max="<?= e(date('Y-m-d\TH:i')) ?>"></div>
                    <div class="col-6" data-for="fine" hidden><label class="form-label small" for="fine_location">Location</label>
                        <input class="form-control" id="fine_location" name="fine_location" maxlength="150" placeholder="e.g. Jalan Tun Razak, KL"></div>

                    <!-- Late Return -->
                    <div class="col-6" data-for="late" hidden><label class="form-label small" for="late_hours">Hours late</label>
                        <input class="form-control" type="number" id="late_hours" name="late_hours" min="1" max="720" step="any" inputmode="decimal" placeholder="e.g. 3"></div>
                    <div class="col-6" data-for="late" hidden><label class="form-label small">Amount</label>
                        <div class="form-control-plaintext fw-semibold" id="late_amount" aria-live="polite">–</div></div>
                    <div class="col-12 small text-body-secondary" data-for="late" hidden><?= money($rates['late']) ?> for each full hour; part hours are not counted.<?= $lateOnFile ? ' <span class="text-danger">This booking already has a late return charge.</span>' : '' ?></div>

                    <!-- Other -->
                    <div class="col-12" data-for="other" hidden><label class="form-label small" for="charge_reason">Reason</label>
                        <input class="form-control" id="charge_reason" name="reason" maxlength="255" placeholder="e.g. fuel gauge at 1/4, cleaning, damage to bumper"></div>

                    <!-- Amount (Saman and Other) -->
                    <div class="col-12" data-for="fine other" hidden><label class="form-label small" for="charge_amount">Amount (RM)</label>
                        <input class="form-control" id="charge_amount" name="amount" inputmode="decimal" placeholder="0.00"></div>

                    <div class="col-12"><button class="btn btn-outline-primary w-100">Add charge</button></div>
                </form>
            </div>
            <script>
            (function () {
                const form = document.getElementById('chargeForm');
                if (!form) return;
                const type = form.querySelector('#charge_type');
                const rate = <?= (float) $rates['late'] ?>;
                const required = { fine: ['fine_at', 'fine_location', 'charge_amount'], late: ['late_hours'], other: ['charge_reason', 'charge_amount'] };
                const sync = () => {
                    const t = type.value;
                    form.querySelectorAll('[data-for]').forEach(el => { el.hidden = !el.dataset.for.split(' ').includes(t); });
                    ['fine_at', 'fine_location', 'late_hours', 'charge_reason', 'charge_amount'].forEach(id => {
                        const el = form.querySelector('#' + id);
                        el.required = (required[t] || []).includes(id);
                        el.disabled = el.closest('[data-for]').hidden;
                    });
                };
                const hours = form.querySelector('#late_hours'), out = form.querySelector('#late_amount');
                const calc = () => {
                    const h = Math.floor(parseFloat(hours.value));
                    out.textContent = h >= 1 ? 'RM' + (h * rate).toFixed(2) + ' (' + h + ' full hour' + (h === 1 ? '' : 's') + ')' : '–';
                };
                type.addEventListener('change', sync);
                hours.addEventListener('input', calc);
                sync(); calc();
            })();
            </script>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($photos['pickup'] || $photos['return'] || in_array($b['status'], ['ongoing', 'completed'], true)): ?>
<div class="card mb-3" id="photos">
    <div class="card-body">
        <h2 class="section-title">Condition photos</h2>
        <?php foreach (['pickup' => 'At handover', 'return' => 'At return'] as $stage => $label): ?>
            <div class="small text-body-secondary mb-1"><?= e($label) ?> (<?= count($photos[$stage]) ?>)</div>
            <?php if ($photos[$stage]): ?>
                <div class="photo-grid mb-2">
                    <?php foreach ($photos[$stage] as $ph): ?>
                        <a href="<?= e(upload_url($ph['file'])) ?>" target="_blank" rel="noopener"><img src="<?= e(upload_url($ph['file'])) ?>" alt="<?= e($label) ?> photo" loading="lazy"></a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small mb-2">None.</p>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if (in_array($b['status'], ['ongoing', 'completed'], true)): ?>
            <form method="post" action="<?= e(url('bookings/charges.php')) ?>" enctype="multipart/form-data" class="input-group mt-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="photos"><input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="stage" value="<?= $b['status'] === 'ongoing' ? 'pickup' : 'return' ?>">
                <input class="form-control" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple aria-label="Add photos">
                <button class="btn btn-outline-secondary">Add</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($canTag || $tags): ?>
<div class="card mb-3" id="issues">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="section-title mb-0">How it went</h2>
            <?php if ($canTag): ?>
                <button class="btn btn-link btn-sm p-0" type="button" data-bs-toggle="collapse" data-bs-target="#editTags" aria-expanded="false" aria-controls="editTags"><?= $tags ? 'Change' : 'Mark' ?></button>
            <?php endif; ?>
        </div>
        <?php if ($tags): ?>
            <div class="d-flex flex-wrap gap-1"><?= tag_badges($tags) ?></div>
        <?php else: ?>
            <p class="small text-body-secondary mb-0">Nothing marked.</p>
        <?php endif; ?>
        <?php if ($canTag): ?>
            <div class="collapse" id="editTags">
                <form method="post" action="<?= e(url('bookings/tags.php')) ?>" class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <div class="fw-semibold small mb-1">At pickup</div>
                    <?= tag_chips_input(booking_tag_keys('pickup'), $tags) ?>
                    <div class="fw-semibold small mb-1 mt-3">At return or later <span class="fw-normal text-body-secondary">(e.g. a saman that arrives by post)</span></div>
                    <?= tag_chips_input(booking_tag_keys('return'), $tags) ?>
                    <?php if ($b['status'] === 'completed'): ?>
                        <div class="form-text">Changes also move the customer's star rating for this booking<?= $b['rating'] !== null ? ' (now ' . (int) $b['rating'] . '★)' : '' ?>.</div>
                    <?php endif; ?>
                    <button class="btn btn-primary w-100 mt-3">Save</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<p class="small text-body-secondary">
    <?= $b['source'] === 'online' ? 'Booked online by the customer' . ($b['created_by_name'] ? ', approved by ' . e($b['created_by_name']) : '') : 'Created by ' . e((string) $b['created_by_name']) ?>
    on <?= e(format_dt_short($b['created_at'])) ?>.
    <?php if ($b['terms_accepted_at']): ?>Terms accepted <?= e(format_dt_short($b['terms_accepted_at'])) ?>.<?php endif; ?>
    <a href="<?= e(url('agreement.php?booking=' . $id)) ?>" target="_blank" rel="noopener">Rental agreement</a>
</p>

<?php if ($b['status'] === 'confirmed'): ?>
<div class="d-grid gap-2 mb-4">
    <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#confirmStatus" aria-expanded="false" aria-controls="confirmStatus">Cancel or mark no-show</button>
    <div class="collapse" id="confirmStatus">
        <div class="card"><div class="card-body">
            <p class="small mb-3">This can't be undone. The car becomes free for this time again, and any promo code used is released.</p>
            <form method="post" action="<?= e(url('bookings/status.php')) ?>" class="d-flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <button class="btn btn-danger flex-fill" name="status" value="cancelled">Cancel booking</button>
                <button class="btn btn-outline-danger flex-fill" name="status" value="no_show">Customer didn't come</button>
            </form>
        </div></div>
    </div>
</div>
<?php endif; ?>
</div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
