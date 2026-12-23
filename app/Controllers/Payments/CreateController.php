<?php

namespace App\Controllers\Payments;

use App\Repositories\BookingRepository;
use App\Repositories\BookingRequestRepository;
use RuntimeException;
use UploadError;

/**
 * Record money received for a booking: the rental price (all of it or a part), or a security deposit (?for=deposit).
 */
final class CreateController
{
    public function __invoke(): void
    {
        $user = require_login();

        $bookingId = (int) get('booking_id');
        $kind = get('for') === 'deposit' ? 'deposit' : 'rental';
        $b = BookingRepository::findForPayment($bookingId);
        if (!$b) {
            abort(404, 'Booking not found.');
        }
        $back = 'bookings/view.php?id=' . $bookingId;
        if ($b['status'] === 'cancelled') {
            flash('danger', 'Cancelled bookings cannot be paid.');
            redirect($back);
        }
        if ($kind === 'rental' && $b['payment_status'] === 'paid') {
            flash('info', 'This booking is already paid.');
            redirect($back);
        }
        if ($kind === 'deposit' && !in_array($b['status'], ['confirmed', 'ongoing'], true)) {
            flash('danger', 'A deposit can only be taken before or during the rental.');
            redirect($back);
        }
        $balance = booking_balance($b);

        // Online booking: the customer may already have uploaded a DuitNow payment screenshot.
        $onlineReq = $kind === 'rental' && (float) $b['paid_amount'] <= 0 ? (BookingRequestRepository::latestProofForBooking($bookingId) ?: null) : null;
        $customerProof = $onlineReq['proof_file'] ?? null;

        $errors = [];
        $form   = ['method' => $customerProof ? 'duitnow' : 'cash', 'paid_at' => date('Y-m-d\TH:i'), 'note' => '',
                   'amount' => $kind === 'rental' ? number_format($balance, 2, '.', '') : ''];

        if (is_post()) {
            foreach (['method', 'paid_at', 'note'] as $k) {
                $form[$k] = post($k);
            }
            // A form that was open during the update has no amount field: it means the full balance.
            if ($kind === 'deposit' || isset($_POST['amount'])) {
                $form['amount'] = trim(post('amount'));
            }
            if (!isset(payment_methods()[$form['method']])) {
                $errors[] = 'Select a payment method.';
            }
            $amount = to_money(str_replace(',', '', $form['amount']));
            if ($amount === null) {
                $errors[] = 'Enter the amount, e.g. 50 or 50.50.';
            }
            $paidAt = parse_dt_local($form['paid_at']);
            if (!$paidAt) {
                $errors[] = 'Enter a valid payment date and time.';
            }

            $proof = null;
            $usedCustomerProof = false;
            if (!$errors) {
                try {
                    $proof = save_upload('proof', 'payments', UPLOAD_TYPES_PROOF);
                    $usedCustomerProof = !$proof && $customerProof && isset($_POST['use_customer_proof']);
                } catch (UploadError $ex) {
                    $errors[] = $ex->getMessage();
                }
            }

            if (!$errors) {
                try {
                    $payId = record_payment($bookingId, $kind, $form['method'], (float) $amount, $proof ?? ($usedCustomerProof ? $customerProof : null),
                        $form['note'] !== '' ? $form['note'] : null, (int) $user['id'], $paidAt);
                    $left = booking_balance(BookingRepository::findForPayment($bookingId));
                    log_activity($kind === 'deposit' ? 'payment.deposit' : 'payment.record', ($kind === 'deposit' ? 'Took a deposit of ' : 'Recorded ') . money($amount)
                        . ' by ' . payment_methods()[$form['method']] . ' for booking #' . $bookingId . ' (' . $b['full_name'] . ')' . ($proof || $usedCustomerProof ? ' with proof' : '')
                        . ($kind === 'rental' && $left > 0 ? ', ' . money($left) . ' still to pay' : ''), 'booking', $bookingId);
                    if ($kind === 'rental') {
                        email_booking('receipt', $bookingId, (float) $b['paid_amount'] > 0 ? '-p' . $payId : '');
                    }
                    flash('success', $kind === 'deposit' ? 'Deposit of ' . money($amount) . ' recorded.'
                        : 'Payment of ' . money($amount) . ' recorded.' . ($left > 0 ? ' Still to pay: ' . money($left) . '.' : ''));
                    redirect($back);
                } catch (RuntimeException $ex) {
                    delete_upload($proof);
                    if ($ex instanceof \PDOException) {
                        throw $ex;
                    }
                    $errors[] = $ex->getMessage();
                }
            }
        }

        $title = $kind === 'deposit' ? 'Take a deposit' : 'Record payment';
        view('payments/create', get_defined_vars());
    }
}
