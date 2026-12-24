<?php

namespace App\Controllers\Bookings;

use App\Repositories\BookingRepository;
use App\Repositories\BookingRequestRepository;
use App\Repositories\CarRepository;
use App\Repositories\CashRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\PromotionRepository;
use Throwable;

/**
 * Create a booking, or change one: staff until its payment is recorded, admins at any time (booking_can_edit).
 */
final class FormController
{
    public function __invoke(): void
    {
        $user = require_login();

        $id     = (int) get('id');
        $isEdit = $id > 0;

        if ($isEdit) {
            $booking = BookingRepository::findWithPromo($id);
            if (!$booking) {
                abort(404, 'Booking not found.');
            }
            if (!booking_can_edit($booking, $user)) {
                flash('danger', $booking['payment_status'] === 'paid' ? 'The payment is recorded, so only an admin can change this booking.' : 'This booking is closed. Only an admin can change it.');
                redirect('bookings/view.php?id=' . $id);
            }
            $form = [
                'customer_id' => (string) $booking['customer_id'],
                'car_id'      => (string) $booking['car_id'],
                'pickup'      => to_dt_local($booking['pickup_at']),
                'hours'       => (string) $booking['duration_hours'],
                'promo_code'  => (string) $booking['promo_code'],
            ];
            // Mileage (and the return time) can be corrected once the car has gone out.
            if (in_array($booking['status'], ['ongoing', 'completed'], true)) {
                $form['mileage_pickup'] = (string) $booking['mileage_pickup'];
            }
            if ($booking['status'] === 'completed') {
                $form['mileage_return'] = (string) $booking['mileage_return'];
                $form['returned_at']    = to_dt_local($booking['returned_at']);
            }
        } else {
            $form = [
                'customer_id' => get('customer_id'),
                'car_id'      => get('car_id'),
                'pickup'      => get('pickup', date('Y-m-d\TH:00', strtotime('+1 hour'))),
                'hours'       => get('hours'),
                'promo_code'  => '',
            ];
        }

        // Pickup and drop-off places, while they can still change.
        if (locations_on() && (!$isEdit || in_array($booking['status'], ['confirmed', 'ongoing'], true))) {
            $form += ['pickup_place' => (string) ($booking['pickup_place'] ?? ''), 'return_place' => (string) ($booking['return_place'] ?? '')];
        }

        $errors   = [];
        $warnings = [];

        if (is_post()) {
            foreach (array_keys($form) as $k) {
                $form[$k] = str_ends_with($k, '_place') ? post_place($k) : post($k);
            }
            $input = [
                'customer_id' => to_uint($form['customer_id']),
                'car_id'      => to_uint($form['car_id']),
                'pickup_at'   => parse_dt_local($form['pickup']),
                'hours'       => to_uint($form['hours']),
                'promo_code'  => $form['promo_code'],
                'booking_id'  => $id,
                'car_price'    => post('car_price'),
                'pickup_place' => $form['pickup_place'] ?? '',
                'return_place' => $form['return_place'] ?? '',
            ];

            $pdo = db();
            $pdo->beginTransaction();
            try {
                // Lock the car (and promo) so two staff can't double-book at the same moment.
                if ($input['car_id']) {
                    CarRepository::lock($input['car_id']);
                }
                if ($input['promo_code'] !== '') {
                    lock_promo($input['promo_code']);
                }

                if ($isEdit) {
                    // Check again with the row locked: the payment may have been recorded while the form was open.
                    $booking = array_merge($booking, BookingRepository::findForUpdate($id));
                    if (!booking_can_edit($booking, $user)) {
                        $pdo->rollBack();
                        flash('danger', 'The payment was recorded in the meantime, so only an admin can change this booking now.');
                        redirect('bookings/view.php?id=' . $id);
                    }
                }
                $quote  = build_quote($input);
                $errors = $quote['errors'];
                if ($quote['price_choice'] && !in_array($input['car_price'], ['old', 'new'], true)) {
                    $errors[] = 'This car has other prices. Choose whether to keep the price or use the new car\'s price.';
                }

                // Corrections to the mileage and return time
                $extra = [];
                if (isset($form['mileage_pickup'])) {
                    $out = to_uint(str_replace([',', ' '], '', $form['mileage_pickup']));
                    $extra['mileage_pickup'] = $out;
                    if ($out === null) {
                        $errors[] = 'Enter the mileage at pickup.';
                    }
                    if (isset($form['mileage_return'])) {
                        $in = to_uint(str_replace([',', ' '], '', $form['mileage_return']));
                        $extra['mileage_return'] = $in;
                        if ($in === null || ($out !== null && $in < $out)) {
                            $errors[] = 'Enter the mileage at return. It can\'t be lower than at pickup.';
                        }
                        $back = parse_dt_local($form['returned_at']);
                        $extra['returned_at'] = $back ?? $booking['returned_at'];
                        if ($form['returned_at'] !== '' && (!$back || $back > date('Y-m-d H:i:s', strtotime('+5 minutes')))) {
                            $errors[] = 'Enter when the car came back. It can\'t be in the future.';
                        }
                    }
                }
                // Already paid and the price changes: the admin says what happens with the difference.
                $settle = post('settle');
                $settled = $isEdit && $booking['payment_status'] === 'paid' ? booking_price_settled($booking) : null;
                $diff = $settled !== null && $quote['final_price'] !== null && !$quote['same_price'] ? round((float) $quote['final_price'] - $settled, 2) : 0.0;
                if (abs($diff) >= 0.01 && !$errors && !in_array($settle, $diff > 0 ? ['charge', 'correct', 'keep'] : ['correct', 'keep'], true)) {
                    $errors[] = 'This booking is paid and its price would change from ' . money($settled) . ' to ' . money($quote['final_price']) . '. Choose what to do with the difference.';
                }

                $lastPay = $settle === 'correct' && $diff < 0 ? last_rental_payment($id) : null;
                if ($lastPay && (float) $lastPay['amount'] + $diff < 0) {
                    $errors[] = 'The last payment (' . money($lastPay['amount']) . ') is smaller than the difference. Keep what was paid, and record a refund on the booking page instead.';
                } elseif ($lastPay && (float) $booking['paid_amount'] + $diff < (float) $booking['refunded_amount']) {
                    $errors[] = 'More than the new amount was already refunded. Keep what was paid.';
                }

                if (!$errors) {
                    $values = [
                        $input['customer_id'], $input['car_id'], $input['pickup_at'], $input['hours'], $quote['return_at'],
                        $quote['base_price'], $quote['surcharge'], $quote['breakdown'], $quote['km_allowance'], $quote['promotion']['id'] ?? null, $quote['discount'], $quote['final_price'],
                        $quote['price_group_id'], $quote['fee_rates'], $quote['pickup_place'], $quote['return_place'],
                    ];
                    if ($isEdit) {
                        if (abs($diff) >= 0.01) {
                            if ($settle === 'correct') {
                                // The payment was recorded wrongly: price and payment become the new amount.
                                $values[11] = number_format(max(0, (float) $booking['final_price'] + $diff), 2, '.', '');
                                if ($pay = last_rental_payment($id)) {
                                    PaymentRepository::setAmount(number_format(max(0, (float) $pay['amount'] + $diff), 2, '.', ''), $pay['id']);
                                }
                            } else {
                                // The payment stays as it was collected, so the booking keeps the price it was paid at.
                                foreach ([5 => 'base_price', 6 => 'surcharge', 7 => 'price_breakdown', 9 => 'promotion_id', 10 => 'discount', 11 => 'final_price'] as $i => $col) {
                                    $values[$i] = $booking[$col];
                                }
                                if ($settle === 'charge') {
                                    add_charge($id, 'other', 'Booking change: price from ' . money($settled) . ' to ' . money($quote['final_price']), number_format($diff, 2, '.', ''), true, (int) $user['id']);
                                }
                            }
                        } elseif ($settled !== null) {
                            $values[11] = $booking['final_price']; // earlier differences are separate charges
                        }
                        BookingRepository::update(array_merge($values, [$id]));
                        sync_booking_payments($id);
                        foreach ($extra as $col => $v) { // column names come from the fixed list above
                            BookingRepository::setColumn($col, $v, $id);
                        }
                        if ($extra) {
                            CarRepository::raiseMileage(max((int) $extra['mileage_pickup'], (int) ($extra['mileage_return'] ?? 0)), $input['car_id']);
                        }
                        if ((int) $booking['customer_id'] !== $input['customer_id']) {
                            // Another customer: the private link the first one has must not open this booking any more.
                            BookingRequestRepository::moveToCustomer($input['customer_id'], request_token(), $id);
                        }
                        $bookingId = $id;
                    } else {
                        BookingRepository::insert(array_merge($values, [$user['id']]));
                        $bookingId = (int) $pdo->lastInsertId();
                    }
                    $pdo->commit();
                    $summary = '#' . $bookingId . ' for ' . $quote['customer']['full_name'] . ', ' . $quote['car']['nickname'] . ' (' . $quote['car']['plate_no'] . '), '
                        . format_dt_short($input['pickup_at']) . ', ' . $input['hours'] . 'h, ' . money($quote['final_price'])
                        . ($quote['promotion'] ? ' with ' . $quote['promotion']['code'] : '');
                    if ($isEdit) {
                        $was = [];
                        $oldCar = (int) $booking['car_id'] !== $input['car_id'] ? CarRepository::nickname($booking['car_id']) : null;
                        $oldCust = (int) $booking['customer_id'] !== $input['customer_id'] ? CustomerRepository::name($booking['customer_id']) : null;
                        if ($oldCust) $was[] = $oldCust;
                        if ($oldCar) $was[] = $oldCar;
                        foreach (['pickup_place' => 'pickup at ', 'return_place' => 'return to '] as $k => $l) {
                            if ($booking[$k] && $booking[$k] !== $quote[$k]) $was[] = $l . $booking[$k];
                        }
                        if ($booking['pickup_at'] !== $input['pickup_at']) $was[] = format_dt_short($booking['pickup_at']);
                        if ((int) $booking['duration_hours'] !== $input['hours']) $was[] = $booking['duration_hours'] . 'h';
                        if (abs((float) $booking['final_price'] - (float) $values[11]) >= 0.01) $was[] = money($booking['final_price']);
                        foreach (['mileage_pickup' => 'out', 'mileage_return' => 'back'] as $k => $l) {
                            if (isset($extra[$k]) && (int) $booking[$k] !== $extra[$k]) $was[] = $l . ' ' . number_format((int) $booking[$k]) . ' km';
                        }
                        $summary .= ($was ? '. Before: ' . implode(', ', $was) : '')
                            . (abs($diff) >= 0.01 ? '. ' . ['charge' => 'Difference of ' . money($diff) . ' added as a charge', 'correct' => 'Payment corrected to ' . money($values[11]), 'keep' => 'Paid amount kept'][$settle] : '');
                        // Fees worked out at return are not recalculated: point them out.
                        if ($booking['status'] === 'completed' && ($was) && (has_charge($id, 'late') || has_charge($id, 'extra_km'))) {
                            flash('warning', 'This booking has late or extra km charges from the return. Check they are still right.');
                        }
                        if ($settle === 'correct' && abs($diff) >= 0.01) {
                            $pay = last_rental_payment($id);
                            if ($pay && $pay['method'] === 'cash' && CashRepository::isClosed(substr($pay['paid_at'], 0, 10))) {
                                flash('warning', 'The cash of ' . format_date(substr($pay['paid_at'], 0, 10)) . ' was already closed. Check that day in Cash close.');
                            }
                        }
                    }
                    log_activity($isEdit ? 'booking.edit' : 'booking.create', mb_substr(($isEdit ? 'Changed booking ' : 'Created booking ') . $summary, 0, 255), 'booking', $bookingId);
                    if (!$isEdit) {
                        email_booking('confirmed', $bookingId);
                    }
                    unset($quote['warnings']['license'], $quote['warnings']['place']); // the booking page shows these itself
                    foreach ($quote['warnings'] as $w) {
                        flash('warning', $w);
                    }
                    if ($isEdit && ($over = booking_overpaid(BookingRepository::findForPayment($id))) > 0) {
                        flash('warning', 'The customer paid ' . money($over) . ' more than the new price. Give it back from the booking page.');
                    }
                    flash('success', $isEdit ? 'Booking updated.' : 'Booking #' . $bookingId . ' created.');
                    redirect('bookings/view.php?id=' . $bookingId);
                }
                $pdo->rollBack();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $ex;
            }
        }

        $selectedCustomer = to_uint($form['customer_id'])
            ? CustomerRepository::findSummary((int) $form['customer_id'])
            : null;

        $cars = CarRepository::bookableOr((int) $form['car_id']);

        // Where "Add new customer" should return to (keeps the car / time already chosen).
        $nextUrl = 'staff/bookings/new?' . http_build_query(array_filter([
            'car_id' => $form['car_id'], 'pickup' => $form['pickup'], 'hours' => $form['hours'],
        ]));

        $title = $isEdit ? 'Change booking #' . $id : 'New booking';
        $wide = true;
        view('bookings/form', get_defined_vars());
    }
}
