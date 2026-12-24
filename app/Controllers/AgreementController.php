<?php

namespace App\Controllers;

use App\Repositories\BookingRepository;

/**
 * Rental agreement for a booking, ready to print or save as PDF (browser: Print > Save as PDF).
 * Customers open it from their booking link (?ref=TOKEN); staff from the booking page (?booking=ID).
 * It shows the booking, the customer, the price and the terms version the customer accepted.
 */
final class AgreementController
{
    public function __invoke(): void
    {
        if (get('ref') !== '') {
            $r = request_by_token(get('ref'));
            if (!$r || !$r['booking_id']) {
                abort(404, 'Agreement not available yet. It appears once your booking is confirmed.');
            }
            $bookingId = (int) $r['booking_id'];
            $publicPage = true;
        } elseif (get('code') !== '') {
            // A customer opening the agreement of one of their own bookings (/my/bookings/REF/agreement).
            $me = require_customer();
            $bookingId = booking_id_by_code(get('code'), (int) $me['id']) ?? 0;
            if (!$bookingId) {
                abort(404, 'Booking not found.');
            }
            $publicPage = true;
        } else {
            require_login();
            $bookingId = (int) get('booking');
        }

        $b = BookingRepository::forAgreement($bookingId);
        if (!$b) {
            abort(404, 'Booking not found.');
        }
        // The terms the customer accepted online, or the current terms for counter bookings.
        $terms  = $b['terms_version_id'] ? (terms_version((int) $b['terms_version_id']) ?? terms_current()) : terms_current();
        $view   = terms_render($terms['sections'], $terms['prices']);
        $dist   = booking_distance($b);
        $rates  = booking_rates($b);
        [$from, $to] = booking_places($b);
        $charges = array_filter(booking_charges($bookingId), fn($c) => !$c['waived']);

        $ref   = booking_code($b);
        $title = 'Rental agreement ' . (!empty($publicPage) ? $ref : '#' . $bookingId);
        view('agreement', get_defined_vars());
    }
}
