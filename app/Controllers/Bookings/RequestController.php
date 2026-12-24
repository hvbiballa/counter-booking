<?php

namespace App\Controllers\Bookings;

use App\Repositories\BookingRepository;
use App\Repositories\BookingRequestRepository;
use App\Repositories\CarRepository;
use App\Repositories\CustomerRepository;
use RuntimeException;

/**
 * One online booking: check the customer and documents, then approve or decline.
 * Payment is not needed to confirm; a customer's QR payment proof is recorded from here when it arrives.
 */
final class RequestController
{
    public function __invoke(): void
    {
        $user = require_login();

        $id = (int) get('id');
        $r  = BookingRequestRepository::findWithBooking($id);
        if (!$r) {
            abort(404, 'Online booking not found.');
        }
        [$matched, $match] = $r['customer_id']
            ? [CustomerRepository::find($r['customer_id']) ?: null, 'match']
            : online_match_customer($r['id_number'], $r['phone']);
        $onFile = $match === 'mismatch' ? CustomerRepository::findByIdNumber($r['id_number']) : null;
        $errors = [];

        if (is_post()) {
            $action = post('action');
            if ($action === 'approve' && $r['status'] === 'pending') {
                $carId = (int) post('car_id') ?: (int) $r['car_id'];
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    $lock = BookingRequestRepository::lockStatus($id);
                    if ($lock !== 'pending') {
                        throw new RuntimeException('This request was already handled.');
                    }
                    // The matched customer, if any (a mismatch links to the record on file only because staff approved it).
                    $r['customer_id'] = $matched ? (int) $matched['id'] : null;
                    // Documents not verified yet: staff must check the originals at hand-over.
                    $verifiedNow = $matched && customer_verified($matched) && !$r['ic_file'] && !$r['license_file'];
                    if (locations_on()) {
                        $r['pickup_place'] = post_place('pickup_place') ?: $r['pickup_place'];
                        $r['return_place'] = post_place('return_place') ?: $r['return_place'];
                    }
                    // Another car with other prices: staff choose which price counts.
                    $asked = (int) CarRepository::find($r['car_id'])['price_group_id'];
                    $given = (int) (CarRepository::find($carId)['price_group_id'] ?? $asked);
                    if ($asked !== $given && !in_array(post('car_price'), ['old', 'new'], true)) {
                        throw new RuntimeException('This car has other prices. Choose which price to use.');
                    }
                    [$bookingId, $err] = online_make_booking($r, $carId, (int) $user['id'], !$verifiedNow, $asked !== $given && post('car_price') === 'old' ? $asked : null);
                    if ($err) {
                        throw new RuntimeException($err);
                    }
                    BookingRequestRepository::approve($user['id'], now(), $id);
                    $pdo->commit();
                    log_activity('online.approve', 'Approved online booking #' . $bookingId . ' (' . $r['full_name'] . ')', 'booking', $bookingId);
                    email_booking('confirmed', $bookingId);
                    $done = BookingRepository::carAndTimes($bookingId);
                    $price = (float) BookingRepository::findForPayment($bookingId)['final_price'];
                    if (abs($price - (float) $r['quoted_price']) >= 0.01) {
                        flash('warning', 'The price is now ' . money($price) . ', but the customer saw ' . money($r['quoted_price']) . ' (promo code no longer valid, or prices changed). Tell them before the pickup.');
                    }
                    if ($late = car_overdue_booking((int) $done['car_id'])) {
                        flash('warning', 'This car is not back yet from booking #' . $late['id'] . ' (' . $late['full_name'] . ', due ' . format_dt_short($late['return_at']) . ').');
                    }
                    foreach (gap_warnings((int) $done['car_id'], $done['pickup_at'], $done['return_at'], (int) $bookingId) as $w) {
                        flash('warning', $w);
                    }
                    foreach (place_warnings(BookingRepository::findFull($bookingId)) as $w) {
                        flash('warning', $w);
                    }
                    flash('success', 'Approved. Booking #' . $bookingId . ' created.' . ($r['proof_file'] ? ' The customer uploaded a payment screenshot: record the payment once you see it in the account.' : ''));
                    redirect('bookings/view.php?id=' . $bookingId);
                } catch (RuntimeException $ex) {
                    $pdo->rollBack();
                    $errors[] = $ex->getMessage();
                }
            } elseif ($action === 'reject' && $r['status'] === 'pending') {
                $reason = trim(post('reason'));
                if ($reason === '') {
                    $errors[] = 'Give the customer a short reason, e.g. "No cars free at that time".';
                } else {
                    db()->beginTransaction();
                    BookingRequestRepository::reject(mb_substr($reason, 0, 255), $user['id'], now(), $id);
                    if ($r['booking_id']) {
                        BookingRepository::cancelUnpaid($r['booking_id']);
                    }
                    db()->commit();
                    log_activity('online.reject', 'Declined online booking from ' . $r['full_name'] . ': ' . $reason, $r['booking_id'] ? 'booking' : null, $r['booking_id'] ? (int) $r['booking_id'] : null);
                    if (valid_email($r['email'])) {
                        email_customer($r['email'], 'request_rejected', 'r' . $id, 'About your booking request',
                            'Hi ' . first_name($r['full_name']) . ",\n\nSorry, we could not accept your booking of " . $r['nickname'] . ' for '
                            . format_range($r['pickup_at'], $r['return_at']) . ".\nReason: $reason\n\nYou are welcome to book another time.");
                    }
                    flash('success', 'Declined.' . ($r['proof_file'] ? ' The customer had uploaded a payment screenshot: refund them if money was received.' : ''));
                    redirect('bookings/requests.php');
                }
            }
        }

        $returnLate = $r['license_expiry'] < substr($r['return_at'], 0, 10);
        $freeCars = $r['status'] === 'pending' && strtotime($r['pickup_at']) > time() - 3600 ? online_free_cars($r['pickup_at'], $r['return_at'], true) : [];
        $groupOf = array_map('intval', array_column($freeCars, 'price_group_id', 'id'));
        $askedGroup = (int) CarRepository::find($r['car_id'])['price_group_id'];
        $groupPrice = [];
        foreach (array_unique(array_merge($groupOf, [$askedGroup])) as $g) { // before any promo code
            $p = (float) calculate_price((int) $r['duration_hours'], price_tiers($g))['price'];
            $groupPrice[$g] = $p + round($p * weekday_surcharge_pct($r['pickup_at']) / 100, 2);
        }
        $closeCars = $freeCars && rental_gap_minutes() ? busy_car_ids($r['pickup_at'], $r['return_at'], 0, rental_gap_minutes()) : []; // free, but inside the gap
        $overdue  = overdue_cars();
        $lateCar  = $r['status'] === 'pending' ? ($overdue[(int) $r['car_id']] ?? null) : null;
        $carFree  = in_array((int) $r['car_id'], array_map(fn($c) => (int) $c['id'], $freeCars), true);
        $docs = [
            'IC / passport'   => $r['ic_file'] ?: ($matched['ic_file'] ?? null),
            'Driving licence' => $r['license_file'] ?: ($matched['license_file'] ?? null),
        ];
        $wa = whatsapp_message_link($r['phone'], 'Hi ' . first_name($r['full_name']) . ', this is ' . business_name() . ' about your booking of ' . $r['nickname'] . ' on ' . format_dt_short($r['pickup_at']) . '.');

        $title = 'Online booking';
        view('bookings/request', get_defined_vars());
    }
}
