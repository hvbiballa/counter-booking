<?php

namespace App\Controllers\Bookings;

use App\Repositories\BookingRepository;
use App\Repositories\ExtensionRepository;

/**
 * Staff answer a customer's request for more time (approve or decline). POST only.
 */
final class ExtensionController
{
    public function __invoke(): void
    {
        $user = require_login();
        if (!is_post()) {
            redirect('bookings/requests.php');
        }
        $x = ExtensionRepository::find((int) post('id'));
        if (!$x) {
            abort(404, 'Request not found.');
        }
        $back = 'bookings/view.php?id=' . $x['booking_id'];
        if ($x['status'] !== 'pending') {
            flash('warning', 'This request was already handled.');
            redirect($back);
        }
        if (post('action') === 'approve') {
            $err = extension_approve((int) $x['id'], (int) $user['id']);
            flash($err ? 'danger' : 'success', $err ?? 'Approved. The return time is now ' . format_dt_short(BookingRepository::returnTime($x['booking_id'])) . '.');
        } elseif (post('action') === 'decline') {
            $reason = trim(post('reason'));
            if ($reason === '') {
                flash('danger', 'Give the customer a short reason, e.g. "The car is booked right after you".');
            } else {
                extension_decline((int) $x['id'], $reason);
                flash('success', 'Declined. The customer can see the reason in their account.');
            }
        }
        redirect($back);
    }
}
