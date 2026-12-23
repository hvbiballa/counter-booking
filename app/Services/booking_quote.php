<?php
/* ---------------------------------------------------------------
 * Quote: everything the booking form needs, in one place.
 * Used by the live preview (api/quote.php) and when saving.
 * ------------------------------------------------------------- */

/**
 * @param array{customer_id:?int, car_id:?int, pickup_at:?string, hours:?int, promo_code:string, booking_id:int} $in
 */
/**
 * Who may change a booking: staff until its payment is recorded, admins always.
 * Cancelled and no-show bookings are closed: only an admin can change them.
 */
function booking_can_edit(array $b, array $user): bool
{
    return $user['role'] === 'admin'
        || ($b['payment_status'] === 'unpaid' && in_array($b['status'], ['confirmed', 'ongoing', 'completed'], true));
}

/** What the customer was already charged for the rental: its price plus the differences added when it was changed after payment. */
function booking_price_settled(array $b): float
{
    return (float) $b['final_price'] + (float) q("SELECT COALESCE(SUM(amount), 0) FROM booking_charges
        WHERE booking_id = ? AND waived = 0 AND (type = 'extension' OR description LIKE 'Booking change:%')", [$b['id']])->fetchColumn();
}

function build_quote(array $in): array
{
    $out = [
        'errors'   => [],   // block saving
        'warnings' => [],   // shown, but saving is allowed
        'return_at' => null,
        'base_price' => null, 'breakdown' => null, 'covered_hours' => null, 'km_allowance' => null,
        'surcharge' => '0.00', 'surcharge_pct' => 0.0,
        'promotion' => null, 'discount' => '0.00', 'final_price' => null,
        'customer' => null, 'car' => null, 'conflicts' => [],
        'same_price' => false, // an existing booking whose agreed price stays
    ];

    // Changing a booking: what stays the same keeps its agreed price and isn't checked again.
    $old = $in['booking_id'] ? (q('SELECT b.*, p.code AS promo_code FROM bookings b LEFT JOIN promotions p ON p.id = b.promotion_id WHERE b.id = ?', [$in['booking_id']])->fetch() ?: null) : null;
    $sameCar   = $old && (int) $old['car_id'] === (int) $in['car_id'];
    $sameHours = $old && (int) $old['duration_hours'] === (int) $in['hours'];
    $sameTime  = $sameHours && $old['pickup_at'] === $in['pickup_at'];
    $samePrice = $sameTime && normalize_promo_code((string) $old['promo_code']) === normalize_promo_code((string) $in['promo_code']);
    $holdsCar  = !$old || in_array($old['status'], ['confirmed', 'ongoing'], true); // a finished or cancelled booking doesn't block a car

    if ($in['customer_id']) {
        $out['customer'] = q('SELECT id, full_name, license_expiry FROM customers WHERE id = ?', [$in['customer_id']])->fetch() ?: null;
    }
    if (!$out['customer']) {
        $out['errors'][] = 'Select a customer.';
    }

    if ($in['car_id']) {
        $out['car'] = q('SELECT id, nickname, plate_no, status FROM cars WHERE id = ?', [$in['car_id']])->fetch() ?: null;
    }
    if (!$out['car']) {
        $out['errors'][] = 'Select a car.';
    } elseif ($out['car']['status'] !== 'active' && !$sameCar) {
        $out['errors'][] = 'This car is ' . $out['car']['status'] . ' and cannot be booked.';
    }

    if (!$in['pickup_at']) {
        $out['errors'][] = 'Enter a valid pickup date and time.';
    }
    if (!$in['hours'] || $in['hours'] < 1 || $in['hours'] > 720) {
        $out['errors'][] = 'Duration must be a whole number of hours between 1 and 720.';
    } elseif ($in['hours'] < min_rental_hours() && !$sameHours) {
        $out['errors'][] = 'The shortest rental is ' . format_hours(min_rental_hours()) . '.';
    }

    if ($in['pickup_at'] && $in['hours'] && $in['hours'] >= 1 && $in['hours'] <= 720) {
        $out['return_at'] = add_hours($in['pickup_at'], $in['hours']);

        try {
            $p = calculate_price($in['hours']);
            $out['base_price']    = $p['price'];
            $out['breakdown']     = $p['breakdown'];
            $out['covered_hours'] = $p['covered_hours'];
            $out['km_allowance']  = $p['km_allowance'];
            // Weekday surcharge (Settings > Pricing), by the pickup day. 0% = none.
            $pct = weekday_surcharge_pct($in['pickup_at']);
            if ($pct > 0) {
                $out['surcharge_pct'] = $pct;
                $out['surcharge']     = number_format(round((float) $p['price'] * $pct / 100, 2), 2, '.', '');
            }
            $out['final_price']   = number_format((float) $p['price'] + (float) $out['surcharge'], 2, '.', '');
        } catch (RuntimeException $ex) {
            $out['errors'][] = $ex->getMessage();
        }

        if ((!$old || ($old['status'] === 'confirmed' && $old['pickup_at'] !== $in['pickup_at'])) && $in['pickup_at'] < date('Y-m-d H:i:00', strtotime('-1 hour'))) {
            $out['warnings']['past'] = 'The pickup time is in the past.';
        }

        if ($out['car'] && $holdsCar) {
            $out['conflicts'] = car_conflicts((int) $out['car']['id'], $in['pickup_at'], $out['return_at'], $in['booking_id']);
            if ($out['conflicts']) {
                $out['errors'][] = 'This car is already booked during this time.';
            } elseif (!$sameCar || !$sameTime) {
                $close = gap_warnings((int) $out['car']['id'], $in['pickup_at'], $out['return_at'], $in['booking_id']);
                if ($close && !empty($in['strict_gap'])) {
                    $out['errors'][] = 'This car needs more time between two rentals.';
                } elseif ($close) {
                    $out['warnings']['gap'] = implode(' ', $close);
                }
            }
            $overdue = car_overdue_booking((int) $out['car']['id']);
            if ($overdue && !empty($in['strict_gap']) && $in['pickup_at'] < overdue_hold_until()) {
                $out['errors'][] = 'This car is not back yet from its last rental.';
            } elseif ($overdue && (int) $overdue['id'] !== $in['booking_id']) {
                $out['warnings']['overdue'] = 'This car has not been returned yet from booking #' . $overdue['id']
                    . ' (' . $overdue['full_name'] . ', due ' . format_dt_short($overdue['return_at']) . ').';
            }
        }

        if ($out['customer'] && $out['customer']['license_expiry'] < substr($out['return_at'], 0, 10)) {
            $out['warnings']['license'] = 'Customer\'s driving licence expires on ' . format_date($out['customer']['license_expiry'])
                . ', before the return date.';
        }
    }

    if ($samePrice) {
        // Same time, length and promo: the price agreed when it was booked stays, even if prices changed since.
        foreach (['base_price', 'surcharge', 'km_allowance', 'discount', 'final_price'] as $k) {
            $out[$k] = $old[$k];
        }
        $out['same_price'] = true;
        $out['breakdown'] = $old['price_breakdown'];
        $out['covered_hours'] = null;
        $out['promotion'] = $old['promotion_id'] ? (find_promo((string) $old['promo_code']) ?: null) : null;
    } elseif ($in['promo_code'] !== '') {
        $promo = find_promo($in['promo_code']);
        if (!$promo) {
            $out['errors'][] = 'Promo code not found.';
        } elseif ($in['pickup_at']) {
            $err = promo_error($promo, $out['customer'] ? (int) $out['customer']['id'] : null, substr($in['pickup_at'], 0, 10), $in['booking_id']);
            if ($err) {
                $out['errors'][] = $err;
            } else {
                $out['promotion'] = $promo;
                if ($out['base_price'] !== null) {
                    $gross = number_format((float) $out['base_price'] + (float) $out['surcharge'], 2, '.', '');
                    $out['discount']    = promo_discount($promo, $gross);
                    $out['final_price'] = number_format((float) $gross - (float) $out['discount'], 2, '.', '');
                }
            }
        }
    }

    return $out;
}
