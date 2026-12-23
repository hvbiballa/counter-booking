<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). Booking from the public site.
?>
    <div class="card mb-3"><div class="card-body">
        <div class="form-check form-switch mb-1">
            <input class="form-check-input" type="checkbox" role="switch" id="online_enabled" name="online_enabled" <?= $chk('online_enabled') ?>>
            <label class="form-check-label fw-semibold" for="online_enabled">Customers can book online</label>
        </div>
        <p class="small mb-0">Share this link: <a href="<?= e(url('')) ?>" target="_blank" rel="noopener" class="text-break"><?= e(app_link('')) ?></a></p>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <fieldset><legend class="section-title">Who confirms a booking?</legend>
            <div class="d-grid gap-2">
                <label class="opt-card"><input class="form-check-input" type="radio" name="online_mode" value="verified" <?= $s['online_mode'] !== 'approval' ? 'checked' : '' ?>><span>Instant for verified customers<small>Staff approve everyone else</small></span></label>
                <label class="opt-card"><input class="form-check-input" type="radio" name="online_mode" value="approval" <?= $s['online_mode'] === 'approval' ? 'checked' : '' ?>><span>Staff approve every booking<small>The car is reserved only after approval</small></span></label>
            </div></fieldset>
        <details class="small mt-3"><summary>When is a booking instant?</summary>
            <p class="mt-2 mb-1">When all of these are true:</p>
            <ul class="mb-0"><li>The customer is logged in, and staff have verified their IC and licence.</li><li>Their licence is valid until the return.</li><li>They have no other upcoming or current booking.</li><li>They owe nothing and aren't flagged.</li></ul></details>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Limits</h2>
        <div class="row g-3">
            <?= $num('online_min_notice_hours', 'Book at least', 'hours ahead') ?>
            <?= $num('online_max_days', 'Book up to', 'days ahead') ?>
            <?= $num('online_max_hours', 'Longest booking', 'hours') ?>
        </div>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Booking form</h2>
        <div class="form-check"><input class="form-check-input" type="checkbox" id="ask_faculty" name="ask_faculty" <?= $chk('ask_faculty') ?>>
            <label class="form-check-label" for="ask_faculty">Ask for the customer's faculty (for rentals at a university)</label></div>
    </div></div>
