<?php

namespace App\Controllers\Bookings;

use App\Repositories\BookingRepository;

/**
 * Save the chips of a booking (from the booking page). Staff and admin.
 * The star rating moves with the chips: + for good ones, - for problems (kept between 1 and 5).
 * A completed booking without a rating gets one from all its chips.
 */
final class TagsController
{
    public function __invoke(): void
    {
        $user = require_login();

        if (!is_post()) {
            redirect('bookings/index.php');
        }
        $id = (int) post('id');
        $b  = BookingRepository::findForTags($id);
        if (!$b) {
            abort(404, 'Booking not found.');
        }
        if (!in_array($b['status'], ['ongoing', 'completed'], true)) {
            flash('danger', 'Issues can be marked once the car has been handed over.');
            redirect('bookings/view.php?id=' . $id);
        }

        $all      = booking_tag_keys();
        $selected = posted_tags($all);
        if ($conflicts = tag_conflict_errors($selected)) {
            flash('danger', implode(' ', $conflicts));
            redirect('bookings/view.php?id=' . $id . '#issues');
        }
        [$added, $removed] = save_booking_tags($id, $selected, $all, (int) $user['id']);
        if ($added || $removed) {
            $ratingNote = '';
            if ($b['status'] === 'completed') {
                $old = $b['rating'] !== null ? (int) $b['rating'] : null;
                $new = $old === null
                    ? rating_from_tags(booking_tags($id))
                    : max(1, min(5, $old + tag_stars($added) - tag_stars($removed)));
                if ($new !== $old) {
                    BookingRepository::setRating($new, $id);
                    $ratingNote = ' Rating ' . ($old === null ? 'set to ' : $old . '★ → ') . $new . '★.';
                }
            }
            log_activity('booking.tags', 'Booking #' . $id . ' (' . $b['full_name'] . '): '
                . implode('; ', array_filter([$added ? 'marked ' . tag_labels($added) : '', $removed ? 'removed ' . tag_labels($removed) : ''])) . '.' . $ratingNote, 'booking', $id);
            flash('success', 'Saved.' . $ratingNote);
        } else {
            flash('info', 'Nothing changed.');
        }
        redirect('bookings/view.php?id=' . $id . '#issues');
    }
}
