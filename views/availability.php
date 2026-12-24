<?php
require APP_ROOT . '/views/layout/header.php';
?>
<h1 class="page-title mb-3">Availability</h1>

<?php if (!$cars): ?>
    <?= empty_state('bi-car-front', 'No cars yet.', is_admin() ? 'Add a car' : null, is_admin() ? 'cars/edit.php' : null) ?>
<?php else: ?>

<!-- Timeline -->
<div id="timeline" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <div>
        <h2 class="section-title mb-0">Timeline</h2>
        <small class="text-body-secondary"><?= e($rangeTitle) ?></small>
    </div>
    <div class="chips" role="group" aria-label="Timeline length">
        <?php foreach ($views as $key => [, $label]): ?>
            <a href="<?= e('?' . http_build_query(array_merge($keep, ['view' => $key, 'day' => $startDay])) . '#timeline') ?>" class="chip <?= $view === $key ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</div>
<div class="d-flex gap-2 mb-2">
    <a class="btn btn-outline-secondary btn-sm" href="<?= e($link(['day' => date('Y-m-d', strtotime($startDay . ' -' . $days . ' days'))])) ?>" aria-label="Earlier"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
    <a class="btn btn-outline-secondary btn-sm <?= $startDay === today() ? 'disabled' : '' ?>" <?= $startDay === today() ? 'aria-disabled="true"' : '' ?> href="<?= e($link(['day' => today()])) ?>">Today</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e($link(['day' => date('Y-m-d', strtotime($startDay . ' +' . $days . ' days'))])) ?>" aria-label="Later"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
    <input class="form-control form-control-sm ms-auto tl-date" type="date" name="day" form="tlGoto" value="<?= e($startDay) ?>" aria-label="Go to date">
</div>
<form id="tlGoto" class="mb-2" action="#timeline">
    <?php foreach (array_diff_key($keep, ['car' => 1]) + ['view' => $view] as $k => $v): ?>
        <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
    <?php endforeach; ?>
    <select class="form-select form-select-sm" name="car" aria-label="Show the timeline for">
        <option value="">All cars (<?= count($cards) ?>)</option>
        <?php foreach ($cards as $c): ?>
            <option value="<?= (int) $c['car']['id'] ?>" <?= $carFilter === (int) $c['car']['id'] ? 'selected' : '' ?>>
                <?= e($c['car']['nickname'] . ' (' . $c['car']['plate_no'] . ')') ?><?= $c['inMaint'] ? ' – in maintenance' : '' ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<div class="tl-scroll mb-2" data-view="<?= e($view) ?>"
     data-now="<?= $nowPct ?? '' ?>" data-band="<?= $band ? $band['left'] : '' ?>">
    <div class="tl tl-v-<?= e($view) ?>">
        <div class="tl-row tl-head">
            <div class="tl-label"></div>
            <div class="tl-track">
                <?php foreach ($dayLabels as $d): ?>
                    <div class="tl-day<?= $d['today'] ? ' is-today' : '' ?>" style="left: <?= $d['left'] ?>%; width: <?= $d['width'] ?>%"><span><?= e($d['label']) ?></span></div>
                <?php endforeach; ?>
                <?php foreach ($ticks as $t): if ($t['label'] === '') continue; ?>
                    <span class="tl-tick" style="left: <?= $t['left'] ?>%"><?= e($t['label']) ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="tl-body">
            <?php foreach ($tlCards as $c): ?>
                <div class="tl-row">
                    <div class="tl-label">
                        <span class="fw-semibold text-truncate"><?= e($c['car']['nickname']) ?></span>
                        <span class="tl-plate"><?= e($c['car']['plate_no']) ?></span>
                    </div>
                    <div class="tl-track<?= $c['inMaint'] ? ' is-maint' : '' ?>">
                        <?php foreach ($ticks as $t): ?>
                            <span class="tl-grid<?= $t['major'] ? ' major' : '' ?>" style="left: <?= $t['left'] ?>%"></span>
                        <?php endforeach; ?>
                        <?php if ($c['inMaint']): ?>
                            <span class="tl-maint-label"><i class="bi bi-wrench-adjustable" aria-hidden="true"></i> In maintenance</span>
                        <?php endif; ?>
                        <?php foreach ($c['gaps'] as $g): ?>
                            <a class="tl-gap" href="<?= e($g['href']) ?>" style="left: <?= $g['left'] ?>%; width: <?= $g['width'] ?>%"
                               data-min="<?= $g['min'] ?>" data-max="<?= $g['max'] ?>" title="<?= e($g['title']) ?>" aria-label="<?= e($c['car']['nickname'] . ': ' . $g['label'] . '. ' . $g['title']) ?>">
                                <?php if ($g['px'] >= 46): ?><span><?= e($g['label']) ?></span><?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                        <?php foreach ($c['blocks'] as $b): ?>
                            <?php if (!empty($b['gap'])): ?><span class="tl-between" style="left: <?= $b['left'] ?>%; width: <?= $b['width'] ?>%" aria-hidden="true"></span><?php continue; endif; ?>
                            <a class="tl-block <?= e($b['class']) ?>" href="<?= e(url('bookings/view.php?id=' . $b['id'])) ?>"
                               style="left: <?= $b['left'] ?>%; width: <?= $b['width'] ?>%" title="<?= e($b['title']) ?>" aria-label="<?= e($c['car']['nickname'] . ': ' . $b['label'] . '. ' . $b['title']) ?>">
                                <span><?= e($b['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="tl-overlay" aria-hidden="true">
                <?php if ($pastPct > 0): ?><div class="tl-past" style="width: <?= $pastPct ?>%"></div><?php endif; ?>
                <?php if ($band): ?><div class="tl-band" style="left: <?= $band['left'] ?>%; width: <?= $band['width'] ?>%"></div><?php endif; ?>
                <?php if ($nowPct !== null): ?><div class="tl-now" style="left: <?= $nowPct ?>%"><span>Now</span></div><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($tlHidden): ?>
    <a class="btn btn-outline-secondary w-100 mb-2" href="<?= e($link(['show' => $show + AV_STEP])) ?>">
        <i class="bi bi-chevron-down" aria-hidden="true"></i>Load more cars (<?= $tlHidden ?> more)
    </a>
<?php elseif ($carFilter): ?>
    <a class="btn btn-outline-secondary w-100 mb-2" href="<?= e('?' . http_build_query(array_merge(array_diff_key($keep, ['car' => 1]), ['view' => $view, 'day' => $startDay])) . '#timeline') ?>">Show all cars</a>
<?php endif; ?>

<div class="tl-legend mb-4">
    <span><i class="lg booked"></i>Booked</span>
    <span><i class="lg out"></i>Car out</span>
    <span><i class="lg late"></i>Overdue</span>
    <span><i class="lg done"></i>Completed</span>
    <span><i class="lg free"></i>Free, tap to book</span>
    <?php if ($gapSec): ?><span><i class="lg between"></i>Gap, <?= e(gap_label(rental_gap_minutes())) ?> (<a href="<?= e(url(is_admin() ? 'settings/index.php?tab=rules' : 'settings/staff.php')) ?>">change</a>)</span>
    <?php else: ?><span>No gap between rentals (<a href="<?= e(url(is_admin() ? 'settings/index.php?tab=rules' : 'settings/staff.php')) ?>">change</a>)</span><?php endif; ?>
    <?php if ($band): ?><span><i class="lg band"></i>Your search</span><?php endif; ?>
</div>

<?php endif; ?>

<!-- Check a specific time -->
<h2 class="section-title" id="check">Check a specific time</h2>
<div class="card mb-3">
    <div class="card-body">
        <?= error_box($errors) ?>
        <form class="row g-2" action="#check">
            <?php foreach (array_intersect_key($keep, ['car' => 1, 'show' => 1]) as $k => $v): ?>
                <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
            <?php endforeach; ?>
            <div class="col-sm-6">
                <label class="form-label" for="pickup">Pickup</label>
                <input class="form-control" type="datetime-local" id="pickup" name="pickup" value="<?= e($pickupRaw) ?>" required>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="hours">Duration (hours)</label>
                <input class="form-control" id="hours" name="hours" value="<?= e($hoursRaw) ?>" inputmode="numeric" required>
                <?= hour_chips('hours') ?>
            </div>
            <div class="col-12">
                <button class="btn btn-primary w-100"><i class="bi bi-search" aria-hidden="true"></i>Show free cars</button>
            </div>
        </form>
    </div>
</div>

<?php if ($searchOk): ?>
    <div class="d-flex justify-content-between align-items-end mb-2">
        <div>
            <h3 class="section-title mb-0"><?= $freeCount ?> of <?= count($results) ?> cars free</h3>
            <small class="text-body-secondary"><?= e(format_range($pickup, $returnAt)) ?>. <a href="#timeline">See it on the timeline</a></small>
        </div>
        <?php if ($price): ?><div class="text-end">
            <div class="fw-bold fs-5"><?= money($price['price']) ?></div>
            <small class="text-body-secondary">before promo, <?= e($price['breakdown']) ?></small>
        </div><?php endif; ?>
    </div>

    <div class="list-group mb-3">
        <?php foreach ($results as $r): $car = $r['car']; ?>
            <div class="list-group-item py-3">
                <div class="d-flex align-items-center gap-3">
                    <?php if ($car['photo']): ?>
                        <img src="<?= e(upload_url($car['photo'])) ?>" alt="" class="car-thumb">
                    <?php else: ?>
                        <div class="car-thumb car-thumb-empty"><i class="bi bi-car-front" aria-hidden="true"></i></div>
                    <?php endif; ?>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate"><?= e($car['nickname']) ?> <span class="plate ms-1"><?= e($car['plate_no']) ?></span></div>
                        <small class="text-body-secondary"><?= e($car['model']) ?><?= $r['place'] !== '' ? ', at ' . e($r['place']) : '' ?></small>
                        <?php if (!$price): ?><div class="small fw-semibold"><?= $r['price'] ? money($r['price']['price']) : 'Shortest rental ' . e(format_hours(min_rental_hours(price_tiers((int) $car['price_group_id'])))) ?></div><?php endif; ?>
                    </div>
                    <?php if ($r['free']): ?>
                        <a class="btn <?= $r['close'] ? 'btn-outline-primary' : 'btn-primary' ?> px-4" href="<?= e(url('bookings/form.php?' . http_build_query(['car_id' => $car['id'], 'pickup' => to_dt_local($pickup), 'hours' => $hours]))) ?>">Book</a>
                    <?php elseif ($car['status'] !== 'active'): ?>
                        <?= car_status_badge($car['status']) ?>
                    <?php else: ?>
                        <span class="status st-no_show">Booked</span>
                    <?php endif; ?>
                </div>
                <?php foreach ($r['conflicts'] as $c): ?>
                    <a href="<?= e(url('bookings/view.php?id=' . $c['id'])) ?>" class="d-block small text-danger mt-1">
                        #<?= $c['id'] ?> <?= e($c['full_name']) ?>: <?= e(format_dt_short($c['pickup_at'])) ?> → <?= e(format_dt_short($c['return_at'])) ?>
                    </a>
                <?php endforeach; ?>
                <?php foreach ($r['close'] as $w): ?><div class="small text-warning-emphasis mt-1"><?= e($w) ?></div><?php endforeach; ?>
                <?php if ($r['overdue']): ?>
                    <div class="small text-danger mt-1"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        Not returned yet from #<?= $r['overdue']['id'] ?> (due <?= e(format_dt_short($r['overdue']['return_at'])) ?>)</div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($cards): ?>
<!-- Right now (collapsed by default) -->
<?php
$toneNames = ['free' => 'free', 'short' => 'free', 'out' => 'out', 'wait' => 'waiting', 'late' => 'overdue', 'maint' => 'in maintenance'];
$toneCount = [];
foreach ($cards as $c) {
    $n = $toneNames[$c['state'][0]];
    $toneCount[$n] = ($toneCount[$n] ?? 0) + 1;
}
?>
<details class="now-details mt-4 mb-4">
    <summary>
        <span class="d-flex justify-content-between align-items-baseline gap-2">
            <span class="section-title mb-0">Right now</span>
            <small class="text-body-secondary"><?= e(date('D j M, g:i A')) ?></small>
        </span>
        <span class="now-counts">
            <?php foreach ($toneCount as $n => $k): ?>
                <span class="nc nc-<?= e(str_replace(' ', '-', $n)) ?>"><?= $k ?> <?= e($n) ?></span>
            <?php endforeach; ?>
        </span>
    </summary>
<div class="list-group now-list mt-2">
    <?php foreach ($cards as $c): [$tone, $headline, $detail] = $c['state']; ?>
        <div class="list-group-item now-row tone-<?= e($tone) ?>">
            <span class="now-dot" aria-hidden="true"></span>
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-1">
                    <span class="fw-semibold"><?= e($c['car']['nickname']) ?></span>
                    <span class="plate"><?= e($c['car']['plate_no']) ?></span>
                </div>
                <div class="now-head"><?= e($headline) ?></div>
                <div class="small text-body-secondary"><?= e($detail) ?></div>
                <?php foreach ($c['alerts'] as $a): ?>
                    <div class="small <?= $a['state'] === 'overdue' ? 'text-danger' : 'text-warning-emphasis' ?>">
                        <i class="bi bi-wrench-adjustable" aria-hidden="true"></i> <?= e($a['label']) ?>: <?= e(lcfirst(maintenance_due_text($a))) ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($tone === 'free'): ?>
                <a class="btn btn-primary btn-sm px-3 align-self-center" href="<?= e(url('bookings/form.php?' . http_build_query(['car_id' => $c['car']['id'], 'pickup' => av_next_hour()]))) ?>">Book</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
</details>

<?php endif; ?>

<script>
(function () {
    // Date picker: jump as soon as a date is chosen.
    const go = document.getElementById('tlGoto');
    if (go) {
        document.querySelectorAll('[form=tlGoto], #tlGoto select').forEach(function (el) {
            el.addEventListener('change', function () { if (this.value !== '' || this.tagName === 'SELECT') go.submit(); });
        });
    }

    const scroller = document.querySelector('.tl-scroll');
    if (!scroller) return;

    // Scroll the timeline so "now" (or the searched slot) is in view.
    const track = scroller.querySelector('.tl-body .tl-track');
    const label = scroller.querySelector('.tl-label');
    const target = scroller.dataset.band !== '' ? parseFloat(scroller.dataset.band) : (scroller.dataset.now !== '' ? parseFloat(scroller.dataset.now) : null);
    if (track && target !== null) {
        const x = track.offsetWidth * target / 100;
        const visible = scroller.clientWidth - label.offsetWidth;
        scroller.scrollLeft = Math.max(0, x - visible * 0.2);
    }

    // Tapping a free gap books from the tapped hour (never before the gap's first free hour).
    scroller.addEventListener('click', function (ev) {
        const gap = ev.target.closest('.tl-gap');
        if (!gap) return;
        const min = parseInt(gap.dataset.min, 10), max = parseInt(gap.dataset.max, 10);
        // Time under the finger, rounded down to the hour.
        const trackEl = gap.parentElement;
        const startTs = <?= $rangeFrom ?>, len = <?= $rangeLen ?>, tzOffset = <?= (int) date('Z') ?>;
        const pos = (ev.clientX - trackEl.getBoundingClientRect().left) / trackEl.offsetWidth;
        let ts = Math.floor((startTs + tzOffset + pos * len) / 3600) * 3600 - tzOffset;
        ts = Math.max(ts, min);
        if (ts >= max) ts = min;
        const pad = (n) => String(n).padStart(2, '0');
        // Format in the app's time zone (Malaysia time), whatever the phone's own setting is.
        const my = new Date((ts + tzOffset) * 1000);
        const value = my.getUTCFullYear() + '-' + pad(my.getUTCMonth() + 1) + '-' + pad(my.getUTCDate()) + 'T' + pad(my.getUTCHours()) + ':' + pad(my.getUTCMinutes());
        const url = new URL(gap.href, location.href);
        url.searchParams.set('pickup', value);
        ev.preventDefault();
        location.href = url.toString();
    });
})();
</script>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
