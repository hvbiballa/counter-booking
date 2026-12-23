<?php
/* ---------------------------------------------------------------
 * Availability
 * A car is booked for [start, end) when a confirmed or ongoing booking
 * overlaps: pickup_at < end AND return_at > start.
 * With a gap (Settings: rental_gap_*) the same test is made with that many minutes added on both sides:
 * customers can't book inside the gap, staff get a warning.
 * A car handed over early is out from now, not from its booked pickup time.
 * ------------------------------------------------------------- */

/** SQL for the start of the time a booking holds its car (bookings table alias $t). */
function booking_hold_start_sql(string $t = ''): string
{
    $p = $t === '' ? '' : $t . '.';
    return "(CASE WHEN {$p}status = 'ongoing' AND {$p}pickup_at > " . db()->quote(now()) . " THEN " . db()->quote(now()) . " ELSE {$p}pickup_at END)";
}

/** Minutes kept free between two rentals of the same car. 0 = off. */
function rental_gap_minutes(): int
{
    return setting_on('rental_gap_on') ? max(0, min(720, setting_int('rental_gap_minutes'))) : 0;
}

/** "30 minutes", "1 hour", "1 hour 30 minutes". */
function gap_label(int $minutes): string
{
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return trim(($h ? $h . ' hour' . ($h === 1 ? '' : 's') : '') . ($m || !$h ? ' ' . $m . ' minute' . ($m === 1 ? '' : 's') : ''));
}

function shift_minutes(string $dt, int $minutes): string
{
    return $minutes === 0 ? $dt : date('Y-m-d H:i:s', strtotime($dt) + $minutes * 60);
}

/** Bookings that don't overlap this time but are closer than the gap: what staff should know, one line each. */
function gap_warnings(int $carId, string $start, string $end, int $excludeBookingId = 0): array
{
    $gap = rental_gap_minutes();
    if (!$gap) {
        return [];
    }
    $out = [];
    foreach (car_conflicts($carId, $start, $end, $excludeBookingId, $gap) as $c) {
        $before = $c['return_at'] <= $start;
        if (!$before && $c['pickup_at'] < $end) {
            continue; // a real overlap: reported as "already booked"
        }
        $free = intdiv($before ? strtotime($start) - strtotime($c['return_at']) : strtotime($c['pickup_at']) - strtotime($end), 60);
        $out[] = ($free ? 'Only ' . gap_label($free) : 'No time') . ' between this and booking #' . $c['id'] . ' ('
            . ($before ? 'due back ' . format_dt_short($c['return_at']) : 'pickup ' . format_dt_short($c['pickup_at'])) . '). The gap is set to ' . gap_label($gap) . '.';
    }
    return $out;
}

function car_conflicts(int $carId, string $start, string $end, int $excludeBookingId = 0, int $gap = 0): array
{
    [$start, $end] = [shift_minutes($start, -$gap), shift_minutes($end, $gap)];
    return q(
        "SELECT b.id, b.pickup_at, b.return_at, b.status, c.full_name
           FROM bookings b
           JOIN customers c ON c.id = b.customer_id
          WHERE b.car_id = ?
            AND b.status IN ('confirmed','ongoing')
            AND " . booking_hold_start_sql('b') . " < ?
            AND b.return_at > ?
            AND b.id <> ?
          ORDER BY b.pickup_at",
        [$carId, $end, $start, $excludeBookingId]
    )->fetchAll();
}

/** A car that is overdue can't be booked online for the next hours: nobody knows yet when it comes back. */
const OVERDUE_HOLD_HOURS = 24;

/** Until when an overdue car is kept out of online bookings. */
function overdue_hold_until(): string
{
    return date('Y-m-d H:i:s', time() + OVERDUE_HOLD_HOURS * 3600);
}

/** IDs of all cars with a confirmed/ongoing booking overlapping [start, end). $holdOverdue: also cars that should have been back by now. */
function busy_car_ids(string $start, string $end, int $excludeBookingId = 0, int $gap = 0, bool $holdOverdue = false): array
{
    $until = $holdOverdue
        ? "(CASE WHEN status = 'ongoing' AND return_at <= " . db()->quote(now()) . ' THEN ' . db()->quote(overdue_hold_until()) . ' ELSE return_at END)'
        : 'return_at';
    [$start, $end] = [shift_minutes($start, -$gap), shift_minutes($end, $gap)];
    return array_map('intval', q(
        "SELECT DISTINCT car_id FROM bookings
          WHERE status IN ('confirmed','ongoing') AND " . booking_hold_start_sql() . " < ? AND $until > ? AND id <> ?",
        [$end, $start, $excludeBookingId]
    )->fetchAll(PDO::FETCH_COLUMN));
}

/** Cars that should have been back by now: car id => their overdue booking. */
function overdue_cars(): array
{
    $out = [];
    foreach (q("SELECT b.id, b.car_id, b.return_at, c.full_name FROM bookings b JOIN customers c ON c.id = b.customer_id
                 WHERE b.status = 'ongoing' AND b.return_at < ? ORDER BY b.return_at DESC", [now()])->fetchAll() as $r) {
        $out[(int) $r['car_id']] = $r;
    }
    return $out;
}

/** Ongoing booking of this car whose return time has already passed (car is late). */
function car_overdue_booking(int $carId): ?array
{
    $row = q(
        "SELECT b.id, b.return_at, c.full_name
           FROM bookings b JOIN customers c ON c.id = b.customer_id
          WHERE b.car_id = ? AND b.status = 'ongoing' AND b.return_at < ?
          ORDER BY b.return_at LIMIT 1",
        [$carId, now()]
    )->fetch();
    return $row ?: null;
}
