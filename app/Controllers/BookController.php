<?php

namespace App\Controllers;

use App\Repositories\BookingRepository;
use App\Repositories\BookingRequestRepository;
use App\Repositories\CarRepository;
use App\Repositories\CustomerRepository;
use RuntimeException;
use Throwable;
use UploadError;

/**
 * Public booking page (no login). Customers pick a time and a car, give their details and
 * documents and accept the terms. They pay when they return the car (or early by DuitNow QR if they want).
 * Verified returning customers are confirmed instantly (Settings); others wait for staff.
 * After booking they get a private status link (book.php?ref=...) to follow, pay and cancel.
 * Nothing here creates an account or needs an email address.
 */
final class BookController
{
    public function __invoke(): void
    {
        $publicPage = true;
        $errors = [];

        /* ===============================================================
         * Status page: book.php?ref=TOKEN
         * =============================================================== */
        if (get('ref') !== '') {
            $r = request_by_token(get('ref'));
            if (!$r) {
                abort(404, 'Booking not found. Check the link you were sent.');
            }
            // Paying early by QR is optional and possible while the booking is active and unpaid.
            $canPay    = setting('duitnow_qr_file') !== '' && in_array($r['status'], ['pending', 'approved'], true)
                       && ($r['payment_status'] ?? 'unpaid') !== 'paid' && in_array($r['booking_status'] ?? 'confirmed', ['confirmed', 'ongoing'], true);
            $canCancel = ($r['status'] === 'pending'
                       || ($r['status'] === 'approved' && $r['booking_status'] === 'confirmed' && $r['payment_status'] === 'unpaid'
                           && (float) $r['paid_amount'] <= 0 && (float) $r['deposit_held'] <= 0))
                       && strtotime($r['pickup_at']) > time();

            if (is_post()) {
                if (post('action') === 'proof' && $canPay) {
                    try {
                        $proof = save_upload('proof', 'payments', UPLOAD_TYPES_PROOF);
                        if (!$proof) {
                            $errors[] = 'Choose the payment screenshot or PDF first.';
                        } else {
                            if ($r['proof_file']) {
                                delete_upload($r['proof_file']);
                            }
                            BookingRequestRepository::attachProof($proof, now(), $r['id']);
                            log_activity('online.proof', 'Customer ' . $r['full_name'] . ' uploaded payment proof' . ($r['booking_id'] ? ' for #' . $r['booking_id'] : ''),
                                $r['booking_id'] ? 'booking' : null, $r['booking_id'] ? (int) $r['booking_id'] : null, null, 'customer');
                            $r['review_notes'] = null;
                            online_alert('proof', $r + ['proof_file' => $proof], '🧾 <b>Payment proof uploaded</b> – please check and confirm');
                            $_SESSION['book_msg'] = 'Thank you. We received your payment proof and will confirm it shortly.';
                            redirect('book.php?ref=' . $r['token']);
                        }
                    } catch (UploadError $ex) {
                        $errors[] = $ex->getMessage();
                    }
                } elseif (post('action') === 'cancel' && $canCancel) {
                    db()->beginTransaction();
                    if ($r['booking_id'] && !BookingRepository::cancelUnpaid($r['booking_id'])) {
                        db()->rollBack(); // paid or handed over a moment ago
                        $_SESSION['book_msg'] = 'This booking can\'t be cancelled online any more. Please message us.';
                        redirect('book.php?ref=' . $r['token']);
                    }
                    BookingRequestRepository::cancel(now(), $r['id']);
                    db()->commit();
                    log_activity('online.cancel', 'Customer ' . $r['full_name'] . ' cancelled their online booking' . ($r['booking_id'] ? ' #' . $r['booking_id'] : ''),
                        $r['booking_id'] ? 'booking' : null, $r['booking_id'] ? (int) $r['booking_id'] : null, null, 'customer');
                    telegram_alert('online_cancel', 'r' . $r['id'], '❌ <b>Customer cancelled</b> an online booking' . "\n" . tg($r['full_name']) . ', '
                        . tg($r['nickname']) . ', ' . tg(format_range($r['pickup_at'], $r['return_at'])));
                    $_SESSION['book_msg'] = 'Your booking was cancelled.';
                    redirect('book.php?ref=' . $r['token']);
                }
            }
            $msg = $_SESSION['book_msg'] ?? null;
            unset($_SESSION['book_msg']);
            $qr = setting('duitnow_qr_file');
            $amount = $r['final_price'] ?? $r['quoted_price'];
            $toPay  = $r['booking_id'] && $r['payment_status'] !== null ? booking_balance($r) : (float) $amount;
            $wa = setting('business_whatsapp');

            $title = 'Your booking';
            view('book-status', get_defined_vars());
            exit;
        }

        /* ===============================================================
         * Booking: choose time → choose car → details
         * =============================================================== */
        if (!online_enabled()) {
            $title = 'Book a car';
            view('book-closed', get_defined_vars());
            exit;
        }

        $hoursRaw  = get('hours');
        $pickup    = trip_pickup_from_get();
        $hours     = to_uint($hoursRaw);
        $checked   = isset($_GET['hours']) && (isset($_GET['date']) || isset($_GET['pickup']));
        $windowErr = $checked ? online_window_error($pickup, $hours) : null;
        $returnAt  = ($pickup && $hours) ? add_hours($pickup, $hours) : null;
        $carId     = (int) get('car');
        $qrReady   = setting('duitnow_qr_file') !== '';

        // Price of a car for this time (before any promo code).
        $priceOf = function (int $group) use ($hours, $pickup): array {
            $p = calculate_price($hours, price_tiers($group));
            $pct = weekday_surcharge_pct($pickup);
            $sur = round((float) $p['price'] * $pct / 100, 2);
            return ['base' => (float) $p['price'], 'surcharge' => $sur, 'pct' => $pct, 'total' => (float) $p['price'] + $sur,
                    'breakdown' => $p['breakdown'], 'km' => $p['km_allowance']];
        };
        $places   = locations_on();
        $price    = null; // the chosen car's price, or the price of any car when they all cost the same
        $freeCars = [];
        $car      = null;
        if ($checked && !$windowErr) {
            try {
                $price = prices_differ() ? null : $priceOf(price_groups_in_use()[0]);
                foreach (online_free_cars($pickup, $returnAt) as $c) {
                    $c['price']    = $priceOf((int) $c['price_group_id']);
                    $c['place_at'] = $places ? car_place_at((int) $c['id'], $pickup) : ''; // customers collect the car where it is
                    $freeCars[] = $c;
                    if ((int) $c['id'] === $carId) {
                        $car = $c;
                        $price = $c['price'];
                    }
                }
            } catch (Throwable $ex) {
                $windowErr = 'Online booking is not available right now. Please contact us.';
                $freeCars = [];
                $car = null;
            }
        }

        // Details form
        $form = ['full_name' => '', 'id_type' => 'ic', 'id_number' => '', 'phone' => '', 'email' => '', 'license_expiry' => '',
                 'faculty' => '', 'emergency_name' => '', 'emergency_phone' => '', 'promo_code' => '', 'pay_method' => 'counter',
                 'return_place' => $car && $places ? (place_listed($car['place_at'])['name'] ?? place_default()) : ''];

        $me = current_customer(); // logged in to a customer account: details come from the account

        // Returning guest (no account): phone + last 4 digits of the IC/passport fill in their details from
        // their customer record, and their documents on file are reused. Kept in the session for 30 minutes.
        $lookupErr = null;
        $lookupPhone = '';
        if (!$me && is_post() && post('action') === 'lookup') {
            $lookupPhone = trim(post('lookup_phone'));
            [$found, $lookupErr] = returning_customer_lookup($lookupPhone, post('lookup_last4'));
            if ($found) {
                $_SESSION['guest_lookup'] = ['id' => (int) $found['id'], 'at' => time()];
                log_activity('online.lookup', 'Returning guest filled in their details (' . $found['full_name'] . ')', 'customer', (int) $found['id'], null, 'customer');
                redirect(trip_url($pickup, $hours, $carId) . '#details');
            }
        }
        if (is_post() && post('action') === 'forget_lookup') {
            unset($_SESSION['guest_lookup']);
            redirect(trip_url($pickup, $hours, $carId) . '#details');
        }
        $lookup = null;
        if (!$me && !empty($_SESSION['guest_lookup']) && $_SESSION['guest_lookup']['at'] > time() - 1800) {
            $lookup = CustomerRepository::find($_SESSION['guest_lookup']['id']) ?: null;
        }
        $who = $me ?: $lookup; // whose saved details this booking uses (account, or a looked-up guest)

        $fe  = []; // field => message, shown under the field
        $bad = function (string $field, string $msg) use (&$errors, &$fe): void {
            $errors[] = $msg;
            $fe[$field] = $msg;
        };

        if (is_post() && $car && $price && post('action') === '') {
            foreach (array_keys($form) as $k) {
                $form[$k] = trim(post($k));
            }
            if ($who) {
                foreach (['full_name', 'id_type', 'id_number', 'phone', 'email', 'license_expiry', 'faculty', 'emergency_name', 'emergency_phone'] as $k) {
                    $form[$k] = (string) ($who[$k] ?? '');
                }
            }
            $form['id_type']   = $form['id_type'] === 'passport' ? 'passport' : 'ic';
            $form['id_number'] = strtoupper(preg_replace('/[\s-]+/', '', $form['id_number']));
            $form['pay_method'] = ($form['pay_method'] === 'qr' && $qrReady) ? 'qr' : 'counter';
            $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

            if (post('website') !== '') { // honeypot: people never fill this hidden field
                abort(400, 'Something went wrong. Please try again.');
            }
            if ((int) BookingRequestRepository::countFromIpSince($ip, date('Y-m-d H:i:s', strtotime('-1 hour'))) >= 5) {
                $errors[] = 'Too many bookings from this connection. Please try again later or contact us.';
            }
            if ($form['full_name'] === '' || mb_strlen($form['full_name']) > 150) {
                $bad('full_name', 'Enter your full name as on your IC/passport.');
            }
            if ($form['id_type'] === 'ic' && !preg_match('/^\d{12}$/', $form['id_number'])) {
                $bad('id_number', 'IC number must be 12 digits, e.g. 990101015555.');
            } elseif ($form['id_type'] === 'passport' && !preg_match('/^[A-Z0-9]{5,20}$/', $form['id_number'])) {
                $bad('id_number', 'Enter a valid passport number (letters and numbers).');
            }
            if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $form['phone'])) {
                $bad('phone', 'Enter a valid phone number, e.g. 012-345 6789.');
            }
            if ($form['email'] !== '' && !valid_email($form['email'])) {
                $bad('email', 'Enter a valid email address, or leave it empty.');
            }
            $expiry = parse_date($form['license_expiry']);
            if (!$expiry) {
                $bad('license_expiry', 'Enter your driving licence expiry date.');
            }
            if ($form['emergency_phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $form['emergency_phone'])) {
                $bad('emergency_phone', 'Enter a valid phone number, or leave it empty.');
            }
            if ($places && !place_listed($form['return_place'])) { // only places from the list
                $bad('return_place', 'Choose where you will return the car.');
            }
            if (!isset($_POST['accept_terms'])) {
                $bad('accept_terms', 'Please read and accept the terms of use.');
            }
            if ((int) BookingRequestRepository::countPendingForIdNumber($form['id_number']) >= 2) {
                $errors[] = 'You already have bookings waiting for confirmation. Please wait for them, or contact us.';
            }

            [$customer, $match] = $who ? [$who, 'match']
                : ($form['id_number'] !== '' ? online_match_customer($form['id_number'], $form['phone']) : [null, 'new']);
            $needDocs = !$customer || !$customer['ic_file'] || !$customer['license_file'];

            // Promo code (checked again by staff/when the booking is made)
            $promo = null;
            if ($form['promo_code'] !== '') {
                $promo = find_promo($form['promo_code']);
                $perr = !$promo ? 'Promo code not found.' : promo_error($promo, $customer ? (int) $customer['id'] : null, substr($pickup, 0, 10));
                if ($perr) {
                    $bad('promo_code', $perr);
                    $promo = null;
                }
            }

            $files = [];
            if (!$errors) {
                try {
                    $files['ic_file']      = save_upload('ic_file', 'customers', UPLOAD_TYPES_PROOF);
                    $files['license_file'] = save_upload('license_file', 'customers', UPLOAD_TYPES_PROOF);
                    if ($needDocs && !$files['ic_file']) {
                        $bad('ic_file', 'Add a photo of your IC/passport.');
                    }
                    if ($needDocs && !$files['license_file']) {
                        $bad('license_file', 'Add a photo of your driving licence.');
                    }
                    if (!$errors && $form['pay_method'] === 'qr') {
                        $files['proof_file'] = save_upload('proof', 'payments', UPLOAD_TYPES_PROOF);
                    }
                } catch (UploadError $ex) {
                    $errors[] = $ex->getMessage();
                }
                if ($errors) {
                    foreach ($files as $f) {
                        delete_upload($f);
                    }
                }
            }

            if (!$errors) {
                $total = $price['total'];
                if ($promo) {
                    $total -= (float) promo_discount($promo, number_format($total, 2, '.', ''));
                }
                $terms = terms_current();
                $req = [
                    'token' => request_token(), 'customer_id' => $customer ? (int) $customer['id'] : null,
                    'full_name' => $form['full_name'], 'id_type' => $form['id_type'], 'id_number' => $form['id_number'], 'phone' => $form['phone'],
                    'email' => $form['email'] ?: null, 'license_expiry' => $expiry, 'faculty' => $form['faculty'] ?: null,
                    'emergency_name' => $form['emergency_name'] ?: null, 'emergency_phone' => $form['emergency_phone'] ?: null,
                    'ic_file' => $files['ic_file'] ?? null, 'license_file' => $files['license_file'] ?? null,
                    'car_id' => (int) $car['id'], 'pickup_at' => $pickup, 'duration_hours' => $hours, 'return_at' => $returnAt,
                    'pickup_place' => $places ? $car['place_at'] : null, 'return_place' => $places ? place_listed($form['return_place'])['name'] : null,
                    'promo_code' => $promo ? $promo['code'] : null, 'quoted_price' => number_format($total, 2, '.', ''),
                    'pay_method' => $form['pay_method'], 'via_account' => $me ? 1 : 0, 'proof_file' => $files['proof_file'] ?? null,
                    'proof_at' => !empty($files['proof_file']) ? now() : null,
                    'terms_version_id' => (int) $terms['id'], 'terms_accepted_at' => now(), 'ip' => $ip, 'created_at' => now(),
                ];
                $newDocs = !empty($files['ic_file']) || !empty($files['license_file']);

                $pdo = db();
                $pdo->beginTransaction();
                try {
                    // Lock the car, then the customer, before anything is read: two bookings sent at the same moment are
                    // decided one after the other, so the second one sees the first (always car first, like the staff form).
                    CarRepository::lock((int) $car['id']);
                    lock_promo((string) $req['promo_code']);
                    if ($customer) {
                        $customer = CustomerRepository::findForUpdate((int) $customer['id']) ?: null;
                        if (!$customer) {
                            throw new RuntimeException('Your details have changed.');
                        }
                    }
                    $notes = online_review_notes($req, $customer, $match);
                    if ($newDocs && customer_verified($customer)) {
                        $notes[] = 'Sent new IC/licence photos (check them; verification is reset on approval)';
                    }
                    if (!$me && $customer && $customer['password_hash']) {
                        $notes[] = 'Booked as a guest, but has an online account';
                    }
                    if ($lookup) {
                        $notes[] = 'Returning guest: details filled in with phone + last 4 of IC';
                    }
                    $req['review_notes'] = $notes ? mb_substr(implode('; ', $notes), 0, 255) : null;

                    // Confirm straight away? Only a verified customer in good standing (see online_auto_confirm).
                    $auto = online_auto_confirm($req, $customer, $match, $newDocs, $me !== null);
                    $req['status']     = $auto ? 'approved' : 'pending';
                    $req['handled_at'] = $auto ? now() : null;

                    $cols = array_keys($req);
                    BookingRequestRepository::insert($cols, array_values($req));
                    $req['id'] = (int) $pdo->lastInsertId();
                    $bookingId = null;
                    if ($auto) {
                        // Re-check the car inside the transaction, then create the confirmed booking.
                        // The documents are already verified, so no check is needed at hand-over.
                        [$bookingId, $err] = online_make_booking($req, (int) $car['id'], null, false);
                        if ($err) {
                            throw new RuntimeException($err);
                        }
                    } elseif (in_array((int) $car['id'], busy_car_ids($pickup, $returnAt, 0, rental_gap_minutes(), true), true)) {
                        throw new RuntimeException('This car was just booked by someone else.');
                    }
                    $pdo->commit();
                } catch (Throwable $ex) {
                    $pdo->rollBack();
                    foreach ($files as $f) {
                        delete_upload($f);
                    }
                    $errors[] = $ex instanceof RuntimeException ? $ex->getMessage() . (stripos($ex->getMessage(), 'promo') === false ? ' Please choose another car or time.' : '') : 'Something went wrong. Please try again.';
                    if (!($ex instanceof RuntimeException)) {
                        error_log('Online booking failed: ' . $ex->getMessage());
                    }
                }

                if (!$errors) {
                    log_activity('online.request', 'Online ' . ($auto ? 'booking #' . $bookingId . ' confirmed automatically (verified customer)' : 'booking request') . ' from ' . $req['full_name']
                        . ', ' . $car['nickname'] . ', ' . format_dt_short($pickup) . ', ' . $hours . 'h, ' . money($req['quoted_price']),
                        $bookingId ? 'booking' : null, $bookingId, null, 'customer');
                    $reqRow = $req + ['booking_id' => $bookingId];
                    $payNote = $req['proof_file'] ? ' – paid early by QR, check the proof' : '';
                    online_alert('online_new', $reqRow, $auto
                        ? '✅ <b>Online booking #' . $bookingId . ' confirmed automatically</b> (verified customer)' . $payNote
                        : '🌐 <b>New online booking request</b> – please approve' . $payNote);
                    if ($auto) {
                        email_booking('confirmed', $bookingId);
                    } elseif ($req['email']) {
                        email_customer($req['email'], 'request_received', 'r' . $req['id'], 'We received your booking request',
                            'Hi ' . first_name($req['full_name']) . ",\n\nThank you. We received your booking request and will confirm it soon. You pay when you return the car."
                            . "\n\n" . $car['nickname'] . ', ' . format_range($pickup, $returnAt) . ($places ? "\nPickup at: " . place_public($req['pickup_place']) . "\nReturn to: " . $req['return_place'] : '') . "\n\nCheck your booking any time:\n" . app_link($me ? 'my/index.php' : 'book.php?ref=' . $req['token']));
                    }
                    unset($_SESSION['guest_lookup']);
                    if ($me) {
                        flash('success', $auto ? 'Booked! Booking ' . booking_code((int) $bookingId) . ' is confirmed. You pay when you return the car.'
                                               : 'Thank you. We received your booking and will confirm it shortly.');
                        redirect($auto ? 'my/booking.php?code=' . booking_code((int) $bookingId) : 'my/index.php');
                    }
                    redirect('book.php?ref=' . $req['token']);
                }
            }
        }

        $title = 'Book a car';
        $step  = !$checked || $windowErr ? 1 : (!$car ? 2 : 3);
        $loginNext = $car ? url('my/login.php?next=' . rawurlencode(trip_url($pickup, $hours, (int) $car['id']))) : url('my/login.php');
        $showEmergency = $form['emergency_name'] !== '' || $form['emergency_phone'] !== '' || isset($fe['emergency_phone']);
        $description = 'Book a car with ' . business_name() . ': choose a time, choose a car, and pay when you return it.';
        $indexable = '/book';
        view('book', get_defined_vars());
    }
}
