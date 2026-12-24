<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="terms-wrap agreement">
    <?= document_brand() ?>
    <div class="terms-head">
        <div class="flex-grow-1">
            <h1 class="page-title">Rental agreement</h1>
            <div class="text-body-secondary small"><?= e(business_name()) ?><?= setting('business_address') !== '' ? ', ' . e(setting('business_address')) : '' ?><?= setting('business_phone') !== '' ? ' · ' . e(setting('business_phone')) : '' ?></div>
        </div>
        <div class="text-end"><div class="fw-semibold">Booking <?= e($ref) ?></div><?php if (empty($publicPage)): ?><div class="small text-body-secondary">#<?= $bookingId ?></div><?php endif; ?><div class="small text-body-secondary"><?= e(format_date($b['created_at'])) ?></div></div>
    </div>
    <p class="no-print"><button type="button" class="btn btn-outline-secondary btn-sm" data-print><i class="bi bi-printer" aria-hidden="true"></i>Print or save as PDF</button></p>

    <h2 class="h6 mt-3">Renter</h2>
    <table class="table table-sm">
        <tr><th class="w-25">Name</th><td><?= e($b['full_name']) ?></td></tr>
        <tr><th><?= $b['id_type'] === 'ic' ? 'IC number' : 'Passport' ?></th><td><?= e($b['id_number']) ?></td></tr>
        <tr><th>Phone</th><td><?= e($b['phone']) ?><?= $b['email'] ? ', ' . e($b['email']) : '' ?></td></tr>
        <tr><th>Driving licence expiry</th><td><?= e(format_date($b['license_expiry'])) ?></td></tr>
        <?php if ($b['emergency_name'] || $b['emergency_phone']): ?><tr><th>Emergency contact</th><td><?= e(trim($b['emergency_name'] . ' ' . $b['emergency_phone'])) ?></td></tr><?php endif; ?>
    </table>

    <h2 class="h6">Vehicle and rental period</h2>
    <table class="table table-sm">
        <tr><th class="w-25">Car</th><td><?= e($b['model'] . ' ' . $b['year']) ?>, <?= e($b['plate_no']) ?></td></tr>
        <tr><th>Pickup</th><td><?= e(format_datetime($b['pickup_at'])) ?></td></tr>
        <tr><th>Return by</th><td><?= e(format_datetime($b['return_at'])) ?> (<?= (int) $b['duration_hours'] ?> hours)</td></tr>
        <?php if ($to !== ''): ?><tr><th>Pickup place</th><td><?= e(place_text($from)) ?></td></tr>
        <tr><th>Return place</th><td><?= e(place_text($to)) ?></td></tr><?php endif; ?>
        <tr><th>Distance included</th><td><?= $dist['allowance'] !== null ? number_format($dist['allowance']) . ' km' : '–' ?></td></tr>
        <?php if ($b['mileage_pickup'] !== null): ?><tr><th>Mileage out / in</th><td><?= number_format((int) $b['mileage_pickup']) ?> km<?= $b['mileage_return'] !== null ? ' / ' . number_format((int) $b['mileage_return']) . ' km' : '' ?></td></tr><?php endif; ?>
    </table>

    <h2 class="h6">Price</h2>
    <table class="table table-sm">
        <tr><th class="w-25">Rental (<?= e($b['price_breakdown']) ?>)</th><td class="text-end"><?= money($b['base_price']) ?></td></tr>
        <?php if ((float) $b['surcharge'] > 0): ?><tr><th><?= e(date('l', strtotime($b['pickup_at']))) ?> surcharge</th><td class="text-end">+ <?= money($b['surcharge']) ?></td></tr><?php endif; ?>
        <?php if ((float) $b['discount'] > 0): ?><tr><th>Promo <?= e((string) $b['promo_code']) ?></th><td class="text-end">− <?= money($b['discount']) ?></td></tr><?php endif; ?>
        <tr><th>Total</th><td class="text-end fw-bold"><?= money($b['final_price']) ?> <span class="fw-normal text-body-secondary">(<?= $b['payment_status'] === 'paid' ? 'paid' : ((float) $b['paid_amount'] > 0 ? money($b['paid_amount']) . ' paid, ' . money(booking_balance($b)) . ' to pay' : 'not paid yet') ?>)</span></td></tr>
        <?php if ((float) $b['deposit_held'] > 0): ?><tr><th>Deposit held (returned after the rental)</th><td class="text-end"><?= money($b['deposit_held']) ?></td></tr><?php endif; ?>
        <?php foreach ($charges as $c): ?>
            <tr><th><?= e(charge_types()[$c['type']] ?? $c['type']) ?></th><td class="text-end"><?= money($c['amount']) ?> <span class="text-body-secondary">(<?= $c['paid_at'] ? 'paid' : 'due' ?>)</span></td></tr>
        <?php endforeach; ?>
    </table>

    <p class="small">Fees for this booking: late return <?= money($rates['late']) ?> for each full hour; extra distance <?= e(extra_km_rule_text($rates)) ?>; more time, if agreed, <?= money($rates['ext']) ?> for each hour.</p>

    <h2 class="h6">Acceptance</h2>
    <?php if ($b['terms_accepted_at']): ?>
        <p class="small">The renter accepted the terms of use below online on <?= e(format_datetime($b['terms_accepted_at'])) ?><?= $b['accepted_ip'] ? ' (IP ' . e($b['accepted_ip']) . ')' : '' ?>, terms version <?= (int) $b['terms_version_id'] ?>.</p>
    <?php else: ?>
        <p class="small">By signing, the renter confirms the details above and accepts the terms of use below.</p>
        <div class="row g-4 my-3">
            <div class="col-6"><div style="border-bottom:1px solid #999;height:48px"></div><small>Renter's signature and date</small></div>
            <div class="col-6"><div style="border-bottom:1px solid #999;height:48px"></div><small>For <?= e(business_name()) ?></small></div>
        </div>
    <?php endif; ?>

    <h2 class="h6 mt-4">Terms of use <span class="fw-normal text-body-secondary">(version <?= (int) $terms['id'] ?>, <?= e(format_date($terms['created_at'])) ?>)</span></h2>
    <div class="terms small"><?= $view['summary'] ?><?= $view['body'] ?></div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
