<?php

namespace App\Controllers\Payments;

use App\Repositories\BookingRepository;
use App\Repositories\CashRepository;
use RuntimeException;

/**
 * Give money back: the deposit (any staff), or rental and extra-charge payments (admins only).
 * Also "use the deposit" to pay what is owed.
 */
final class RefundController
{
    public function __invoke(): void
    {
        $user = require_login();

        $bookingId = (int) get('booking_id');
        $b = BookingRepository::findForPayment($bookingId);
        if (!$b) {
            abort(404, 'Booking not found.');
        }
        $back = 'bookings/view.php?id=' . $bookingId;

        if (is_post() && post('action') === 'use_deposit') {
            try {
                $used = use_deposit($bookingId, (int) $user['id']);
                log_activity('payment.deposit_used', 'Used ' . money($used) . ' of the deposit for booking #' . $bookingId . ' (' . $b['full_name'] . ')', 'booking', $bookingId);
                flash('success', money($used) . ' was taken from the deposit.');
            } catch (RuntimeException $ex) {
                if ($ex instanceof \PDOException) {
                    throw $ex;
                }
                flash('danger', $ex->getMessage());
            }
            redirect($back);
        }

        // What can be given back, and by whom.
        $max = array_filter(refundable($bookingId), fn($v) => $v > 0);
        if (!is_admin()) {
            $max = array_intersect_key($max, ['deposit' => 1]);
        }
        if (!$max) {
            flash('info', is_admin() ? 'There is nothing to give back for this booking.' : 'There is no deposit to return. Only an admin can refund payments.');
            redirect($back);
        }
        $labels = ['deposit' => 'Deposit', 'rental' => 'Rental payment', 'charges' => 'Extra charges'];
        $overpaid = booking_overpaid($b);

        $errors = [];
        $what = isset($max[get('for')]) ? get('for') : (isset($max['deposit']) ? 'deposit' : array_key_first($max));
        $form = ['what' => $what, 'method' => 'cash', 'note' => '',
                 'amount' => number_format($what === 'rental' && $overpaid > 0 ? min($overpaid, $max['rental']) : $max[$what], 2, '.', '')];

        if (is_post()) {
            foreach (array_keys($form) as $k) {
                $form[$k] = trim(post($k));
            }
            $amount = to_money(str_replace(',', '', $form['amount']));
            if (!isset($max[$form['what']])) {
                $errors[] = 'Choose what the refund is for.';
            }
            if (!isset(payment_methods()[$form['method']])) {
                $errors[] = 'Choose how the money was given back.';
            }
            if ($amount === null) {
                $errors[] = 'Enter the amount, e.g. 50 or 50.50.';
            }
            if ($form['what'] !== 'deposit' && $form['note'] === '') {
                $errors[] = 'Write the reason for the refund.';
            }
            if (!$errors) {
                try {
                    record_refund($bookingId, $form['what'], $form['method'], (float) $amount, $form['note'] !== '' ? $form['note'] : null, (int) $user['id'], now());
                    log_activity($form['what'] === 'deposit' ? 'payment.deposit_return' : 'payment.refund',
                        ($form['what'] === 'deposit' ? 'Returned ' . money($amount) . ' of the deposit' : 'Refunded ' . money($amount) . ' (' . strtolower($labels[$form['what']]) . ')')
                        . ' by ' . payment_methods()[$form['method']] . ' for booking #' . $bookingId . ' (' . $b['full_name'] . ')' . ($form['note'] !== '' ? ': ' . $form['note'] : ''), 'booking', $bookingId);
                    if ($form['method'] === 'cash' && CashRepository::isClosed(today())) {
                        flash('warning', 'Today\'s cash was already closed. Close it again so it matches.');
                    }
                    flash('success', money($amount) . ($form['what'] === 'deposit' ? ' of the deposit returned.' : ' refunded.'));
                    redirect($back);
                } catch (RuntimeException $ex) {
                    if ($ex instanceof \PDOException) {
                        throw $ex;
                    }
                    $errors[] = $ex->getMessage();
                }
            }
        }

        $title = 'Give money back';
        view('payments/refund', get_defined_vars());
    }
}
