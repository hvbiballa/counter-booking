<?php
require APP_ROOT . '/views/layout/header.php';
?>
<style>
    .rep-kpi { padding: .9rem 1rem; height: 100%; }
    .rep-kpi .v { font-family: var(--display); letter-spacing: -.02em; white-space: nowrap; font-size: clamp(1.15rem, 4.6vw, 1.5rem); font-weight: 700; line-height: 1.05; }
    .rep-kpi .l { color: var(--muted); font-size: .9rem; }
    .rep-kpi .s { color: var(--muted); font-size: .8rem; margin-top: .2rem; }
    .rep-chart { position: relative; height: 180px; display: flex; align-items: flex-end; gap: 2px; padding-top: 8px;
                 border-bottom: 1px solid #b9c0c6; }
    .rep-chart .grid { position: absolute; left: 0; right: 0; border-top: 1px dashed #dfe3e6; pointer-events: none; }
    .rep-chart .grid span { position: absolute; right: 0; top: -1.1rem; font-size: .72rem; color: var(--muted); background: var(--surface); padding-left: 4px; }
    .rep-col { position: relative; z-index: 1; flex: 1; height: 100%; display: flex; align-items: flex-end; cursor: default; outline: none; }
    .rep-col .bar { width: 100%; max-width: 28px; margin: 0 auto; background: var(--brand-text); border-radius: 4px 4px 0 0; min-height: 0; }
    .rep-col:hover .bar, .rep-col:focus .bar { background: var(--brand-text); }
    .rep-col.zero .bar { height: 0 !important; }
    .rep-axis { display: flex; justify-content: space-between; font-size: .75rem; color: var(--muted); margin-top: .3rem; }
    .rep-tip { position: absolute; z-index: 5; pointer-events: none; background: var(--ink); color: #fff; font-size: .8rem;
               padding: .3rem .55rem; border-radius: 6px; white-space: nowrap; transform: translate(-50%, -110%); display: none; }
    .rep-meter { height: 8px; background: #e6eaec; border-radius: 4px; overflow: hidden; min-width: 60px; }
    .rep-meter > div { height: 100%; background: var(--brand-text); border-radius: 4px; }
    .rep-table th { font-weight: 500; color: var(--muted); font-size: .85rem; white-space: nowrap; }
    .rep-table td, .rep-table th { padding: .55rem .5rem; vertical-align: middle; }
    .rep-table .num { text-align: right; white-space: nowrap; }
    .heat-scale { display: flex; align-items: center; gap: .4rem; font-size: .75rem; color: var(--muted); }
    .heat-scale i { display: inline-block; width: 70px; height: 8px; border-radius: 4px; background: linear-gradient(90deg, #eef1f3, rgba(var(--brand-text-rgb), 1)); }
    .peaks { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: .5rem 1rem; }
    .peaks .v { font-weight: 600; }
    .peaks .l { font-size: .8rem; color: var(--muted); }
    .cal-wrap { position: relative; overflow-x: auto; padding-bottom: 4px; }
    .cal { --cell: 18px; display: grid; grid-auto-flow: column; grid-template-rows: 16px repeat(7, var(--cell)); grid-template-columns: 34px; grid-auto-columns: var(--cell); gap: 3px; width: max-content; font-size: .7rem; }
    @media (min-width: 768px) { .cal { --cell: 24px; } }
    .cal .lbl { position: sticky; left: 0; z-index: 2; background: var(--surface); color: var(--muted); line-height: var(--cell); }
    .cal .mon { color: var(--muted); white-space: nowrap; line-height: 16px; overflow: visible; }
    .cal .c { border-radius: 3px; background: #eef1f3; outline: none; }
    .cal .c.na { background: transparent; }
    .cal .c:hover, .cal .c:focus { box-shadow: inset 0 0 0 2px var(--ink); }
    .wd { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 6px; }
    .wd .sq { aspect-ratio: 1 / 1; max-height: 92px; border-radius: 8px; background: #eef1f3; display: flex; flex-direction: column; align-items: center; justify-content: center; outline: none; }
    .wd .sq b { font-family: inherit; font-size: 1.15rem; line-height: 1; }
    .wd .sq small { font-size: .72rem; }
    .wd .sq.dark { color: #fff; }
    .wd .sq:focus, .wd .sq:hover { box-shadow: inset 0 0 0 2px var(--ink); }
    .wd .n { text-align: center; font-size: .75rem; color: var(--muted); }
    .kpi-change { font-size: .78rem; font-weight: 600; }
    @media print {
        .sidebar, .topbar, .tabbar, .no-print { display: none !important; }
        body.has-sidebar .page-wrap { margin-left: 0 !important; }
        .card { break-inside: avoid; }
    }
</style>

<div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="page-title">Reports</h1>
        <div class="text-body-secondary"><?= e($rangeLabel) ?></div>
    </div>
    <div class="d-flex gap-2 no-print">
        <a class="btn btn-outline-secondary btn-sm" href="?<?= e(http_build_query(['range' => 'custom', 'from' => $from, 'to' => $to, 'export' => 'csv'])) ?>">
            <i class="bi bi-download" aria-hidden="true"></i>Bookings CSV
        </a>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer" aria-hidden="true"></i>Print</button>
    </div>
</div>

<div class="no-print mb-3">
    <div class="chips mb-2">
        <?php foreach ($presets as $key => $label): ?>
            <a href="?<?= e(http_build_query(['range' => $key] + ($busy !== 'all' ? ['busy' => $busy] : []))) ?>" class="chip <?= $preset === $key ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <form class="row g-2 align-items-end">
        <input type="hidden" name="range" value="custom">
        <?php if ($busy !== 'all'): ?><input type="hidden" name="busy" value="<?= e($busy) ?>"><?php endif; ?>
        <div class="col-5 col-sm-4">
            <label class="form-label small mb-1" for="from">From</label>
            <input class="form-control" type="date" id="from" name="from" value="<?= e($from) ?>">
        </div>
        <div class="col-5 col-sm-4">
            <label class="form-label small mb-1" for="to">To</label>
            <input class="form-control" type="date" id="to" name="to" value="<?= e($to) ?>">
        </div>
        <div class="col-2 col-sm-4">
            <button class="btn btn-outline-primary w-100" aria-label="Show report"><i class="bi bi-arrow-right" aria-hidden="true"></i><span class="d-none d-sm-inline">Show</span></button>
        </div>
    </form>
</div>

<!-- Headline numbers -->
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><div class="card rep-kpi">
        <div class="v"><?= money($collected['total']) ?></div>
        <div class="l">Money collected</div>
        <div class="s"><?= (int) $collected['n'] ?> payment<?= (int) $collected['n'] === 1 ? '' : 's' ?><?= $chargesCollected > 0 ? ', incl. ' . money($chargesCollected) . ' extra charges' : '' ?><?= (float) $collected['refunds'] > 0 ? ', after ' . money($collected['refunds']) . ' refunds' : '' ?><?= $depositsHeld > 0 ? '. Deposits held now: ' . money($depositsHeld) . ' (not counted)' : '' ?></div>
        <?php if ($compare && ($c = $change($compare['money']))): ?>
            <div class="kpi-change <?= $c[1] ?>"><?= e($c[0]) ?> <span class="fw-normal text-body-secondary">vs previous <?= $compare['days'] ?> day<?= $compare['days'] === 1 ? '' : 's' ?></span></div>
        <?php endif; ?>
    </div></div>
    <div class="col-6 col-lg-3"><div class="card rep-kpi">
        <div class="v"><?= $bookedCount ?></div>
        <div class="l">Bookings</div>
        <div class="s"><?= money($booked['value']) ?> total value</div>
        <?php if ($compare && ($c = $change($compare['count']))): ?>
            <div class="kpi-change <?= $c[1] ?>"><?= e($c[0]) ?> <span class="fw-normal text-body-secondary">vs previous <?= $compare['days'] ?> day<?= $compare['days'] === 1 ? '' : 's' ?></span></div>
        <?php endif; ?>
    </div></div>
    <div class="col-6 col-lg-3"><div class="card rep-kpi">
        <div class="v"><?= $fleetUse ?>%</div>
        <div class="l">Fleet use</div>
        <div class="s"><?= number_format((float) $booked['hours']) ?> hours booked</div>
    </div></div>
    <div class="col-6 col-lg-3"><a class="card rep-kpi text-decoration-none text-body" href="<?= e(url('bookings/index.php?tab=unpaid')) ?>">
        <div class="v <?= (float) $owedNow['total'] > 0 ? 'text-danger' : '' ?>"><?= money($owedNow['total']) ?></div>
        <div class="l">Owed right now</div>
        <div class="s"><?= (int) $owedNow['n'] ?> picked up but unpaid</div>
    </a></div>
</div>

<!-- Averages -->
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><div class="card rep-kpi">
        <div class="v"><?= money($avgValue) ?></div>
        <div class="l">Average booking</div>
        <div class="s">after discounts</div>
    </div></div>
    <div class="col-6 col-lg-3"><div class="card rep-kpi">
        <div class="v"><?= rtrim(rtrim(number_format($avgHours, 1), '0'), '.') ?>h</div>
        <div class="l">Average rental</div>
        <div class="s"><?= $bookedCount ?> booking<?= $bookedCount === 1 ? '' : 's' ?></div>
    </div></div>
    <div class="col-6 col-lg-3"><div class="card rep-kpi">
        <div class="v"><?= $returningPct ?>%</div>
        <div class="l">Returning customers</div>
        <div class="s"><?= (int) $cust['repeat_n'] ?> of <?= (int) $cust['total'] ?> had rented before</div>
    </div></div>
    <div class="col-6 col-lg-3"><a class="card rep-kpi text-decoration-none text-body" href="<?= e(url('bookings/index.php?tab=cancelled')) ?>">
        <div class="v <?= (float) $lost['value'] > 0 ? 'text-danger' : '' ?>"><?= money($lost['value']) ?></div>
        <div class="l">Lost to cancellations</div>
        <div class="s"><?= (int) $lost['n'] ?> cancelled or no-show</div>
    </a></div>
</div>

<!-- Collected over time -->
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-baseline mb-2">
            <h2 class="section-title mb-0">Money collected <?= $monthly ? 'per month' : 'per day' ?></h2>
            <small class="text-body-secondary">by payment date</small>
        </div>
        <?php if ($seriesMax <= 0): ?>
            <p class="text-body-secondary small mb-0">No payments recorded in this period.</p>
        <?php else: ?>
            <div class="rep-chart" id="repChart" role="img" aria-label="Bar chart of money collected <?= $monthly ? 'per month' : 'per day' ?>, highest <?= e(money($seriesMax)) ?>">
                <div class="grid" style="top:8px"><span><?= money($seriesMax) ?></span></div>
                <div class="grid" style="top:calc(8px + (100% - 8px) / 2)"><span><?= money($seriesMax / 2) ?></span></div>
                <?php foreach ($series as $k => $v): ?>
                    <div class="rep-col <?= $v <= 0 ? 'zero' : '' ?>" tabindex="0" data-tip="<?= e($bucketLabel($k) . ': ' . money($v)) ?>">
                        <div class="bar" style="height:<?= round($v / $seriesMax * 100, 2) ?>%"></div>
                    </div>
                <?php endforeach; ?>
                <div class="rep-tip"></div>
            </div>
            <div class="rep-axis">
                <span><?= e($bucketLabel(array_key_first($series))) ?></span>
                <span><?= e($bucketLabel(array_key_last($series))) ?></span>
            </div>
            <details class="mt-2 small">
                <summary class="text-body-secondary">Show as table</summary>
                <table class="table table-sm rep-table mt-2 mb-0">
                    <thead><tr><th><?= $monthly ? 'Month' : 'Day' ?></th><th class="num">Collected</th></tr></thead>
                    <tbody>
                    <?php foreach ($series as $k => $v): if ($v <= 0) continue; ?>
                        <tr><td><?= e($bucketLabel($k)) ?></td><td class="num"><?= money($v) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </details>
        <?php endif; ?>
    </div>
</div>

<!-- Busy weekdays (own period) -->
<div class="card mb-3" id="busy">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2 flex-wrap">
            <div>
                <h2 class="section-title mb-0">Busy weekdays</h2>
                <small class="text-body-secondary">average cars out per day<?= $busyDays ? ', ' . e(format_date(array_key_first($busyDays))) . ' – ' . e(format_date(array_key_last($busyDays))) : '' ?></small>
            </div>
            <div class="chips no-print" role="group" aria-label="View">
                <button type="button" class="chip active" data-busy-view="cal">Calendar</button>
                <button type="button" class="chip" data-busy-view="wd">By weekday</button>
            </div>
        </div>
        <div class="chips chips-wrap mb-3 no-print" role="group" aria-label="Period">
            <?php foreach ($busyPeriods as $k => $label): ?>
                <a href="<?= e($busyQuery($k)) ?>" class="chip <?= $busy === $k ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <?php if (!$busyDays || $wdMax <= 0): ?>
            <p class="text-body-secondary small mb-0"><?= !$busyDays ? 'No full days in this period yet.' : 'No cars were out in this period.' ?></p>
        <?php else: ?>
            <div class="peaks mb-3">
                <div><div class="v"><?= e($wdNames[$busiestWd]) ?></div><div class="l">Busiest, <?= e($carsText($wdAvg[$busiestWd])) ?> on average</div></div>
                <div><div class="v"><?= e($wdNames[$quietestWd]) ?></div><div class="l">Quietest, <?= e($carsText($wdAvg[$quietestWd])) ?> on average</div></div>
                <?php if ($weekendAvg !== null && $weekdayAvg !== null): ?>
                    <div><div class="v"><?= number_format($weekendAvg, 1) ?> vs <?= number_format($weekdayAvg, 1) ?></div><div class="l">Fri–Sun vs Mon–Thu, cars out on average</div></div>
                <?php endif; ?>
            </div>

            <div data-busy-panel="cal">
                <div class="cal-wrap" id="calWrap">
                    <div class="cal heat-tips" role="img" aria-label="Calendar of average cars out per day. Busiest weekday: <?= e($wdNames[$busiestWd]) ?>">
                        <span class="lbl"></span>
                        <?php foreach ($weekdays as $n => $dn): ?><span class="lbl"><?= e($dn) ?></span><?php endforeach; ?>
                        <?php foreach ($calWeeks as $w): ?>
                            <span class="mon"><?= e($w['month']) ?></span>
                            <?php foreach ($w['days'] as $n => $d):
                                if ($d === null): ?><span class="c na"></span><?php continue; endif;
                                $v = $busyDays[$d]; ?>
                                <span class="c" tabindex="0" style="<?= $heatColor($v['out'], $dayMax) ?>"
                                      data-tip="<?= e(date('D j M Y', strtotime($d)) . ': ' . $carsText($v['out']) . ($fleetSize ? ' (' . round($v['out'] / $fleetSize * 100) . '%)' : '') . ', ' . $v['pickups'] . ' pickup' . ($v['pickups'] === 1 ? '' : 's')) ?>"></span>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
                    <span class="heat-scale">0 <i></i> <?= number_format($dayMax, 1) ?> cars</span>
                    <small class="text-body-secondary">Tap a square for the day's details.</small>
                </div>
            </div>

            <div data-busy-panel="wd" hidden>
                <div class="wd heat-tips">
                    <?php foreach ($weekdays as $n => $dn): $v = $wdAvg[$n]; $dark = $v !== null && $wdMax > 0 && $v / $wdMax > 0.55; ?>
                        <div>
                            <div class="sq <?= $dark ? 'dark' : '' ?>" tabindex="0" style="<?= $v !== null ? $heatColor($v, $wdMax) : '' ?>"
                                 data-tip="<?= e($wdNames[$n] . ': ' . ($v !== null ? $carsText($v) . ' on average' . ($fleetSize ? ' (' . round($v / $fleetSize * 100) . '% of fleet)' : '') . ', ' . $wdPick[$n] . ' pickups over ' . $wdCnt[$n] . ' days' : 'no data')) ?>">
                                <small><?= e($dn) ?></small>
                                <b><?= $v !== null ? number_format($v, 1) : '—' ?></b>
                            </div>
                            <div class="n"><?= $wdCnt[$n] ?> day<?= $wdCnt[$n] === 1 ? '' : 's' ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <small class="text-body-secondary d-block mt-2">Number = average cars out on that weekday. Below: how many of those days are counted.</small>
            </div>
        <?php endif; ?>
        <p class="small text-body-secondary mt-2 mb-0">Counts full days up to yesterday. "3 months" is the last 3 months up to yesterday. Uses completed and ongoing bookings.</p>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-baseline mb-2">
            <h2 class="section-title mb-0">Bookings <?= $monthly ? 'per month' : 'per day' ?></h2>
            <small class="text-body-secondary">by pickup date<?= $trendPeak ? ', busiest ' . e($bucketLabel($trendPeak)) . ' (' . $trendMax . ')' : '' ?></small>
        </div>
        <?php if ($trendMax <= 0): ?>
            <p class="text-body-secondary small mb-0">No bookings in this period.</p>
        <?php else: ?>
            <div class="rep-chart" role="img" aria-label="Bar chart of bookings <?= $monthly ? 'per month' : 'per day' ?>, highest <?= $trendMax ?>">
                <div class="grid" style="top:8px"><span><?= $trendMax ?></span></div>
                <div class="grid" style="top:calc(8px + (100% - 8px) / 2)"><span><?= rtrim(rtrim(number_format($trendMax / 2, 1), '0'), '.') ?></span></div>
                <?php foreach ($trend as $k => $v): ?>
                    <div class="rep-col <?= $v['n'] <= 0 ? 'zero' : '' ?>" tabindex="0"
                         data-tip="<?= e($bucketLabel($k) . ': ' . $v['n'] . ' booking' . ($v['n'] === 1 ? '' : 's') . ', ' . number_format($v['hours']) . 'h') ?>">
                        <div class="bar" style="height:<?= round($v['n'] / $trendMax * 100, 2) ?>%"></div>
                    </div>
                <?php endforeach; ?>
                <div class="rep-tip"></div>
            </div>
            <div class="rep-axis">
                <span><?= e($bucketLabel(array_key_first($trend))) ?></span>
                <span><?= e($bucketLabel(array_key_last($trend))) ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <!-- Rental lengths -->
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="section-title">Rental lengths</h2>
            <?php if ($lengthMax <= 0): ?>
                <p class="text-body-secondary small mb-0">No bookings in this period.</p>
            <?php else: ?>
                <table class="table table-sm rep-table mb-0">
                    <thead><tr><th>Length</th><th class="num">Bookings</th><th class="w-25"><span class="visually-hidden">Share</span></th><th class="num">Value</th></tr></thead>
                    <tbody>
                    <?php foreach ($lengths as $label => $v): ?>
                        <tr>
                            <td><?= e($label) ?></td>
                            <td class="num"><?= $v['n'] ?> <small class="text-body-secondary"><?= $bookedCount ? round($v['n'] / $bookedCount * 100) : 0 ?>%</small></td>
                            <td><div class="rep-meter"><div style="width: <?= round($v['n'] / $lengthMax * 100) ?>%"></div></div></td>
                            <td class="num"><?= money($v['value']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div></div>
    </div>
    <!-- Lead time -->
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="section-title">How far ahead customers book</h2>
            <?php if ($leadMax <= 0): ?>
                <p class="text-body-secondary small mb-0">No bookings in this period.</p>
            <?php else: ?>
                <table class="table table-sm rep-table mb-0">
                    <tbody>
                    <?php foreach ($leads as $label => $n): ?>
                        <tr>
                            <td><?= e($label) ?></td>
                            <td class="num"><?= $n ?> <small class="text-body-secondary"><?= $bookedCount ? round($n / $bookedCount * 100) : 0 ?>%</small></td>
                            <td class="w-25"><div class="rep-meter"><div style="width: <?= round($n / $leadMax * 100) ?>%"></div></div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="small text-body-secondary mt-2 mb-0">Time between the booking being made and the pickup.</p>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<!-- Issues marked by staff -->
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-baseline mb-2">
            <h2 class="section-title mb-0">Marked by staff</h2>
            <small class="text-body-secondary"><?= $rentals ?> rental<?= $rentals === 1 ? '' : 's' ?> in this period</small>
        </div>
        <?php if (!$issueCounts): ?>
            <p class="text-body-secondary small mb-0">Nothing marked in this period.</p>
        <?php else: ?>
            <table class="table table-sm rep-table mb-0">
                <tbody>
                <?php foreach (booking_tag_defs() as $k => [$label, $icon, , $tone]): if (empty($issueCounts[$k])) continue; ?>
                    <tr>
                        <td><?= tag_badges([$k]) ?></td>
                        <td class="num"><?= $issueCounts[$k] ?></td>
                        <td class="num text-body-secondary"><?= $rentals ? round($issueCounts[$k] / $rentals * 100) . '% of rentals' : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <!-- By payment method -->
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="section-title">By payment method</h2>
            <?php $methodMax = max(array_map(fn($m) => (float) $m['total'], $byMethod) ?: [0]); ?>
            <?php foreach (payment_methods() as $key => $label):
                $m = $byMethod[$key] ?? ['n' => 0, 'total' => 0]; ?>
                <div class="mb-2">
                    <div class="d-flex justify-content-between small">
                        <span><?= e($label) ?> <span class="text-body-secondary">(<?= (int) $m['n'] ?>)</span></span>
                        <span class="fw-semibold"><?= money($m['total']) ?></span>
                    </div>
                    <div class="rep-meter"><div style="width:<?= $methodMax > 0 ? round((float) $m['total'] / $methodMax * 100) : 0 ?>%"></div></div>
                </div>
            <?php endforeach; ?>
        </div></div>
    </div>

    <!-- Booking outcomes -->
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="section-title">Booking outcomes</h2>
            <table class="table table-sm rep-table mb-2">
                <tbody>
                <?php foreach (booking_statuses() as $key => [$label]): ?>
                    <tr>
                        <td><span class="status st-<?= e($key) ?>"><?= e($label) ?></span></td>
                        <td class="num fw-semibold"><?= $statusCounts[$key] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="small text-body-secondary">
                <?= $cancelRate ?>% cancelled or no-show.
                Discounts given: <?= money($booked['discount']) ?>.
                Not yet paid from this period: <?= money($booked['owed']) ?>.
                <?= $overAllowance ?> returned over the distance allowance.
            </div>
        </div></div>
    </div>
</div>

<!-- Cars -->
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-baseline">
            <h2 class="section-title">Cars</h2>
            <small class="text-body-secondary">use = booked hours ÷ hours in period; net = value − maintenance − other costs</small>
        </div>
        <?php if (!$cars): ?>
            <p class="text-body-secondary small mb-0">No cars yet.</p>
        <?php else: ?>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Table, scrolls sideways">
            <table class="table rep-table mb-0">
                <thead><tr><th>Car</th><th class="num">Bookings</th><th class="num">Hours</th><th style="min-width:110px">Use</th><th class="num">Km driven</th><th class="num">Value</th><th class="num">Maintenance</th><th class="num">Other costs</th><th class="num">Net</th></tr></thead>
                <tbody>
                <?php foreach ($cars as $c): ?>
                    <tr>
                        <td class="text-nowrap"><?= e($c['nickname']) ?> <span class="plate ms-1"><?= e($c['plate_no']) ?></span></td>
                        <td class="num"><?= (int) $c['n'] ?></td>
                        <td class="num"><?= number_format($c['hours']) ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="rep-meter flex-grow-1"><div style="width:<?= (int) $c['use'] ?>%"></div></div>
                                <small class="text-nowrap"><?= (int) $c['use'] ?>%</small>
                            </div>
                        </td>
                        <td class="num"><?= number_format((int) $c['km']) ?></td>
                        <td class="num"><?= money($c['value']) ?></td>
                        <td class="num"><?= $c['maint'] > 0 ? money($c['maint']) : '<span class="text-body-secondary">–</span>' ?></td>
                        <td class="num"><?= $c['costs'] > 0 ? money($c['costs']) : '<span class="text-body-secondary">–</span>' ?></td>
                        <?php $net = $c['value'] - $c['maint'] - $c['costs']; ?>
                        <td class="num fw-semibold <?= $net < 0 ? 'text-danger' : '' ?>"><?= money($net) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Promotions -->
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="section-title">Promo codes used</h2>
            <?php if (!$promos): ?>
                <p class="text-body-secondary small mb-0">No promo codes used in this period.</p>
            <?php else: ?>
            <table class="table table-sm rep-table mb-0">
                <thead><tr><th>Code</th><th class="num">Uses</th><th class="num">Discount</th><th class="num">Booked</th></tr></thead>
                <tbody>
                <?php foreach ($promos as $p): ?>
                    <tr>
                        <td><strong><?= e($p['code']) ?></strong> <small class="text-body-secondary"><?= e(promo_label($p)) ?></small></td>
                        <td class="num"><?= (int) $p['uses'] ?></td>
                        <td class="num"><?= money($p['discount']) ?></td>
                        <td class="num"><?= money($p['booked_value']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div></div>
    </div>

    <!-- Customers and staff -->
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="section-title">Top customers</h2>
            <?php if (!$customers): ?>
                <p class="text-body-secondary small">No bookings in this period.</p>
            <?php else: ?>
            <table class="table table-sm rep-table mb-2">
                <thead><tr><th>Customer</th><th class="num">Bookings</th><th class="num">Hours</th><th class="num">Value</th></tr></thead>
                <tbody>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><a href="<?= e(url('customers/view.php?id=' . $c['id'])) ?>"><?= e($c['full_name']) ?></a></td>
                        <td class="num"><?= (int) $c['n'] ?></td>
                        <td class="num"><?= (int) $c['hours'] ?></td>
                        <td class="num"><?= money($c['value']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
            <p class="small text-body-secondary mb-2"><?= $newCustomers ?> new customer<?= $newCustomers === 1 ? '' : 's' ?> added in this period.</p>
            <?php if ($staff): ?>
                <p class="small mb-0"><span class="text-body-secondary">Bookings created by:</span>
                    <?= implode(', ', array_map(fn($s) => e($s['name']) . ' (' . (int) $s['n'] . ')', $staff)) ?></p>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-baseline">
            <h2 class="section-title">Maintenance spending</h2>
            <span class="fw-bold"><?= money($maintTotal) ?></span>
        </div>
        <?php if (!$maintByType): ?>
            <p class="text-body-secondary small mb-0">No maintenance recorded in this period.</p>
        <?php else: ?>
            <table class="table table-sm rep-table mb-0">
                <tbody>
                <?php foreach (maintenance_types() as $key => $label): if (!isset($maintByType[$key])) continue; ?>
                    <tr>
                        <td><?= e($label) ?> <span class="text-body-secondary">(<?= (int) $maintByType[$key]['n'] ?>)</span></td>
                        <td class="num fw-semibold"><?= money($maintByType[$key]['cost']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<p class="small text-body-secondary mb-4">
    Maintenance counts records by their service date.
    Money collected counts payments (rentals and extra charges) by the date they were paid. Other car costs count by their date. Bookings, outcomes, cars, promos and customers count bookings by their pickup date.
    Cancelled bookings are left out of values and use.
</p>

<script>
(function () {
    // Tooltips for every bar chart and the heatmap: hover, focus or tap an item with data-tip.
    document.querySelectorAll('.rep-chart, .heat-tips').forEach(zone => {
        let chart = zone;
        let tip = chart.querySelector('.rep-tip');
        if (!tip) { // heatmaps: one tip per card, placed relative to the card body
            const host = chart.closest('.card-body');
            host.style.position = 'relative';
            tip = host.querySelector(':scope > .rep-tip') || host.appendChild(Object.assign(document.createElement('div'), { className: 'rep-tip' }));
            chart = host;
        }
        const show = (item) => {
            tip.textContent = item.dataset.tip;
            const c = chart.getBoundingClientRect(), r = item.getBoundingClientRect();
            const bar = item.querySelector('.bar');
            const top = bar ? bar.getBoundingClientRect().top : r.top;
            const x = Math.min(Math.max(r.left - c.left + r.width / 2, 80), c.width - 80);
            tip.style.left = x + 'px';
            tip.style.top = Math.max(16, top - c.top) + 'px';
            tip.style.display = 'block';
        };
        zone.querySelectorAll('[data-tip]').forEach(item => {
            item.addEventListener('mouseenter', () => show(item));
            item.addEventListener('focus', () => show(item));
            item.addEventListener('click', () => show(item));
            item.addEventListener('mouseleave', () => tip.style.display = 'none');
            item.addEventListener('blur', () => tip.style.display = 'none');
        });
    });

    // Busy weekdays: Calendar / By weekday switch (remembered on this device).
    const views = document.querySelectorAll('[data-busy-view]');
    const setView = (v) => {
        views.forEach(b => b.classList.toggle('active', b.dataset.busyView === v));
        document.querySelectorAll('[data-busy-panel]').forEach(p => p.hidden = p.dataset.busyPanel !== v);
        try { localStorage.setItem('busyView', v); } catch (e) {}
        const c = document.getElementById('calWrap');
        if (v === 'cal' && c) c.scrollLeft = c.scrollWidth;
    };
    views.forEach(b => b.addEventListener('click', () => setView(b.dataset.busyView)));
    try { const saved = localStorage.getItem('busyView'); if (saved === 'wd' || saved === 'cal') setView(saved); } catch (e) {}
    // Calendar: start scrolled to the latest weeks.
    const cal = document.getElementById('calWrap');
    if (cal) cal.scrollLeft = cal.scrollWidth;
})();
</script>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
