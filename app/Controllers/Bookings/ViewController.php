<?php

namespace App\Controllers\Bookings;

use App\Repositories\BookingRepository;
use App\Repositories\BookingRequestRepository;


/**
 * Booking details and actions.
 */
final class ViewController
{
    public function __invoke(): void
    {
        require_login();

        $id = (int) get('id');
        $b  = BookingRepository::findFull($id);
        if (!$b) {
            abort(404, 'Booking not found.');
        }

        $payments = booking_payments($id);
        $balance  = booking_balance($b);
        $overpaid = booking_overpaid($b);
        $deposit  = (float) $b['deposit_held'];
        $refundable = array_filter(refundable($id), fn($v) => $v > 0);
        $canRefund  = isset($refundable['deposit']) || (is_admin() && $refundable);

        $licenseWarning = $b['license_expiry'] < substr($b['return_at'], 0, 10) && in_array($b['status'], ['confirmed', 'ongoing'], true);
        $overdue        = $b['status'] === 'ongoing' && $b['return_at'] < now();
        $tags           = booking_tags($id);
        $rates          = booking_rates($b);
        $moves          = place_warnings($b);
        $charges        = booking_charges($id);
        $chargesDue     = charges_due($id);
        $photos         = booking_photos($id);
        $onlineReq      = BookingRequestRepository::latestForBooking($id) ?: null;
        $extReq         = pending_extension($id);
        $extQuote       = $extReq ? extension_quote($b, (int) $extReq['extra_hours'], true) : null;
        $canCharge      = in_array($b['status'], ['ongoing', 'completed', 'no_show'], true);

        // Ready-written WhatsApp messages to the customer (staff tap, check, send).
        $msgB = message_booking($id);
        $waMessages = [];
        if ($msgB && $b['status'] !== 'cancelled') {
            $types = [];
            if ($b['status'] === 'confirmed') {
                $types['confirmed'] = 'Booking confirmation';
                $types['pickup_reminder'] = 'Pickup reminder';
            }
            if ($b['status'] === 'ongoing') {
                $types['return_reminder'] = 'Return reminder';
                if ($overdue) {
                    $types['overdue'] = 'Overdue notice';
                }
            }
            if ($b['payment_status'] === 'unpaid' && in_array($b['status'], ['confirmed', 'ongoing', 'completed'], true)) {
                $types['payment_details'] = 'How to pay';
            }
            if ((float) $b['paid_amount'] > 0) {
                $types['receipt'] = 'Payment receipt';
            }
            if ($chargesDue > 0) {
                $types['charges_due'] = 'Extra charges due';
            }
            foreach ($types as $t => $label) {
                $waMessages[$label] = whatsapp_message_link($b['phone'], customer_message($t, $msgB)[1] . "

– " . business_name());
            }
        }
        $canTag         = in_array($b['status'], ['ongoing', 'completed'], true);

        $steps = ['confirmed' => 'Booked', 'ongoing' => 'Car out', 'completed' => 'Returned'];
        $order = array_keys($steps);
        $pos   = array_search($b['status'], $order, true); // false for cancelled / no-show

        $title = 'Booking #' . $id;
        $wide = true;
        view('bookings/view', get_defined_vars());
    }
}
