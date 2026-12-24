<?php

namespace App\Controllers;

use App\Repositories\BookingRepository;
use App\Repositories\CarRepository;

/**
 * Availability: what every car is doing right now, a timeline of bookings,
 * and a check for a specific pickup time + duration.
 */
final class AvailabilityController
{
    public function __invoke(): void
    {
        require_login();

        /* ---------- Small formatting helpers for this page ---------- */





        /* ---------- Check a specific time (same rules as before) ---------- */

        $pickupRaw = get('pickup', av_next_hour());
        $hoursRaw  = get('hours');
        $pickup    = parse_dt_local($pickupRaw);
        $hours     = to_uint($hoursRaw);
        $checked   = isset($_GET['hours']);

        $errors   = [];
        $results  = [];
        $returnAt = null;
        $price    = null;

        $cars = CarRepository::allNotRetired();

        if ($checked) {
            if (!$pickup) {
                $errors[] = 'Enter a valid pickup date and time.';
            }
            if (!$hours || $hours > 720) {
                $errors[] = 'Duration must be a whole number of hours between 1 and 720.';
            } elseif ($hours < min_rental_hours()) {
                $errors[] = 'The shortest rental is ' . format_hours(min_rental_hours()) . '.';
            }
            if (!$errors) {
                $returnAt = add_hours($pickup, $hours);
                foreach ($cars as $car) {
                    $conflicts = $car['status'] === 'active' ? car_conflicts((int) $car['id'], $pickup, $returnAt) : [];
                    $results[] = [
                        'car'       => $car,
                        'price'     => $hours >= min_rental_hours(price_tiers((int) $car['price_group_id'])) ? calculate_price($hours, price_tiers((int) $car['price_group_id'])) : null,
                        'place'     => locations_on() && $car['status'] === 'active' ? car_place_at((int) $car['id'], $pickup) : '',
                        'free'      => $car['status'] === 'active' && !$conflicts,
                        'conflicts' => $conflicts,
                        'close'     => $car['status'] === 'active' && !$conflicts ? gap_warnings((int) $car['id'], $pickup, $returnAt) : [],
                        'overdue'   => $car['status'] === 'active' ? car_overdue_booking((int) $car['id']) : null,
                    ];
                }
                $price = prices_differ() ? null : calculate_price($hours, price_tiers(price_groups_in_use()[0]));
            }
        }
        $searchOk  = $checked && !$errors;
        $freeCount = count(array_filter($results, fn($r) => $r['free'] && !$r['close']));

        /* ---------- Timeline range ---------- */
        // Track width in px per view; must match .tl-v-* in app.css (used to hide labels that can't fit).
        $trackPxByView = ['day' => 960, '3d' => 1008, 'week' => 1008];

        $views = ['day' => [1, 'Day'], '3d' => [3, '3 days'], 'week' => [7, 'Week']];
        $view  = get('view');
        if (!isset($views[$view])) {
            $view = 'day';
            if ($searchOk) { // pick a view that fits the searched rental
                $span = (strtotime($returnAt) - strtotime(date('Y-m-d', strtotime($pickup)))) / 3600;
                $view = $span <= 24 ? 'day' : ($span <= 72 ? '3d' : 'week');
            }
        }
        $days      = $views[$view][0];
        $trackPx   = $trackPxByView[$view];
        $startDay  = parse_date(get('day')) ?? ($searchOk ? date('Y-m-d', strtotime($pickup)) : today());
        $rangeFrom = strtotime($startDay . ' 00:00:00');
        $rangeTo   = strtotime($startDay . ' 00:00:00 +' . $days . ' days');
        $rangeLen  = $rangeTo - $rangeFrom;
        $nowTs     = time();
        $pct       = fn(int $ts) => round(max(0, min(1, ($ts - $rangeFrom) / $rangeLen)) * 100, 4);

        /* ---------- Bookings: everything still open, plus completed ones inside the range ---------- */

        $byCar = [];
        if ($cars) {
            $ids  = array_map(fn($c) => (int) $c['id'], $cars);
            $in   = implode(',', array_fill(0, count($ids), '?'));
            $rows = BookingRepository::timelineForCars($in, array_merge($ids, [date('Y-m-d H:i:s', min($nowTs, $rangeFrom)), date('Y-m-d H:i:s', $rangeTo), date('Y-m-d H:i:s', $rangeFrom)]));
            foreach ($rows as $r) {
                $byCar[(int) $r['car_id']][] = $r;
            }
        }
        $maint = maintenance_status($cars);

        /* ---------- Per car: "right now" status, timeline blocks and free gaps ---------- */

        $now   = now();
        $gapSec = rental_gap_minutes() * 60; // kept free between two rentals
        $cards = [];
        foreach ($cars as $car) {
            $id      = (int) $car['id'];
            $list    = $byCar[$id] ?? [];
            $open    = array_values(array_filter($list, fn($b) => $b['status'] !== 'completed'));
            $ongoing = null;
            $waiting = null; // confirmed, pickup time passed, car not handed over yet
            $next    = null; // next confirmed booking that hasn't started
            foreach ($open as $b) {
                if ($b['status'] === 'ongoing') {
                    $ongoing ??= $b;
                } elseif ($b['pickup_at'] <= $now && $b['return_at'] > $now) {
                    $waiting ??= $b;
                } elseif ($b['pickup_at'] > $now) {
                    $next ??= $b;
                }
            }
            $late       = $ongoing && $ongoing['return_at'] < $now;
            $inMaint    = $car['status'] === 'maintenance';
            $alerts     = maintenance_alerts($maint[$id] ?? []);
            $atRiskId   = ($late || $inMaint) && $next ? (int) $next['id'] : 0;

            // Right-now line
            if ($inMaint) {
                $state = ['maint', 'In maintenance', $next ? 'Next booking #' . $next['id'] . ' ' . av_when($next['pickup_at']) . ' needs this car' : 'Not available for booking'];
            } elseif ($late) {
                $state = ['late', 'Overdue by ' . av_duration($nowTs - strtotime($ongoing['return_at'])),
                    '#' . $ongoing['id'] . ' was due back ' . av_when($ongoing['return_at'])
                    . ($next ? '. Next booking #' . $next['id'] . ' ' . av_when($next['pickup_at']) . ' is at risk' : '')];
            } elseif ($ongoing) {
                $state = ['out', 'Out, back ' . av_when($ongoing['return_at']),
                    '#' . $ongoing['id'] . ($next ? '. Next booking #' . $next['id'] . ' ' . av_when($next['pickup_at']) : '. Free after return')];
            } elseif ($waiting) {
                $state = ['wait', 'Waiting for pickup',
                    '#' . $waiting['id'] . ' was due ' . av_when($waiting['pickup_at']) . ', reserved until ' . av_when($waiting['return_at'])];
            } elseif ($next) {
                // Offer "Book" only when at least 1 hour is free from the next full hour.
                $canBook = strtotime($next['pickup_at']) >= strtotime(av_next_hour()) + 3600 + $gapSec;
                $state = [$canBook ? 'free' : 'short', 'Free now for ' . av_duration(strtotime($next['pickup_at']) - $nowTs),
                    'Until ' . av_when($next['pickup_at']) . ' (#' . $next['id'] . ')'];
            } else {
                $state = ['free', 'Free now', 'No bookings ahead'];
            }

            // Timeline blocks: the car is busy for [pickup, return), or until now while it's overdue.
            $blocks = [];
            $busy   = [];
            foreach ($list as $b) {
                $s = strtotime($b['pickup_at']);
                $e = strtotime($b['return_at']);
                $overdue = $b['status'] === 'ongoing' && $e < $nowTs;
                if ($overdue) {
                    $e = $nowTs;
                }
                if ($b['status'] !== 'completed') {
                    $busy[] = [$s - $gapSec, $e + $gapSec];
                }
                if ($e <= $rangeFrom || $s >= $rangeTo) {
                    continue;
                }
                if ($gapSec && $b['status'] !== 'completed' && $e < $rangeTo) {
                    $blocks[] = ['gap' => true, 'left' => $pct($e), 'width' => $pct($e + $gapSec) - $pct($e)];
                }
                $class = $overdue ? 'late' : ($b['status'] === 'ongoing' ? 'out' : ($b['status'] === 'completed' ? 'done' : 'booked'));
                if ($b['status'] === 'confirmed' && $b['pickup_at'] <= $now) {
                    $class .= ' waiting';
                }
                if ((int) $b['id'] === $atRiskId) {
                    $class .= ' at-risk';
                }
                $rs = strtotime($b['pickup_at']);
                $re = strtotime($b['return_at']);
                $span = date('Y-m-d', $rs) === date('Y-m-d', $re)
                    ? av_time($rs) . '–' . av_time($re)
                    : date('D', $rs) . ' ' . av_time($rs) . ' → ' . date('D', $re) . ' ' . av_time($re);
                $label = $overdue ? '#' . $b['id'] . ' overdue' : '#' . $b['id'] . ' ' . $span;
                $title = '#' . $b['id'] . ', ' . ['late' => 'overdue', 'out' => 'car out', 'done' => 'completed', 'booked' => 'confirmed'][strtok($class, ' ')]
                    . ': ' . format_range($b['pickup_at'], $b['return_at']);
                $blocks[] = ['id' => (int) $b['id'], 'class' => $class, 'left' => $pct($s), 'width' => max(0.4, $pct($e) - $pct($s)), 'label' => $label, 'title' => $title];
            }

            // Free gaps (active cars only), from now onwards, inside the range.
            $gaps = [];
            if (!$inMaint) {
                usort($busy, fn($a, $b) => $a[0] <=> $b[0]);
                $cursor = max($rangeFrom, $nowTs);
                $merged = [];
                foreach ($busy as $iv) { // merge overlaps (shouldn't exist, but be safe)
                    if ($merged && $iv[0] <= $merged[count($merged) - 1][1]) {
                        $merged[count($merged) - 1][1] = max($merged[count($merged) - 1][1], $iv[1]);
                    } else {
                        $merged[] = $iv;
                    }
                }
                $addGap = function (int $from, int $to, ?int $trueEnd) use (&$gaps, $rangeFrom, $rangeTo, $nowTs, $pct, $car, $trackPx) {
                    $from = max($from, $rangeFrom, $nowTs);
                    $to   = min($to, $rangeTo);
                    if ($to - $from < 30 * 60) { // ignore gaps under 30 minutes
                        return;
                    }
                    // Earliest pickup offered: the gap start, rounded up to the next full hour when that's "now".
                    $min = $from === $nowTs ? (int) (ceil($nowTs / 3600) * 3600) : $from;
                    if ($min >= $to) {
                        return;
                    }
                    $gaps[] = [
                        'left'  => $pct($from), 'width' => $pct($to) - $pct($from),
                        'min'   => $min, 'max' => $to,
                        'label' => $trueEnd ? 'Free ' . av_duration($trueEnd - $from) : 'Free',
                        'px'    => ($pct($to) - $pct($from)) / 100 * $trackPx,
                        'href'  => url('bookings/form.php?' . http_build_query(['car_id' => $car['id'], 'pickup' => date('Y-m-d\TH:i', $min)])),
                        'title' => 'Free from ' . av_when(date('Y-m-d H:i:s', $from)) . ($trueEnd ? ' to ' . av_when(date('Y-m-d H:i:s', $trueEnd)) : '') . '. Tap to book.',
                    ];
                };
                foreach ($merged as [$s, $e]) {
                    if ($s > $cursor) {
                        $addGap($cursor, $s, $s);
                    }
                    $cursor = max($cursor, $e);
                }
                $addGap($cursor, $rangeTo, null);
            }

            $cards[] = compact('car', 'state', 'alerts', 'blocks', 'gaps', 'inMaint');
        }

        /* ---------- Timeline header: day labels, ticks and grid lines ---------- */

        $tickEvery = ['day' => 3, '3d' => 6, 'week' => 12][$view];
        $ticks = [];
        for ($t = $rangeFrom; $t < $rangeTo; $t += $tickEvery * 3600) {
            $isMidnight = date('H', $t) === '00';
            $ticks[] = [
                'left'  => $pct($t),
                'major' => $isMidnight,
                'label' => $view === 'week' ? ($isMidnight ? '' : av_time($t)) : av_time($t),
            ];
        }
        $dayLabels = [];
        for ($d = 0; $d < $days; $d++) {
            $t = strtotime($startDay . ' +' . $d . ' days');
            $isToday = date('Y-m-d', $t) === today();
            $dayLabels[] = ['left' => $pct($t), 'width' => 100 / $days, 'today' => $isToday,
                'label' => $view === 'week' ? date('D j', $t) : ($isToday ? 'Today, ' : '') . date('D j M', $t)];
        }
        $nowPct  = $nowTs > $rangeFrom && $nowTs < $rangeTo ? $pct($nowTs) : null;
        $pastPct = $nowTs <= $rangeFrom ? 0 : $pct($nowTs);
        $band    = null;
        if ($searchOk && strtotime($pickup) < $rangeTo && strtotime($returnAt) > $rangeFrom) {
            $band = ['left' => $pct(strtotime($pickup)), 'width' => $pct(strtotime($returnAt)) - $pct(strtotime($pickup))];
        }

        $rangeTitle = $days === 1
            ? ($startDay === today() ? 'Today, ' : '') . date('D j M Y', $rangeFrom)
            : date('D j M', $rangeFrom) . ' – ' . date('D j M Y', $rangeTo - 1);

        // Which cars the timeline shows: one chosen car, or the first $show cars (5 at a time).
        $carFilter = (int) get('car');
        if ($carFilter && !in_array($carFilter, array_map(fn($c) => (int) $c['car']['id'], $cards), true)) {
            $carFilter = 0;
        }
        $show = max(AV_STEP, (int) (ceil((int) get('show') / AV_STEP) * AV_STEP));
        $tlCards = $carFilter
            ? array_values(array_filter($cards, fn($c) => (int) $c['car']['id'] === $carFilter))
            : array_slice($cards, 0, $show);
        $tlHidden = $carFilter ? 0 : max(0, count($cards) - $show);

        // Links keep the search (so the highlight stays), the car choice and the view.
        $keep = $searchOk ? ['pickup' => $pickupRaw, 'hours' => $hoursRaw] : [];
        if ($carFilter) {
            $keep['car'] = $carFilter;
        } elseif ($show > AV_STEP) {
            $keep['show'] = $show;
        }
        $link = fn(array $over) => '?' . http_build_query(array_merge($keep, ['view' => $view, 'day' => $startDay], $over)) . '#timeline';

        $title = 'Availability';
        $wide = true;
        view('availability', get_defined_vars());
    }
}
