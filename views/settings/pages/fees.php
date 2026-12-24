<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). Charges on top of the price tiers.
?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Late return</h2>
        <p class="small">Charged for each full hour late. Set the rate under <a href="<?= e(url('pricing/index.php')) ?>">Pricing</a>.</p>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="late_fee_auto" name="late_fee_auto" <?= $chk('late_fee_auto') ?>>
            <label class="form-check-label" for="late_fee_auto">Add the late fee automatically at return</label>
        </div>
        <div class="row g-3"><?= $num('late_grace_minutes', 'Grace time', 'minutes') ?></div>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Extra distance</h2>
        <p class="small mb-0">Always added when a car comes back over its allowance. Staff can remove a fee with a reason. Set the rates under <a href="<?= e(url('pricing/index.php')) ?>">Pricing</a>.</p>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Busy days</h2>
        <p class="small text-body-secondary">Raise the price of new bookings by pickup day. 0 = normal price.</p>
        <div class="row g-2">
            <?php foreach (weekday_names() as $n => $day): ?>
                <div class="col-6 col-sm-3">
                    <label class="form-label small" for="surcharge_<?= $n ?>"><?= e($day) ?></label>
                    <div class="input-group input-group-sm"><input class="form-control" id="surcharge_<?= $n ?>" name="surcharge_<?= $n ?>" value="<?= $val('surcharge_' . $n) ?>" inputmode="decimal"><span class="input-group-text">%</span></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div></div>
