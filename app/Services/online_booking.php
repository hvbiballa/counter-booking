<?php
// Online booking from the public page (book.php).
// Payment never decides confirmation: customers normally pay when they return the car
// (paying early by DuitNow QR is optional). Two modes (Settings > Online booking):
//   verified: a booking made from a customer account whose IC and licence staff have verified
//             (and whose licence is valid until the return) is confirmed instantly.
//             Only with no other upcoming or current booking, nothing owed and no flags (online_standing).
//             Guest bookings (no account) and everyone else wait for staff approval.
//   approval: every online booking waits for staff approval.

function request_statuses(): array
{
    return [
        'pending'   => ['Waiting for approval', 'st-ongoing'],
        'approved'  => ['Confirmed', 'st-completed'],
        'rejected'  => ['Declined', 'st-no_show'],
        'cancelled' => ['Cancelled', 'st-cancelled'],
    ];
}

function request_badge(string $status): string
{
    [$label, $class] = request_statuses()[$status] ?? [$status, 'st-cancelled'];
    return '<span class="status ' . e($class) . '">' . e($label) . '</span>';
}

function online_enabled(): bool
{
    return setting_on('online_enabled');
}

/** Problem with the requested time for an online booking, or null. */
function online_window_error(?string $pickup, ?int $hours): ?string
{
    if (!$pickup) {
        return 'Choose a pickup date and time.';
    }
    if (!$hours || $hours < 1) {
        return 'Choose how many hours you need.';
    }
    if ($hours < min_rental_hours()) {
        return 'The shortest rental is ' . format_hours(min_rental_hours()) . '.';
    }
    if ($hours > max(1, setting_int('online_max_hours'))) {
        return 'Online bookings can be up to ' . setting_int('online_max_hours') . ' hours. For longer rentals, please contact us.';
    }
    $notice = max(0, setting_int('online_min_notice_hours'));
    if (strtotime($pickup) < time() + $notice * 3600) {
        return $notice ? 'Please book at least ' . $notice . ' hour' . ($notice === 1 ? '' : 's') . ' ahead.' : 'The pickup time has passed.';
    }
    if (strtotime($pickup) > strtotime('+' . max(1, setting_int('online_max_days')) . ' days')) {
        return 'Online bookings can be made up to ' . setting_int('online_max_days') . ' days ahead.';
    }
    return null;
}

/** Active cars free for the whole time (confirmed and ongoing bookings block a car), with the gap between rentals unless staff look. */
function online_free_cars(string $pickup, string $returnAt, bool $staff = false): array
{
    $busy = busy_car_ids($pickup, $returnAt, 0, $staff ? 0 : rental_gap_minutes(), !$staff);
    return array_values(array_filter(
        q("SELECT id, nickname, plate_no, model, year, photo, price_group_id, place FROM cars WHERE status = 'active' ORDER BY nickname")->fetchAll(),
        fn($c) => !in_array((int) $c['id'], $busy, true)
            && ($staff || (strtotime($returnAt) - strtotime($pickup)) / 3600 >= min_rental_hours(price_tiers((int) $c['price_group_id']))) // the car's own shortest rental
    ));
}

/** Malaysian numbers compared as local digits: +60 12-345 6789 == 0123456789. */
function phone_key(string $phone): string
{
    $d = preg_replace('/\D/', '', $phone);
    if (str_starts_with($d, '60')) {
        $d = '0' . substr($d, 2);
    }
    return $d;
}

/**
 * Find the customer by IC/passport. Returns [customer row or null, 'new' | 'match' | 'mismatch'].
 * 'mismatch' = the IC is on file with a different phone: never reveal or change that record online.
 */
function online_match_customer(string $idNumber, string $phone): array
{
    $c = q('SELECT * FROM customers WHERE id_number = ?', [$idNumber])->fetch();
    if (!$c) {
        return [null, 'new'];
    }
    return phone_key($c['phone']) === phone_key($phone) ? [$c, 'match'] : [null, 'mismatch'];
}

/** Staff have checked this customer's original IC/passport and driving licence. */
function customer_verified(?array $c): bool
{
    return $c !== null && !empty($c['docs_verified_at']);
}

/**
 * What stops a customer's next booking from being confirmed instantly:
 * ['active' => their upcoming or current bookings, 'owed' => amount, 'flags' => reasons they are flagged].
 */
function online_standing(int $customerId): array
{
    $stats = q(customer_stats_sql(true), [$customerId])->fetch() ?: [];
    return [
        'active' => q("SELECT id, pickup_at, status FROM bookings
                        WHERE customer_id = ? AND (status = 'ongoing' OR (status = 'confirmed' AND return_at > ?)) ORDER BY pickup_at", [$customerId, now()])->fetchAll(),
        'owed'   => (float) ($stats['owed'] ?? 0),
        'flags'  => customer_flags($stats),
    ];
}

function online_standing_clear(array $standing): bool
{
    return !$standing['active'] && $standing['owed'] <= 0 && !$standing['flags'];
}

/**
 * Can this online booking be confirmed without staff (Settings: verified mode)?
 * Only when booked from a customer account whose documents staff have verified, with no new
 * document uploads to check, a licence valid until the return date, and a clear standing
 * (no other booking, nothing owed, not flagged). Paying early plays no part.
 */
function online_auto_confirm(array $r, ?array $customer, string $match, bool $newDocs, bool $viaAccount): bool
{
    // Guest bookings (no account) always wait for staff, even for a verified customer.
    return $viaAccount
        && setting('online_mode') !== 'approval'
        && $match === 'match'
        && customer_verified($customer)
        && !$newDocs
        && online_standing_clear(online_standing((int) $customer['id']))
        && $r['license_expiry'] >= substr($r['return_at'], 0, 10);
}

/** Why staff should look closely at a request (empty = nothing special). */
function online_review_notes(array $r, ?array $customer, string $match): array
{
    $notes = [];
    if ($match === 'mismatch') {
        $notes[] = 'IC/passport is on file with a different phone number';
    } elseif ($match === 'new') {
        $notes[] = 'New customer';
    } elseif ($customer && !customer_verified($customer)) {
        $notes[] = 'IC and licence not verified yet';
    }
    if ($customer) {
        $standing = online_standing((int) $customer['id']);
        if ($n = count($standing['active'])) {
            $first = $standing['active'][0];
            $notes[] = 'Already has ' . ($n === 1 ? 'booking #' . $first['id'] . ' (' . ($first['status'] === 'ongoing' ? 'car out now' : format_dt_short($first['pickup_at'])) . ')'
                : $n . ' bookings (#' . implode(', #', array_slice(array_column($standing['active'], 'id'), 0, 4)) . ($n > 4 ? ' and more' : '') . ')');
        }
        if ($standing['flags']) {
            $notes[] = 'Flagged: ' . implode(', ', $standing['flags']);
        }
        if ($standing['owed'] > 0) {
            $notes[] = 'Owes ' . money($standing['owed']);
        }
    }
    if ($r['license_expiry'] < substr($r['return_at'], 0, 10)) {
        $notes[] = 'Licence expires ' . format_date($r['license_expiry']) . ', before the return date';
    }
    return $notes;
}

/**
 * Create the booking for a request (on staff approval, or straight away for a verified customer).
 * Creates the customer when new, links documents. Must run inside a transaction.
 * $priceGroup: use this group's prices instead of the car's own (staff gave another car at the price the customer saw).
 * Returns [booking id, null] or [null, error message].
 */
function online_make_booking(array $r, int $carId, ?int $userId, bool $needsReview, ?int $priceGroup = null): array
{
    q('SELECT id FROM cars WHERE id = ? FOR UPDATE', [$carId]);
    lock_promo((string) $r['promo_code']);

    // Customer: link the matched one, or create a new one from the request.
    $customerId = $r['customer_id'] ? (int) $r['customer_id'] : null;
    if (!$customerId) {
        $existing = q('SELECT id FROM customers WHERE id_number = ?', [$r['id_number']])->fetch();
        if ($existing) {
            if ($userId === null) {
                return [null, 'This IC/passport is already on file.'];
            }
            $customerId = (int) $existing['id']; // staff approved it: link to the record on file
        } else {
            q('INSERT INTO customers (full_name, id_type, id_number, phone, email, emergency_name, emergency_phone, license_expiry, faculty,
                                      ic_file, license_file, created_by)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$r['full_name'], $r['id_type'], $r['id_number'], $r['phone'], $r['email'] ?: null, $r['emergency_name'] ?: null,
                 $r['emergency_phone'] ?: null, $r['license_expiry'], $r['faculty'] ?: null, $r['ic_file'], $r['license_file'], $userId]);
            $customerId = (int) db()->lastInsertId();
        }
    }
    // Newer documents and a missing email from the request go onto the customer record.
    // New copies of the documents have not been checked, so the verification is cleared.
    q('UPDATE customers SET ic_file = COALESCE(?, ic_file), license_file = COALESCE(?, license_file),
                            email = COALESCE(NULLIF(email, \'\'), ?)
        WHERE id = ?', [$r['ic_file'], $r['license_file'], $r['email'] ?: null, $customerId]);
    if ($r['ic_file'] || $r['license_file']) {
        q('UPDATE customers SET docs_verified_at = NULL, docs_verified_by = NULL WHERE id = ?', [$customerId]);
    }
    // A newer licence expiry from the request replaces an older one.
    q('UPDATE customers SET license_expiry = ? WHERE id = ? AND license_expiry < ?', [$r['license_expiry'], $customerId, $r['license_expiry']]);

    $ask = [
        'customer_id' => $customerId, 'car_id' => $carId, 'pickup_at' => $r['pickup_at'], 'hours' => (int) $r['duration_hours'],
        'promo_code' => (string) $r['promo_code'], 'booking_id' => 0, 'strict_gap' => $userId === null, 'price_group_id' => $priceGroup,
        'pickup_place' => (string) ($r['pickup_place'] ?? ''), 'return_place' => (string) ($r['return_place'] ?? ''),
    ];
    $quote = build_quote($ask);
    if ($quote['errors']) {
        // A promo that no longer applies should not block an approval: book without it (staff are told the price changed).
        // A customer booking directly gets the error instead, so they never pay more than the price they saw.
        if ($userId !== null && $r['promo_code'] && count(array_filter($quote['errors'], fn($e) => stripos($e, 'promo') !== false)) === count($quote['errors'])) {
            $quote = build_quote(['promo_code' => ''] + $ask);
        }
        if ($quote['errors']) {
            return [null, implode(' ', $quote['errors'])];
        }
    }
    q('INSERT INTO bookings (customer_id, car_id, pickup_at, duration_hours, return_at, base_price, surcharge, price_breakdown, km_allowance,
                             promotion_id, discount, final_price, price_group_id, fee_rates, pickup_place, return_place, created_by, source, needs_review, terms_version_id, terms_accepted_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'online\', ?, ?, ?)',
        [$customerId, $carId, $r['pickup_at'], (int) $r['duration_hours'], $quote['return_at'], $quote['base_price'], $quote['surcharge'],
         $quote['breakdown'], $quote['km_allowance'], $quote['promotion']['id'] ?? null, $quote['discount'], $quote['final_price'],
         $quote['price_group_id'], $quote['fee_rates'], $quote['pickup_place'], $quote['return_place'], $userId, $needsReview ? 1 : 0, $r['terms_version_id'], $r['terms_accepted_at']]);
    $bookingId = (int) db()->lastInsertId();
    q('UPDATE booking_requests SET customer_id = ?, booking_id = ?, car_id = ? WHERE id = ?', [$customerId, $bookingId, $carId, $r['id']]);
    return [$bookingId, null];
}

/** New secret for a guest's booking link: 12 characters, about 10^18 possibilities, so it can't be guessed. */
function request_token(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < 12; $i++) {
        $out .= $alphabet[random_int(0, 31)];
    }
    return $out;
}

/** Request row by its secret token. */
function request_by_token(string $token): ?array
{
    if (!preg_match('~^(?:' . ROUTE_TOKEN . ')$~', $token)) {
        return null;
    }
    // Once there is a booking, its car and times count (staff may have changed them since the request).
    $r = q('SELECT r.*, car.nickname, car.plate_no, car.model, b.status AS booking_status, b.payment_status, b.final_price, b.paid_amount, b.deposit_held,
                   COALESCE(b.car_id, r.car_id) AS car_id, COALESCE(b.pickup_at, r.pickup_at) AS pickup_at,
                   COALESCE(b.return_at, r.return_at) AS return_at, COALESCE(b.duration_hours, r.duration_hours) AS duration_hours,
                   COALESCE(b.pickup_place, r.pickup_place) AS pickup_place, COALESCE(b.return_place, r.return_place) AS return_place
              FROM booking_requests r LEFT JOIN bookings b ON b.id = r.booking_id JOIN cars car ON car.id = COALESCE(b.car_id, r.car_id)
             WHERE r.token = ?', [$token])->fetch();
    return $r ?: null;
}

/** SQL: online requests that need staff action – waiting for approval, or a payment proof to check. */
function online_action_where(string $alias = 'r'): string
{
    return "($alias.status = 'pending' OR ($alias.status = 'approved' AND $alias.proof_file IS NOT NULL
             AND EXISTS (SELECT 1 FROM bookings pb WHERE pb.id = $alias.booking_id AND pb.payment_status = 'unpaid' AND pb.paid_amount = 0 AND pb.status <> 'cancelled')))";
}

/** Number of online requests that need staff action (for the menu badge). */
function online_waiting_count(): int
{
    static $n = null;
    if ($n === null) {
        try {
            $n = (int) q('SELECT COUNT(*) FROM booking_requests r WHERE ' . online_action_where())->fetchColumn()
               + (int) q("SELECT COUNT(*) FROM booking_extensions WHERE status = 'pending'")->fetchColumn()
               + (int) q("SELECT COUNT(*) FROM account_claims WHERE status = 'pending'")->fetchColumn();
        } catch (Throwable $ex) {
            $n = 0;
        }
    }
    return $n;
}

/** Telegram alert for a new request or an uploaded proof. */
function online_alert(string $type, array $r, string $headline): void
{
    $car = q('SELECT nickname FROM cars WHERE id = ?', [$r['car_id']])->fetchColumn();
    telegram_alert($type, 'r' . $r['id'], $headline . "\n"
        . tg($r['full_name']) . ', ' . tg($r['phone']) . "\n"
        . tg((string) $car) . ', ' . tg(format_range($r['pickup_at'], $r['return_at'])) . ' (' . (int) $r['duration_hours'] . 'h), ' . tg(money($r['quoted_price']))
        . (!empty($r['pickup_place']) ? "\n📍 " . tg($r['pickup_place'] . ' → ' . ($r['return_place'] ?: $r['pickup_place'])) : '')
        . ($r['review_notes'] ? "\n⚠️ " . tg($r['review_notes']) : '')
        . "\n" . '<a href="' . tg(app_link('bookings/request.php?id=' . $r['id'])) . '">Open request</a>');
}

/** One sentence for the customer about where their booking stands. */
function request_status_text(array $r): string
{
    $paid  = ($r['payment_status'] ?? '') === 'paid';
    $proof = !empty($r['proof_file']);
    $part = !$paid && (float) ($r['paid_amount'] ?? 0) > 0;
    $payNote = $paid ? '' : ($part ? ' We received ' . money($r['paid_amount']) . '. You pay the rest when you return the car.' : ($proof ? ' We received your payment proof and will check it.' : ' You pay when you return the car.'));
    switch ($r['status']) {
        case 'pending':
            return 'We will confirm your booking shortly.' . $payNote;
        case 'approved':
            if (($r['booking_status'] ?? '') === 'cancelled') {
                return 'This booking was cancelled.';
            }
            if (($r['booking_status'] ?? '') === 'ongoing') {
                return 'Enjoy your trip. Please return the car by ' . format_dt_short($r['return_at']) . '.' . $payNote;
            }
            if (($r['booking_status'] ?? '') === 'completed') {
                return 'Thank you for renting with us.';
            }
            return $paid ? 'Your booking is confirmed and paid. See you at pickup.' : 'Your booking is confirmed.' . $payNote;
        case 'rejected':
            return 'Sorry, we could not accept this booking' . ($r['reject_reason'] ? ': ' . $r['reject_reason'] : '.');
        case 'cancelled':
            return 'This booking was cancelled.';
    }
    return '';
}

/** Flash messages on public and customer pages (staff pages show them in the header). */
function public_flashes(): string
{
    $html = '';
    foreach (take_flashes() as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="' . ($f['type'] === 'danger' ? 'alert' : 'status') . '">'
            . e($f['message']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    return $html;
}

/**
 * Find a returning customer by phone + the last 4 characters of their IC/passport (no account needed).
 * Returns [customer row, null] or [null, error message]. Wrong tries are limited: 3 per phone and
 * 5 per connection in 15 minutes, shared by the booking page and account sign-up.
 */
function returning_customer_lookup(string $phone, string $last4): array
{
    $last4 = strtoupper(preg_replace('/\s+/', '', $last4));
    $key = phone_key($phone);
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $since = date('Y-m-d H:i:s', strtotime('-15 minutes'));
    $failsIp = (int) q("SELECT COUNT(*) FROM activity_log WHERE action = 'online.lookup_failed' AND ip = ? AND created_at > ?", [$ip, $since])->fetchColumn();
    $failsPhone = $key === '' ? 0 : (int) q("SELECT COUNT(*) FROM activity_log WHERE action = 'online.lookup_failed' AND username = ? AND created_at > ?", [$key, $since])->fetchColumn();
    if ($failsIp >= 5 || $failsPhone >= 3) {
        return [null, 'Too many tries. Please fill in the form below, or try again in 15 minutes.'];
    }
    if ($key === '' || !preg_match('/^[A-Z0-9]{4}$/', $last4)) {
        return [null, 'Enter your phone number and the last 4 characters of your IC/passport number.'];
    }
    foreach (q('SELECT * FROM customers WHERE RIGHT(id_number, 4) = ? ORDER BY id DESC', [$last4])->fetchAll() as $c) {
        if (phone_key($c['phone']) === $key) {
            return [$c, null];
        }
    }
    log_activity('online.lookup_failed', 'No match for a returning-customer lookup', null, null, null, $key);
    sleep(1);
    return [null, 'We couldn\'t find a booking with that phone number and IC/passport. Check both, or fill in the form below.'];
}

/** Progress bar: $labels in order, $current = index of the step in progress (count = all done). */
function progress_steps(array $labels, int $current, string $aria = 'Progress'): string
{
    $html = '<div class="steps mb-3" role="list" aria-label="' . e($aria) . '">';
    foreach (array_values($labels) as $i => $label) {
        $cls = $i < $current ? 'done' : ($i === $current ? 'now' : '');
        $html .= '<div class="step ' . $cls . '" role="listitem"' . ($i === $current ? ' aria-current="step"' : '') . '><div class="bar"></div><div class="label">' . e($label) . '</div></div>';
    }
    return $html . '</div>';
}

/** Booking page steps: 1 when, 2 car, 3 details. */
function booking_steps(int $step): string
{
    return progress_steps(['Time', 'Car', 'Details'], $step - 1, 'Booking steps');
}

/** Where a booking stands for the customer: requested, confirmed, car out, returned. Null when cancelled/declined. */
function trip_progress(string $requestStatus, ?string $bookingStatus): ?string
{
    if (in_array($requestStatus, ['rejected', 'cancelled'], true) || in_array($bookingStatus, ['cancelled', 'no_show'], true)) {
        return null;
    }
    $at = match (true) {
        $bookingStatus === 'completed' => 4,
        $bookingStatus === 'ongoing'   => 2,
        $bookingStatus === 'confirmed' || $requestStatus === 'approved' => 1,
        default => 0,
    };
    return progress_steps(['Requested', 'Confirmed', 'Car out', 'Returned'], $at, 'Booking progress');
}

/**
 * The booking's reference for customers (8 letters/digits, e.g. K7Q2M9AB): used in their links,
 * pages and messages instead of the running booking number. Made the first time it's needed.
 */
function booking_code(int|array $booking): string
{
    $id = is_array($booking) ? (int) $booking['id'] : $booking;
    $code = is_array($booking) && !empty($booking['ref_code']) ? $booking['ref_code']
          : q('SELECT ref_code FROM bookings WHERE id = ?', [$id])->fetchColumn();
    if ($code) {
        return $code;
    }
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($try = 0; $try < 10; $try++) {
        $new = '';
        for ($i = 0; $i < 8; $i++) {
            $new .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        try {
            if (q('UPDATE bookings SET ref_code = ? WHERE id = ? AND ref_code IS NULL', [$new, $id])->rowCount()) {
                return $new;
            }
            return (string) q('SELECT ref_code FROM bookings WHERE id = ?', [$id])->fetchColumn(); // made meanwhile
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex; // only a duplicate code is retried
            }
        }
    }
    throw new RuntimeException('Could not make a booking reference.');
}

/** Booking id for a customer's reference (only their own bookings), or null. */
function booking_id_by_code(string $code, int $customerId): ?int
{
    if (!preg_match('/^' . ROUTE_CODE . '$/', $code)) {
        return null;
    }
    $id = q('SELECT id FROM bookings WHERE ref_code = ? AND customer_id = ?', [$code, $customerId])->fetchColumn();
    return $id ? (int) $id : null;
}
