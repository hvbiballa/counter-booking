<?php
/* ---------------------------------------------------------------
 * Distance: driven km, average km/h and the allowance of a booking.
 * The allowance is locked into the booking when it is saved; older bookings
 * (made before allowances existed) get an estimate from today's tiers.
 * ------------------------------------------------------------- */

function booking_distance(array $b): array
{
    $allow = isset($b['km_allowance']) && $b['km_allowance'] !== null ? (int) $b['km_allowance'] : null;
    $estimated = false;
    if ($allow === null) {
        try {
            $allow = km_allowance((int) $b['duration_hours'], price_tiers(booking_price_group($b)));
            $estimated = true;
        } catch (Throwable $ex) {
            $allow = null;
        }
    }
    $km = (isset($b['mileage_pickup'], $b['mileage_return']) && $b['mileage_pickup'] !== null && $b['mileage_return'] !== null)
        ? (int) $b['mileage_return'] - (int) $b['mileage_pickup'] : null;
    $hours = max(1, (int) $b['duration_hours']);
    return [
        'allowance' => $allow,
        'estimated' => $estimated,
        'km'        => $km,
        'avg'       => $km !== null ? round($km / $hours, 1) : null,
        'over'      => ($km !== null && $allow !== null) ? $km - $allow : null,   // > 0 means over the allowance
    ];
}
