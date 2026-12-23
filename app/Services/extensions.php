<?php
// More time on a rental: customers ask from their account, staff approve or decline.
// On approval the return time moves. Unpaid booking: the price is updated. Already paid:
// the difference is added as an "Extension" extra charge.

/** The open (pending) extension request of a booking, or null. */
function pending_extension(int $bookingId): ?array
{
    $x = q("SELECT * FROM booking_extensions WHERE booking_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1", [$bookingId])->fetch();
    return $x ?: null;
}

/**
 * Price and availability for adding $extra hours to a booking.
 * Returns ['total_hours', 'new_return', 'extra_price', 'price' (tier result), 'surcharge', 'error' (or null)].
 */
function extension_quote(array $b, int $extra, bool $staff = false): array
{
    $out = ['total_hours' => (int) $b['duration_hours'] + $extra, 'new_return' => add_hours($b['return_at'], $extra),
            'extra_price' => '0.00', 'price' => null, 'surcharge' => '0.00', 'error' => null, 'warning' => null];
    if ($extra < 1 || $extra > 168) {
        $out['error'] = 'Choose between 1 and 168 extra hours.';
        return $out;
    }
    if ($out['total_hours'] < min_rental_hours()) {
        $out['error'] = 'The shortest rental is ' . format_hours(min_rental_hours()) . '.';
        return $out;
    }
    try {
        $p = calculate_price($out['total_hours']);
    } catch (Throwable $ex) {
        $out['error'] = 'Prices are not set up for that length. Please contact us.';
        return $out;
    }
    $pct = weekday_surcharge_pct($b['pickup_at']);
    $sur = round((float) $p['price'] * $pct / 100, 2);
    $out['price'] = $p;
    $out['surcharge'] = number_format($sur, 2, '.', '');
    if ($b['payment_status'] === 'paid') {
        // Compared with everything already charged for this rental, so an earlier extension is not charged again.
        $diff = round((float) $p['price'] + $sur - (float) $b['discount'] - extension_price_charged($b), 2);
    } else {
        // Compared with what the booking is priced at (before any promo discount).
        $diff = round((float) $p['price'] + $sur - (float) $b['base_price'] - (float) $b['surcharge'], 2);
    }
    $out['extra_price'] = number_format(max(0, $diff), 2, '.', '');
    if (car_conflicts((int) $b['car_id'], $b['return_at'], $out['new_return'], (int) $b['id'])) {
        $out['error'] = 'The car is booked by someone else right after you, so it can\'t be extended that long.';
    } elseif ($gap = rental_gap_minutes()) {
        // Only the time after the new return matters here. Customers can't extend into the gap; staff can.
        foreach (car_conflicts((int) $b['car_id'], shift_minutes($b['return_at'], $gap), $out['new_return'], (int) $b['id'], $gap) as $c) {
            $free = max(0, intdiv(strtotime($c['pickup_at']) - strtotime($out['new_return']), 60));
            if ($staff) {
                $out['warning'] = ($free ? 'Only ' . gap_label($free) : 'No time') . ' before booking #' . $c['id'] . ' (pickup ' . format_dt_short($c['pickup_at']) . '). The gap is set to ' . gap_label($gap) . '.';
            } else {
                $out['error'] = 'There is another booking soon after yours, so it can\'t be extended that long.';
            }
            break;
        }
    }
    return $out;
}

/**
 * What a paid booking was charged for its time so far: its price plus the charges for earlier extensions and changes.
 * A waived extension counts too: staff gave that time for free, so the next one must not bill it.
 */
function extension_price_charged(array $b): float
{
    return (float) $b['final_price'] + (float) q("SELECT COALESCE(SUM(amount), 0) FROM booking_charges
        WHERE booking_id = ? AND (type = 'extension' OR (waived = 0 AND description LIKE 'Booking change:%'))", [$b['id']])->fetchColumn();
}

/** Approve: move the return time and update the price. Returns null or an error. Runs its own transaction. */
function extension_approve(int $extId, int $userId): ?string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $x = q("SELECT * FROM booking_extensions WHERE id = ? AND status = 'pending' FOR UPDATE", [$extId])->fetch();
        if (!$x) {
            throw new RuntimeException('This request was already handled.');
        }
        $b = q('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$x['booking_id']])->fetch();
        if (!$b || !in_array($b['status'], ['confirmed', 'ongoing'], true)) {
            throw new RuntimeException('The booking is no longer active.');
        }
        q('SELECT id FROM cars WHERE id = ? FOR UPDATE', [$b['car_id']]);
        $quote = extension_quote($b, (int) $x['extra_hours'], true);
        if ($quote['error']) {
            throw new RuntimeException($quote['error']);
        }
        $p = $quote['price'];
        if ($b['payment_status'] === 'paid') {
            q('UPDATE bookings SET duration_hours = ?, return_at = ?, km_allowance = ? WHERE id = ?',
                [$quote['total_hours'], $quote['new_return'], $p['km_allowance'], $b['id']]);
            if ((float) $quote['extra_price'] > 0) {
                add_charge((int) $b['id'], 'extension', 'Extension: +' . (int) $x['extra_hours'] . 'h, until ' . format_dt_short($quote['new_return']),
                    $quote['extra_price'], true, $userId);
            }
        } else {
            $final = max(0, (float) $p['price'] + (float) $quote['surcharge'] - (float) $b['discount']);
            q('UPDATE bookings SET duration_hours = ?, return_at = ?, base_price = ?, surcharge = ?, price_breakdown = ?, km_allowance = ?, final_price = ? WHERE id = ?',
                [$quote['total_hours'], $quote['new_return'], $p['price'], $quote['surcharge'], $p['breakdown'], $p['km_allowance'],
                 number_format($final, 2, '.', ''), $b['id']]);
            sync_booking_payments((int) $b['id']);
        }
        q("UPDATE booking_extensions SET status = 'approved', extra_price = ?, new_return_at = ?, handled_by = ?, handled_at = ? WHERE id = ?",
            [$quote['extra_price'], $quote['new_return'], $userId, now(), $extId]);
        $pdo->commit();
    } catch (RuntimeException $ex) {
        $pdo->rollBack();
        return $ex->getMessage();
    }
    log_activity('extension.approve', 'Extended booking #' . $x['booking_id'] . ' by ' . (int) $x['extra_hours'] . 'h to ' . format_dt_short($quote['new_return'])
        . ' (+' . money($quote['extra_price']) . ')', 'booking', (int) $x['booking_id']);
    extension_email($extId);
    return null;
}

function extension_decline(int $extId, string $reason): void
{
    q("UPDATE booking_extensions SET status = 'declined', reason = ?, handled_by = ?, handled_at = ? WHERE id = ? AND status = 'pending'",
        [mb_substr($reason, 0, 255), current_user()['id'] ?? null, now(), $extId]);
    $x = q('SELECT booking_id, extra_hours FROM booking_extensions WHERE id = ?', [$extId])->fetch();
    log_activity('extension.decline', 'Declined +' . (int) $x['extra_hours'] . 'h for booking #' . $x['booking_id'] . ': ' . $reason, 'booking', (int) $x['booking_id']);
    extension_email($extId);
}

/** Email the customer the answer (if they gave an email). */
function extension_email(int $extId): void
{
    $x = q('SELECT x.*, c.full_name, c.email FROM booking_extensions x JOIN customers c ON c.id = x.customer_id WHERE x.id = ?', [$extId])->fetch();
    if (!$x || !valid_email($x['email'])) {
        return;
    }
    $ref = booking_code((int) $x['booking_id']);
    $ok = $x['status'] === 'approved';
    email_customer($x['email'], 'extension_' . $x['status'], 'x' . $extId,
        $ok ? 'More time approved for booking ' . $ref : 'About your request for more time',
        'Hi ' . first_name($x['full_name']) . ",\n\n"
        . ($ok ? 'Your booking ' . $ref . ' is extended by ' . (int) $x['extra_hours'] . ' hours. New return time: ' . format_dt_short($x['new_return_at'])
                 . '.' . ((float) $x['extra_price'] > 0 ? "\nExtra cost: " . money($x['extra_price']) . ', paid when you return the car.' : '')
               : 'Sorry, we could not extend booking ' . $ref . '.' . ($x['reason'] ? "\nReason: " . $x['reason'] : '')
                 . "\nPlease return the car on time: " . format_dt_short($x['old_return_at']) . '.')
        . "\n\nYour bookings: " . app_link('my/index.php'));
}

/** Pending extension requests (for staff lists and the menu badge). */
function pending_extensions(): array
{
    return q("SELECT x.*, c.full_name, c.phone, car.nickname, car.plate_no, b.return_at
                FROM booking_extensions x JOIN bookings b ON b.id = x.booking_id JOIN customers c ON c.id = x.customer_id
                JOIN cars car ON car.id = b.car_id
               WHERE x.status = 'pending' ORDER BY x.created_at")->fetchAll();
}
