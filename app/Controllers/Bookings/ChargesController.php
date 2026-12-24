<?php

namespace App\Controllers\Bookings;

use App\Repositories\BookingRepository;
use App\Repositories\ChargeRepository;
use UploadError;

/**
 * Booking page actions: add / waive / pay extra charges, add condition photos. Staff and admin.
 */
final class ChargesController
{
    public function __invoke(): void
    {
        $user = require_login();

        if (!is_post()) {
            redirect('bookings/index.php');
        }
        $id = (int) post('id');
        $b  = BookingRepository::findForCharges($id);
        if (!$b) {
            abort(404, 'Booking not found.');
        }
        $back = 'bookings/view.php?id=' . $id;
        $rates = booking_rates($b);

        switch (post('action')) {
            case 'add':
                // Reason: Saman (Summon) needs time + location + amount; Late Return needs full hours (the booking's rate for each);
                // Other needs a reason + amount.
                $type = post('type');
                if (!isset(charge_reasons()[$type])) {
                    flash('danger', 'Choose a reason for the charge.');
                    redirect($back . '#charges');
                }
                if (!in_array($b['status'], ['ongoing', 'completed', 'no_show'], true)) {
                    flash('danger', 'Charges can be added once the car has been handed over.');
                    redirect($back);
                }
                $err = null;
                $amount = null;
                $desc = '';
                if ($type === 'late') {
                    $raw = trim(str_replace(',', '.', post('late_hours')));
                    $hours = is_numeric($raw) ? (int) floor((float) $raw) : 0;   // only full hours count
                    if ($hours < 1 || $hours > 720) {
                        $err = 'Enter the number of full hours late (1 or more).';
                    } else {
                        $amount = late_fee($hours, $rates);
                        $desc = late_fee_description($hours, $rates);
                    }
                } else {
                    $amount = to_money(str_replace(',', '', post('amount')));
                    if ($amount === null || (float) $amount <= 0) {
                        $err = 'Enter an amount above 0.';
                    } elseif ($type === 'fine') {
                        $at = parse_dt_local(post('fine_at'));
                        $place = trim(post('fine_location'));
                        if (!$at || $place === '') {
                            $err = 'Enter the time and location of the saman.';
                        } elseif ($at > date('Y-m-d H:i:s', strtotime('+5 minutes'))) {
                            $err = 'The saman time cannot be in the future.';
                        } else {
                            $desc = 'Saman on ' . date('d M Y, g:i A', strtotime($at)) . ' at ' . mb_substr($place, 0, 150);
                        }
                    } else {
                        $desc = trim(post('reason'));
                        if ($desc === '') {
                            $err = 'Enter the reason for the charge.';
                        }
                    }
                }
                if ($err !== null) {
                    flash('danger', $err);
                    redirect($back . '#charges');
                }
                add_charge($id, $type, $desc, $amount, false, (int) $user['id']);
                log_activity('charge.add', 'Added ' . charge_types()[$type] . ' charge of ' . money($amount) . ' to #' . $id . ' (' . $b['full_name'] . '): ' . $desc, 'booking', $id);
                flash('success', 'Charge added: ' . money($amount) . '.');
                redirect($back . '#charges');

            case 'extra_km':
                // Charge for km over the allowance (for a return where it wasn't added automatically).
                $d = booking_distance($b);
                if ($d['over'] === null || $d['over'] <= 0) {
                    flash('danger', 'This booking is not over its distance allowance.');
                    redirect($back . '#charges');
                }
                if (has_charge($id, 'extra_km')) {
                    flash('info', 'An extra km charge is already on this booking. Waive it first to add a new one.');
                    redirect($back . '#charges');
                }
                $amount = extra_km_fee($d['over'], $rates);
                $desc = extra_km_description($d['over'], $d['allowance'], $rates);
                add_charge($id, 'extra_km', $desc, $amount, false, (int) $user['id']);
                log_activity('charge.add', 'Added Extra km charge of ' . money($amount) . ' to #' . $id . ' (' . $b['full_name'] . '): ' . $desc, 'booking', $id);
                flash('success', 'Extra km charge added: ' . money($amount) . '.');
                redirect($back . '#charges');

            case 'waive':
                $chargeId = (int) post('charge_id');
                $reason   = trim(post('reason'));
                $ch = ChargeRepository::findOnBooking($chargeId, $id);
                if (!$ch || $ch['paid_at'] || $ch['waived'] || $reason === '') {
                    flash('danger', $reason === '' ? 'Give a reason for waiving the charge.' : 'This charge can no longer be waived.');
                    redirect($back . '#charges');
                }
                ChargeRepository::waive(mb_substr($reason, 0, 255), $chargeId);
                log_activity('charge.waive', 'Waived ' . (charge_types()[$ch['type']] ?? $ch['type']) . ' charge of ' . money($ch['amount']) . ' on #' . $id . ': ' . $reason, 'booking', $id);
                flash('success', 'Charge waived.');
                redirect($back . '#charges');

            case 'pay':
                $method = post('method');
                if (!isset(payment_methods()[$method])) {
                    flash('danger', 'Choose how the customer paid.');
                    redirect($back . '#charges');
                }
                try {
                    $proof = save_upload('proof', 'charges', UPLOAD_TYPES_PROOF);
                } catch (UploadError $ex) {
                    flash('danger', $ex->getMessage());
                    redirect($back . '#charges');
                }
                $due = charges_due($id);
                $n = ChargeRepository::payAllDue(now(), $method, $proof, $user['id'], $id);
                if ($n) {
                    log_activity('charge.pay', 'Recorded ' . money($due) . ' extra charges paid by ' . payment_methods()[$method] . ' for #' . $id . ' (' . $b['full_name'] . ')', 'booking', $id);
                    flash('success', 'Payment of ' . money($due) . ' for extra charges recorded.');
                } else {
                    delete_upload($proof);
                    flash('info', 'Nothing left to pay.');
                }
                redirect($back . '#charges');

            case 'photos':
                $stage = post('stage') === 'return' ? 'return' : 'pickup';
                [$saved, $errs] = save_booking_photos($id, $stage, 'photos', (int) $user['id']);
                foreach ($errs as $e) {
                    flash('danger', $e);
                }
                if ($saved) {
                    log_activity('photos.add', 'Added ' . $saved . ' ' . $stage . ' photo' . ($saved === 1 ? '' : 's') . ' to #' . $id, 'booking', $id);
                    flash('success', $saved . ' photo' . ($saved === 1 ? '' : 's') . ' added.');
                } elseif (!$errs) {
                    flash('info', 'Choose one or more photos first.');
                }
                redirect($back . '#photos');
        }
        abort(400, 'Unknown action.');
    }
}
