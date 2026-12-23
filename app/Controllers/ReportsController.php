<?php

namespace App\Controllers;

use App\Repositories\ReportRepository;

/**
 * Admin reports: money collected, bookings, car use, promos and customers for a date range.
 * Standalone page: upload it next to index.php. Open it at /reports.php (admin only).
 */
final class ReportsController
{
    public function __invoke(): void
    {
        require_admin();

        /* ---------------------------------------------------------------
         * Date range: presets or custom. Range is [start, end) in app time.
         * ------------------------------------------------------------- */
        $preset = get('range', 'month');
        $today  = today();
        switch ($preset) {
            case 'today':
                $from = $to = $today;
                break;
            case '7d':
                $from = date('Y-m-d', strtotime('-6 days'));
                $to   = $today;
                break;
            case 'last_month':
                $from = date('Y-m-01', strtotime('first day of last month'));
                $to   = date('Y-m-t', strtotime('first day of last month'));
                break;
            case 'year':
                $from = date('Y-01-01');
                $to   = $today;
                break;
            case 'custom':
                $from = parse_date(get('from')) ?? date('Y-m-01');
                $to   = parse_date(get('to')) ?? $today;
                if ($to < $from) {
                    [$from, $to] = [$to, $from];
                }
                if ((strtotime($to) - strtotime($from)) / 86400 > 366) {
                    $from = date('Y-m-d', strtotime($to . ' -366 days'));
                }
                break;
            default:
                $preset = 'month';
                $from   = date('Y-m-01');
                $to     = date('Y-m-t');
        }
        $start      = $from . ' 00:00:00';
        $end        = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';
        $rangeHours = (strtotime($end) - strtotime($start)) / 3600;
        $days       = (int) round($rangeHours / 24);

        /* ---------------------------------------------------------------
         * CSV export of bookings with pickup in the range
         * ------------------------------------------------------------- */
        if (get('export') === 'csv') {
            $rows = ReportRepository::exportRows($start, $end);

            log_activity('report.export', 'Exported bookings CSV for ' . $from . ' to ' . $to . ' (' . count($rows) . ' bookings)');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="bookings_' . $from . '_to_' . $to . '.csv"');
            header('Cache-Control: no-store');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads UTF-8 names correctly
            fputcsv($out, ['Booking', 'Pickup', 'Return', 'Hours', 'Status', 'Customer', 'Phone', 'Car', 'Plate',
                           'Base price', 'Packages', 'Promo', 'Discount', 'Final price', 'Payment', 'Paid by', 'Paid at',
                           'Mileage out', 'Mileage back', 'Km driven', 'Rating', 'Created by', 'Amount paid', 'Refunded', 'Deposit held']);
            // Text starting with = + - @ would run as a formula in Excel: prefix it with ' so it stays text.
            $cell = fn($v) => is_string($v) && $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v;
            foreach ($rows as $r) {
                fputcsv($out, array_map($cell, [
                    $r['id'], $r['pickup_at'], $r['return_at'], $r['duration_hours'], booking_statuses()[$r['status']][0] ?? $r['status'],
                    $r['full_name'], $r['phone'], $r['nickname'], $r['plate_no'], $r['base_price'], $r['price_breakdown'],
                    $r['promo_code'], $r['discount'], $r['final_price'], $r['payment_status'],
                    implode(' + ', array_map(fn($m) => payment_methods()[$m] ?? $m, array_filter(explode(',', (string) $r['methods'])))), $r['paid_at'], $r['mileage_pickup'], $r['mileage_return'],
                    $r['mileage_return'] !== null ? (int) $r['mileage_return'] - (int) $r['mileage_pickup'] : '',
                    $r['rating'], $r['created_by'], $r['paid_amount'], $r['refunded_amount'], $r['deposit_held'],
                ]));
            }
            fclose($out);
            exit;
        }

        /* ---------------------------------------------------------------
         * Money collected (by payment date)
         * ------------------------------------------------------------- */
        // Money in = rental payments + extra charges paid (late fees, extra km, fuel, damage, saman...).
        // Refunds count as negative on the day they were given; deposits are the customer's money and don't count.
        $moneyIn = "(SELECT paid_at, amount, method FROM payments WHERE kind IN " . INCOME_KINDS_SQL . "
             UNION ALL
             SELECT paid_at, amount, paid_method AS method FROM booking_charges WHERE paid_at IS NOT NULL AND waived = 0) mi";
        $collected = ReportRepository::moneyInTotals($moneyIn, $start, $end);
        $chargesCollected = (float) ReportRepository::chargesTotal($start, $end);
        $depositsHeld = (float) ReportRepository::depositsHeld();

        $byMethod = [];
        foreach (ReportRepository::moneyInByMethod($moneyIn, $start, $end) as $r) {
            $byMethod[$r['method']] = $r;
        }

        // Daily (or monthly for long ranges) collected amounts, with empty days filled in.
        $monthly = $days > 62;
        $bucketSql = $monthly ? "DATE_FORMAT(paid_at, '%Y-%m')" : 'DATE(paid_at)';
        $series = [];
        for ($t = strtotime($from); $t <= strtotime($to); $t = strtotime($monthly ? '+1 month' : '+1 day', $t)) {
            $series[date($monthly ? 'Y-m' : 'Y-m-d', $t)] = 0.0;
        }
        foreach (ReportRepository::moneyInByBucket($bucketSql, $moneyIn, $start, $end) as $r) {
            $series[$r['bucket']] = (float) $r['total'];
        }
        $seriesMax = max($series ?: [0]);

        /* ---------------------------------------------------------------
         * Bookings (by pickup date)
         * ------------------------------------------------------------- */
        $statusCounts = array_fill_keys(array_keys(booking_statuses()), 0);
        foreach (ReportRepository::bookingsByStatus($start, $end) as $r) {
            $statusCounts[$r['status']] = (int) $r['n'];
        }
        $booked = ReportRepository::bookingTotals($start, $end);
        $bookedCount = (int) $booked['n'];
        $allBookings = array_sum($statusCounts);
        $cancelRate  = $allBookings ? round(($statusCounts['cancelled'] + $statusCounts['no_show']) / $allBookings * 100) : 0;

        // Returned bookings that went over their distance allowance.
        $overAllowance = (int) ReportRepository::overAllowanceCount($start, $end);

        // Unpaid after handover, any date (what is still owed right now).
        $owedNow = ReportRepository::owedNow();

        /* ---------------------------------------------------------------
         * Cars: booked hours inside the range, use %, km driven, booking value
         * ------------------------------------------------------------- */
        $carStats = [];
        foreach (ReportRepository::hoursByCar($start, $end, $end, $start) as $r) {
            $carStats[(int) $r['car_id']]['hours'] = (float) $r['hours_in_range'];
        }
        foreach (ReportRepository::bookingsByCar($start, $end) as $r) {
            $id = (int) $r['car_id'];
            $carStats[$id] = ($carStats[$id] ?? []) + ['n' => (int) $r['n'], 'value' => (float) $r['value'], 'km' => (int) $r['km']];
        }
        // Maintenance spending (by service date).
        $maintByCar = [];
        foreach (ReportRepository::maintenanceByCar($from, $to) as $r) {
            $maintByCar[(int) $r['car_id']] = (float) $r['cost'];
        }
        $maintByType = [];
        foreach (ReportRepository::maintenanceByType($from, $to) as $r) {
            $maintByType[$r['type']] = $r;
        }
        $maintTotal = array_sum($maintByCar);
        // Other running costs (insurance, road tax, loan, ...) by expense date.
        $expByCar = [];
        foreach (ReportRepository::expensesByCar($from, $to) as $r) {
            $expByCar[(int) $r['car_id']] = (float) $r['t'];
        }
        $expTotal = array_sum($expByCar);

        $cars = [];
        foreach (ReportRepository::cars() as $c) {
            $s = $carStats[(int) $c['id']] ?? [];
            if (isset($maintByCar[(int) $c['id']])) {
                $s['maint'] = $maintByCar[(int) $c['id']];
            }
            if (isset($expByCar[(int) $c['id']])) {
                $s['costs'] = $expByCar[(int) $c['id']];
            }
            if ($c['status'] === 'retired' && !$s) {
                continue;
            }
            $hours = $s['hours'] ?? 0;
            $cars[] = $c + [
                'n'     => $s['n'] ?? 0,
                'value' => $s['value'] ?? 0,
                'km'    => $s['km'] ?? 0,
                'maint' => $s['maint'] ?? 0,
                'costs' => $s['costs'] ?? 0,
                'hours' => $hours,
                'use'   => $rangeHours > 0 ? min(100, round($hours / $rangeHours * 100)) : 0,
            ];
        }
        usort($cars, fn($a, $b) => $b['value'] <=> $a['value']);
        $fleetUse = $cars ? round(array_sum(array_column($cars, 'use')) / count($cars)) : 0;

        /* ---------------------------------------------------------------
         * Promotions and customers
         * ------------------------------------------------------------- */
        $promos = ReportRepository::promotions($start, $end);

        $customers = ReportRepository::topCustomers($start, $end);
        $newCustomers = (int) ReportRepository::newCustomers($start, $end);

        $staff = ReportRepository::bookingsByStaff($start, $end);

        /* ---------------------------------------------------------------
         * Busy weekdays: average number of cars out per day, by weekday.
         * Has its own period (default: all time) and counts full past days only (up to yesterday).
         * ------------------------------------------------------------- */
        $busyPeriods = ['all' => 'All time', 'month' => 'This month', 'last' => 'Last month', '3m' => '3 months'];
        $busy        = isset($busyPeriods[get('busy')]) ? get('busy') : 'all';
        $yesterday   = date('Y-m-d', strtotime('-1 day'));
        switch ($busy) {
            case 'month':
                [$bFrom, $bTo] = [date('Y-m-01'), $yesterday];
                break;
            case 'last':
                [$bFrom, $bTo] = [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month'))];
                break;
            case '3m':
                [$bFrom, $bTo] = [date('Y-m-d', strtotime('-3 months')), $yesterday];
                break;
            default:
                $first = ReportRepository::firstPickupDate();
                [$bFrom, $bTo] = [$first ?: today(), $yesterday];
        }
        $busyDays = []; // 'Y-m-d' => ['out' => avg cars out, 'pickups' => n]
        if ($bFrom <= $bTo) {
            for ($t = strtotime($bFrom); $t <= strtotime($bTo); $t = strtotime('+1 day', $t)) {
                $busyDays[date('Y-m-d', $t)] = ['out' => 0.0, 'pickups' => 0];
            }
            $bStart = strtotime($bFrom);
            $bEnd   = strtotime($bTo . ' +1 day');
            $rows = ReportRepository::tripsBetween(date('Y-m-d H:i:s', $bEnd), date('Y-m-d H:i:s', $bStart));
            foreach ($rows as $r) {
                $s0 = max(strtotime($r['pickup_at']), $bStart);
                $e0 = strtotime($r['return_at']);
                if ($r['status'] === 'ongoing') {
                    $e0 = max($e0, time()); // still out (maybe overdue)
                }
                $e0 = min($e0, $bEnd);
                for ($d = strtotime(date('Y-m-d', $s0)); $d < $e0; $d = strtotime('+1 day', $d)) {
                    $part = (min($e0, strtotime('+1 day', $d)) - max($s0, $d)) / 86400; // share of the day the car was out
                    $key = date('Y-m-d', $d);
                    if ($part > 0 && isset($busyDays[$key])) {
                        $busyDays[$key]['out'] += $part;
                    }
                }
            }
            foreach (ReportRepository::pickupsByDay(date('Y-m-d H:i:s', $bStart), date('Y-m-d H:i:s', $bEnd)) as $r) {
                if (isset($busyDays[$r['d']])) {
                    $busyDays[$r['d']]['pickups'] = (int) $r['n'];
                }
            }
        }
        $weekdays   = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
        $wdNames    = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
        $wdSum = array_fill(1, 7, 0.0);
        $wdCnt = array_fill(1, 7, 0);
        $wdPick = array_fill(1, 7, 0);
        foreach ($busyDays as $d => $v) {
            $n = (int) date('N', strtotime($d));
            $wdSum[$n] += $v['out'];
            $wdCnt[$n]++;
            $wdPick[$n] += $v['pickups'];
        }
        $wdAvg = [];
        foreach ($weekdays as $n => $_) {
            $wdAvg[$n] = $wdCnt[$n] ? $wdSum[$n] / $wdCnt[$n] : null;
        }
        $dayMax   = $busyDays ? max(array_column($busyDays, 'out')) : 0;
        $known    = array_filter($wdAvg, fn($v) => $v !== null);
        $wdMax    = $known ? max($known) : 0;
        $busiestWd  = $wdMax > 0 ? array_search($wdMax, $known, true) : null;
        $quietestWd = $wdMax > 0 ? array_search(min($known), $known, true) : null;
        $avgOf = function (array $days) use ($wdSum, $wdCnt) {
            $s = $c = 0;
            foreach ($days as $n) { $s += $wdSum[$n]; $c += $wdCnt[$n]; }
            return $c ? $s / $c : null;
        };
        $weekendAvg = $avgOf([5, 6, 7]);
        $weekdayAvg = $avgOf([1, 2, 3, 4]);
        $fleetSize  = (int) ReportRepository::carCount();
        $heatColor  = fn(float $v, float $max) => $v > 0 && $max > 0 ? 'background: rgba(var(--brand-text-rgb), ' . round(0.08 + 0.92 * $v / $max, 3) . ')' : '';
        $carsText   = fn(float $v) => number_format($v, 1) . ' car' . (round($v, 1) == 1.0 ? '' : 's') . ' out';

        // Calendar grid: one column per week (Monday first).
        $calWeeks = [];
        if ($busyDays) {
            $first = strtotime(array_key_first($busyDays));
            $last  = strtotime(array_key_last($busyDays));
            for ($w = strtotime('-' . ((int) date('N', $first) - 1) . ' days', $first); $w <= $last; $w = strtotime('+7 days', $w)) {
                $col = ['month' => '', 'days' => []];
                for ($i = 0; $i < 7; $i++) {
                    $d = date('Y-m-d', strtotime('+' . $i . ' days', $w));
                    $col['days'][$i + 1] = isset($busyDays[$d]) ? $d : null;
                    if ($col['month'] === '' && isset($busyDays[$d]) && (date('j', strtotime($d)) === '1' || !$calWeeks)) {
                        $col['month'] = date('M', strtotime($d));
                    }
                }
                $calWeeks[] = $col;
            }
        }
        $busyQuery = fn(string $k) => '?' . http_build_query(($preset === 'custom' ? ['range' => 'custom', 'from' => $from, 'to' => $to] : ['range' => $preset]) + ['busy' => $k]) . '#busy';

        /* ---------------------------------------------------------------
         * Owner insights: change vs the previous period, averages, rental lengths, how far ahead people book
         * ------------------------------------------------------------- */
        // Compare like with like: the part of the range that has already happened vs the same length just before it.
        $effEnd   = min(strtotime($end), time());
        $elapsed  = $effEnd - strtotime($start);
        $compare  = null;
        if ($elapsed >= 86400 / 2) {
            $cs = $start; $ce = date('Y-m-d H:i:s', $effEnd);
            $ps = date('Y-m-d H:i:s', strtotime($start) - $elapsed); $pe = $start;
            $money = fn($a, $b) => (float) ReportRepository::moneyInBetween($moneyIn, $a, $b);
            $count = fn($a, $b) => (int) ReportRepository::bookingCount($a, $b);
            $compare = [
                'days'  => (int) round($elapsed / 86400),
                'money' => [$money($cs, $ce), $money($ps, $pe)],
                'count' => [$count($cs, $ce), $count($ps, $pe)],
            ];
        }
        $change = function (array $pair): ?array { // [text, class]
            [$cur, $prev] = $pair;
            if ($prev <= 0) {
                return $cur > 0 ? ['new', 'text-success'] : null;
            }
            $pctv = round(($cur - $prev) / $prev * 100);
            return [($pctv > 0 ? '▲ ' : ($pctv < 0 ? '▼ ' : '')) . abs($pctv) . '%', $pctv > 0 ? 'text-success' : ($pctv < 0 ? 'text-danger' : 'text-body-secondary')];
        };

        $avgValue = $bookedCount ? (float) $booked['value'] / $bookedCount : 0;
        $avgHours = $bookedCount ? (float) $booked['hours'] / $bookedCount : 0;
        $lost = ReportRepository::lostBookings($start, $end);
        $cust = ReportRepository::customerMix($start, $start, $end);
        $returningPct = (int) $cust['total'] ? round((int) $cust['repeat_n'] / (int) $cust['total'] * 100) : 0;

        // Rental lengths (which packages people actually take).
        $lengthBuckets = ['Up to 6 hours' => [1, 6], '7 to 10 hours' => [7, 10], '11 to 12 hours' => [11, 12], '13 to 24 hours' => [13, 24], 'Over 24 hours' => [25, 100000]];
        $lengths = [];
        foreach ($lengthBuckets as $label => [$lo, $hi]) {
            $r = ReportRepository::bookingsByLength($start, $end, $lo, $hi);
            $lengths[$label] = ['n' => (int) $r['n'], 'value' => (float) $r['value']];
        }
        $lengthMax = max(array_column($lengths, 'n') ?: [0]);

        // How far ahead customers book (time from booking created to pickup).
        $leadBuckets = ['Walk-in (within 1 hour)' => [null, 60], '1 to 24 hours ahead' => [60, 1440], '1 to 3 days ahead' => [1440, 4320], '4 days or more ahead' => [4320, null]];
        $leads = [];
        foreach ($leadBuckets as $label => [$lo, $hi]) {
            $cond = ($lo === null ? '' : ' AND TIMESTAMPDIFF(MINUTE, created_at, pickup_at) >= ' . (int) $lo)
                  . ($hi === null ? '' : ' AND TIMESTAMPDIFF(MINUTE, created_at, pickup_at) < ' . (int) $hi);
            $leads[$label] = (int) ReportRepository::bookingsMatching($cond, $start, $end);
        }
        $leadMax = max($leads ?: [0]);

        // Bookings per day (or month) by pickup date, cancelled left out.
        $trend = array_fill_keys(array_keys($series), ['n' => 0, 'hours' => 0]);
        foreach (ReportRepository::bookingsByBucket($monthly, $start, $end) as $r) {
            $trend[$r['bucket']] = ['n' => (int) $r['n'], 'hours' => (int) $r['hours']];
        }
        $trendMax  = max(array_column($trend, 'n') ?: [0]);
        $trendPeak = null;
        foreach ($trend as $k => $v) {
            if ($trendMax > 0 && $v['n'] === $trendMax) {
                $trendPeak = $k;
                break;
            }
        }

        // Issues marked by staff on bookings picked up in the range.
        $issueCounts = [];
        foreach (ReportRepository::tags($start, $end) as $r) {
            $issueCounts[$r['tag']] = (int) $r['n'];
        }
        $rentals = (int) ReportRepository::tripCount($start, $end);

        /* ---------------------------------------------------------------
         * Page
         * ------------------------------------------------------------- */
        $presets = ['today' => 'Today', '7d' => 'Last 7 days', 'month' => 'This month', 'last_month' => 'Last month', 'year' => 'This year'];
        $rangeLabel = $from === $to ? format_date($from) : format_date($from) . ' – ' . format_date($to);
        $bucketLabel = fn(string $k) => $monthly ? date('M Y', strtotime($k . '-01')) : date('D j M', strtotime($k));

        $title = 'Reports';
        $wide = true;
        view('reports', get_defined_vars());
    }
}
