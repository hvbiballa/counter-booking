<?php
require APP_ROOT . '/views/layout/header.php';
?>
<section class="hero <?= $photo !== '' ? 'has-photo' : '' ?>">
    <div class="site-in hero-in">
        <div class="hero-copy">
            <h1><?= e($heroTitle) ?></h1>
            <p><?= e($heroText) ?></p>
        </div>
        <div class="hero-book">
            <?php if ($open): ?>
                <?= trip_form(null, null, 'See available cars') ?>
            <?php else: ?>
                <h2>Book with our team</h2>
                <p>Online booking isn't open right now. Message or call us and we'll arrange your car.</p>
                <div class="d-grid gap-2">
                    <?php if ($wa !== ''): ?><a class="btn btn-whatsapp btn-lg" href="<?= e(wa_link($wa)) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i>WhatsApp us</a><?php endif; ?>
                    <?php if ($tel !== ''): ?><a class="btn btn-outline-secondary btn-lg" href="<?= e(tel_link($tel)) ?>"><i class="bi bi-telephone" aria-hidden="true"></i><?= e($tel) ?></a><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="hero-pic">
            <?php if ($photo !== ''): ?><img src="<?= e(upload_url($photo, 1280)) ?>" alt="" fetchpriority="high"><?php else: ?><?= car_art() ?><?php endif; ?>
        </div>
    </div>
    <?php if ($photo === ''): ?><div class="road" aria-hidden="true"></div><?php endif; ?>
</section>

<?php if ($cars && setting_on('home_show_cars')): ?>
<section class="sec" id="cars">
    <div class="site-in">
        <div class="sec-head"><h2>Our cars</h2><?php if (!$differ): ?><p>Same price whichever one you take.</p><?php endif; ?></div>
        <ul class="car-grid">
            <?php foreach ($cars as $c): ?>
                <li><?= car_picture($c) ?>
                    <div class="car-cap"><strong><?= e($c['model']) ?></strong><span><?= (int) $c['year'] ?><?php if ($differ && ($own = price_tiers((int) $c['price_group_id']))): ?>, from <?= money_short(min(array_map(fn($t) => (float) $t['price'], $own))) ?><?php endif; ?></span></div></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php if ($tiers && setting_on('home_show_prices')): $start = isset($tiers[1]) ? min($sliderMax, (int) $tiers[1]['hours']) : $min; ?>
<section class="sec sec-soft" id="prices">
    <div class="site-in price-in">
        <div class="price-try" data-price-slider data-prices="<?= e(json_encode((object) array_combine($groups, array_map(fn($g) => (object) price_list($sliderMax, $g), $groups)))) ?>" data-book="<?= e(url('book')) ?>">
            <h2>What will it cost?</h2>
            <?php if ($differ): ?>
            <label class="form-label" for="p_group">Kind of car</label>
            <select class="form-select mb-3" id="p_group"><?php foreach ($groups as $g): ?><option value="<?= $g ?>"><?= e(price_groups()[$g]['name']) ?></option><?php endforeach; ?></select>
            <?php endif; ?>
            <label class="price-label" for="p_hours">I need a car for <output id="p_label" for="p_hours"><?= e(hours_label($start)) ?></output></label>
            <input type="range" id="p_hours" min="<?= $min ?>" max="<?= $sliderMax ?>" value="<?= $start ?>">
            <?php $p0 = calculate_price(max($start, min_rental_hours($tiers)), $tiers); ?>
            <div class="price-out" aria-live="polite"><strong id="p_price"><?= money_short($p0['price']) ?></strong><span id="p_km"><?= number_format($p0['km_allowance']) ?> km included</span></div>
            <?php if ($open): ?><a class="btn btn-primary btn-lg" id="p_book" href="<?= e(url('book?hours=' . $start)) ?>">Book this</a><?php endif; ?>
        </div>
        <div class="price-side">
            <?php foreach ($groups as $g): $rates = group_rates($g); ?>
            <div data-price-group="<?= $g ?>">
            <?php if ($differ): ?><h3 class="h6"><?= e(price_groups()[$g]['name']) ?></h3><?php endif; ?>
            <table class="price-table">
                <thead><tr><th scope="col">Package</th><th scope="col">Distance</th><th scope="col">Price</th></tr></thead>
                <tbody><?php foreach (price_tiers($g) as $t): ?><tr><th scope="row"><?= e(hours_label((int) $t['hours'])) ?></th><td><?= number_format((int) $t['km_included']) ?> km</td><td><?= money_short($t['price']) ?></td></tr><?php endforeach; ?></tbody>
            </table>
            <p>Extra distance is <?= e(extra_km_rule_text($rates)) ?>. Late returns are <?= money_short($rates['late']) ?> for each full hour.</p>
            </div>
            <?php endforeach; ?>
            <p>You always get the cheapest mix of packages for your hours.<?php
                $busy = array_filter(weekday_names(), fn($n) => (float) setting('surcharge_' . $n) > 0, ARRAY_FILTER_USE_KEY);
                if ($busy): ?> Pickups on <?= e(implode(', ', array_map(fn($n, $d) => $d . ' add ' . (float) setting('surcharge_' . $n) . '%', array_keys($busy), $busy))) ?>.<?php endif; ?></p>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (setting_on('home_show_how')): ?>
<section class="sec" id="how">
    <div class="site-in">
        <h2>How it works</h2>
        <ol class="how">
            <li><h3>Pick a time and a car</h3><p>You only see cars that are free for all of your hours, with the full price.</p></li>
            <li><h3>Send your documents once</h3><p>A photo of your IC or passport and your driving licence. We keep them for next time.</p></li>
            <li><h3>Collect the car</h3><p>Bring the originals so we can check them at the counter.</p></li>
            <li><h3>Return it and pay</h3><p>Pay when you bring the car back, by cash, bank transfer or DuitNow.</p></li>
        </ol>
    </div>
</section>
<?php endif; ?>

<?php $extraFaq = home_faq(); if (setting_on('home_show_faq') || $extraFaq): ?>
<section class="sec sec-line" id="questions">
    <div class="site-in faq-in">
        <h2>Good to know</h2>
        <div class="faq">
            <?php foreach ($extraFaq as [$ask, $answer]): ?><details><summary><?= e($ask) ?></summary><p class="pre"><?= e($answer) ?></p></details><?php endforeach; ?>
            <?php if (setting_on('home_show_faq')): ?>
            <details><summary>When is my booking confirmed?</summary><p><?= $instant ? 'Straight away if you have an account, we have already checked your documents, and you have no other booking or payment open. Your first booking, and bookings without an account, are confirmed by our staff.' : 'Our staff check every booking and confirm it.' ?></p></details>
            <details><summary>Do I pay a deposit or pay up front?</summary><p>No. You pay the rental when you return the car.<?= $qrReady ? ' If you prefer to pay early, you can use the DuitNow QR on your booking page.' : '' ?></p></details>
            <details><summary>Can I cancel?</summary><p>Yes, from your booking page any time before pickup, as long as you haven't paid yet.</p></details>
            <details><summary>What if I need the car for longer?</summary><p>Ask for more time from your account. If the car is free, our staff confirm the new return time and price.</p></details>
            <details><summary>Do I need an account?</summary><p>No, you can book as a guest. An account saves your details and shows all your bookings in one place.</p></details>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (setting('home_about') !== ''): ?>
<section class="sec sec-line"><div class="site-in faq-in"><h2>About us</h2><p class="about pre"><?= e(setting('home_about')) ?></p></div></section>
<?php endif; ?>

<section class="sec contact" id="contact">
    <div class="site-in contact-in">
        <div>
            <h2><?= $addr !== '' ? 'Where to find us' : 'Talk to us' ?></h2>
            <?php if ($addr !== ''): ?><p class="contact-addr"><?= e($addr) ?></p><?php endif; ?>
            <?php if ($hoursT !== ''): ?><p class="pre"><?= e($hoursT) ?></p><?php endif; ?>
        </div>
        <div class="contact-act">
            <?php if ($wa !== ''): ?><a class="btn btn-light btn-lg" href="<?= e(wa_link($wa)) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i>WhatsApp us</a><?php endif; ?>
            <?php if ($maps !== ''): ?><a class="btn btn-ghost btn-lg" href="<?= e($maps) ?>" target="_blank" rel="noopener"><i class="bi bi-geo-alt" aria-hidden="true"></i>Get directions</a><?php endif; ?>
            <?php if ($tel !== ''): ?><a class="btn btn-ghost btn-lg" href="<?= e(tel_link($tel)) ?>"><i class="bi bi-telephone" aria-hidden="true"></i><?= e($tel) ?></a><?php endif; ?>
            <?php if ($wa === '' && $maps === '' && $tel === '' && $open): ?><a class="btn btn-light btn-lg" href="<?= e(url('book')) ?>">Book a car</a><?php endif; ?>
        </div>
    </div>
</section>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
