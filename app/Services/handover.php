<?php
// Can this car be handed over now? Checked when the page opens and again, with the car locked, when it is saved.

/** Why the car can't be handed over for this booking, or null when it can. */
function handover_problem(array $b): ?string
{
    $car = q('SELECT nickname, status FROM cars WHERE id = ?', [$b['car_id']])->fetch();
    if ($car['status'] !== 'active') {
        return $car['nickname'] . ' is ' . ($car['status'] === 'maintenance' ? 'in maintenance' : 'retired') . '. Change the booking to another car, or set the car back to active first.';
    }
    $out = q("SELECT b.id, c.full_name FROM bookings b JOIN customers c ON c.id = b.customer_id
               WHERE b.car_id = ? AND b.status = 'ongoing' AND b.id <> ? LIMIT 1", [$b['car_id'], $b['id']])->fetch();
    if ($out) {
        return 'This car is still out with ' . $out['full_name'] . ' (booking #' . $out['id'] . '). Record that return first.';
    }
    // Handed over early (or late), the car is gone from now until this booking's return: nobody else may have it booked in between.
    $start = min(now(), $b['pickup_at']);
    foreach (car_conflicts((int) $b['car_id'], $start, $b['return_at'], (int) $b['id']) as $c) {
        if ($c['return_at'] > now()) {
            return 'This car is booked for ' . $c['full_name'] . ' (booking #' . $c['id'] . ', ' . format_range($c['pickup_at'], $c['return_at'])
                . '). Change one of the bookings to another car, or close that one if the customer is not coming.';
        }
    }
    return null;
}
