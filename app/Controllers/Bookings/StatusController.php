<?php

namespace App\Controllers\Bookings;

use App\Repositories\BookingRepository;

/**
 * Cancel a confirmed booking, or mark it as no-show (POST only).
 */
final class StatusController
{
    public function __invoke(): void
    {
        require_login();

        if (!is_post()) {
            redirect('bookings/index.php');
        }

        $id     = (int) post('id');
        $status = post('status');
        if (!in_array($status, ['cancelled', 'no_show'], true)) {
            abort(400, 'Invalid action.');
        }

        $affected = BookingRepository::closeConfirmed($status, $id);
        if ($affected) {
            $info = BookingRepository::names($id);
            log_activity($status === 'cancelled' ? 'booking.cancel' : 'booking.no_show',
                ($status === 'cancelled' ? 'Cancelled booking #' : 'Marked no-show for booking #') . $id . ' (' . $info['full_name'] . ', ' . $info['nickname'] . ')', 'booking', $id);
            flash('success', $status === 'cancelled' ? 'Booking cancelled.' : 'Booking marked as no-show.');
            $b = BookingRepository::findForPayment($id);
            if (booking_overpaid($b) > 0 || (float) $b['deposit_held'] > 0) {
                flash('warning', 'The customer paid money for this booking. See "Money" on this page to give it back.');
            }
        } else {
            flash('danger', 'This booking is no longer confirmed, so it can\'t be cancelled or marked as no-show.');
        }
        redirect('bookings/view.php?id=' . $id);
    }
}
