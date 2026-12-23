<?php

namespace App\Controllers\My;

use App\Repositories\BookingRepository;
use App\Repositories\BookingRequestRepository;
use App\Repositories\ExtensionRepository;

use UploadError;

/**
 * One of the customer's bookings: details, price and payments, extra charges, and actions:
 * cancel (before pickup, if unpaid), pay early by DuitNow QR (online bookings), ask for more time (ongoing).
 */
final class BookingController
{
    public function __invoke(): void
    {
        $publicPage = true;
        $me = require_customer();
        // Opened by the booking's reference (/my/bookings/K7Q2M9AB). An old link with the number is moved to the reference.
        if (get('id') !== '' && get('code') === '') {
            $own = BookingRepository::ownedId((int) get('id'), $me['id']);
            $own ? redirect('my/booking.php?code=' . booking_code((int) $own)) : abort(404, 'Booking not found.');
        }
        $id = booking_id_by_code(get('code'), (int) $me['id']) ?? 0;

        $load = fn() => BookingRepository::findForCustomer($id, $me['id']);
        $b = $load();
        if (!$b) {
            abort(404, 'Booking not found.');
        }
        $code = booking_code($b);
        $self = 'my/booking.php?code=' . $code;
        $req = BookingRequestRepository::latestFullForBooking($id) ?: null;
        $ext = pending_extension($id);
        $errors = [];

        // Money was already received: staff have to give it back, so the customer asks them to cancel.
        $canCancel = $b['status'] === 'confirmed' && $b['payment_status'] === 'unpaid' && (float) $b['paid_amount'] <= 0 && (float) $b['deposit_held'] <= 0 && strtotime($b['pickup_at']) > time();
        $canPay    = $req && setting('duitnow_qr_file') !== '' && $b['payment_status'] === 'unpaid' && in_array($b['status'], ['confirmed', 'ongoing'], true);
        $canExtend = $b['status'] === 'ongoing' && !$ext;

        if (is_post()) {
            $action = post('action');
            if ($action === 'cancel' && $canCancel) {
                db()->beginTransaction();
                $ok = BookingRepository::cancelUnpaid($id);
                if ($ok && $req) {
                    BookingRequestRepository::cancelKeepingHandled(now(), $req['id']);
                }
                db()->commit();
                if ($ok) {
                    log_activity('customer.cancel', $me['full_name'] . ' cancelled booking #' . $id . ' from their account', 'booking', $id, null, 'customer');
                    telegram_alert('online_cancel', 'b' . $id, '❌ <b>Customer cancelled</b> booking #' . $id . "\n" . tg($me['full_name']) . ', '
                        . tg($b['nickname']) . ', ' . tg(format_range($b['pickup_at'], $b['return_at'])));
                    flash('success', 'Booking ' . $code . ' was cancelled.');
                }
                redirect($self);
            } elseif ($action === 'proof' && $canPay) {
                try {
                    $proof = save_upload('proof', 'payments', UPLOAD_TYPES_PROOF);
                    if (!$proof) {
                        $errors[] = 'Choose the payment screenshot or PDF first.';
                    } else {
                        if ($req['proof_file']) {
                            delete_upload($req['proof_file']);
                        }
                        BookingRequestRepository::attachProof($proof, now(), $req['id']);
                        log_activity('online.proof', $me['full_name'] . ' uploaded payment proof for #' . $id, 'booking', $id, null, 'customer');
                        online_alert('proof', array_merge($req, ['proof_file' => $proof, 'review_notes' => null]), '🧾 <b>Payment proof uploaded</b> for booking #' . $id . ' – please check and record it');
                        flash('success', 'Thank you. We received your payment proof and will check it shortly.');
                        redirect($self);
                    }
                } catch (UploadError $ex) {
                    $errors[] = $ex->getMessage();
                }
            } elseif ($action === 'extend' && $canExtend) {
                $hours = to_uint(post('extra_hours'));
                $quote = $hours ? extension_quote($b, $hours) : ['error' => 'Choose how many more hours you need.'];
                if ($quote['error']) {
                    $errors[] = $quote['error'];
                } else {
                    ExtensionRepository::insert($id, $me['id'], $hours, $b['return_at'], $quote['new_return'], $quote['extra_price'], mb_substr(trim(post('note')), 0, 255) ?: null, now());
                    $xid = (int) db()->lastInsertId();
                    log_activity('extension.request', $me['full_name'] . ' asked for +' . $hours . 'h on booking #' . $id . ' (until ' . format_dt_short($quote['new_return']) . ')', 'booking', $id, null, 'customer');
                    telegram_alert('extension_request', 'x' . $xid, '⏳ <b>More time requested</b>: +' . $hours . 'h on booking #' . $id . "\n"
                        . tg($me['full_name']) . ', ' . tg($b['nickname']) . "\nNew return: " . tg(format_dt_short($quote['new_return'])) . ', +' . tg(money($quote['extra_price']))
                        . "\n" . '<a href="' . tg(app_link('bookings/view.php?id=' . $id)) . '">Open booking</a>');
                    flash('success', 'Request sent. We will confirm it shortly. Until then, please plan to return on time.');
                    redirect($self);
                }
            } elseif ($action === 'extend_cancel' && $ext) {
                ExtensionRepository::cancelPending(now(), $ext['id']);
                log_activity('extension.cancel', $me['full_name'] . ' withdrew the request for more time on #' . $id, 'booking', $id, null, 'customer');
                flash('success', 'Request for more time withdrawn.');
                redirect($self);
            }
        }

        $payments = array_values(array_filter(booking_payments($id), fn($p) => in_array($p['kind'], ['rental', 'refund'], true)));
        $balance = booking_balance($b);
        $charges = booking_charges($id);
        $due     = charges_due($id);
        $history = ExtensionRepository::answeredForBooking($id);
        $wa      = setting('business_whatsapp');
        $qr      = setting('duitnow_qr_file');

        $title = 'Booking ' . $code;
        view('my/booking', get_defined_vars());
    }
}
