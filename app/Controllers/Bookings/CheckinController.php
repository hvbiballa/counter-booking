<?php

namespace App\Controllers\Bookings;

use App\Repositories\BookingRepository;
use App\Repositories\CarRepository;

/**
 * Check-in: car returned. Records return mileage, rating, comments; status -> completed.
 */
final class CheckinController
{
    public function __invoke(): void
    {
        require_login();

        $id = (int) get('id');
        $b  = BookingRepository::findForCheckin($id);
        if (!$b) {
            abort(404, 'Booking not found.');
        }
        if ($b['status'] !== 'ongoing') {
            flash('danger', 'This car is not out, so it can\'t be returned.');
            redirect('bookings/view.php?id=' . $id);
        }

        $errors   = [];
        $mileage  = '';
        $rating   = '';
        $comments = '';
        $tags     = [];
        $preTags  = booking_tags($id); // marked at handover (e.g. Late pickup)
        $rating   = (string) rating_from_tags($preTags);
        $returnedRaw = date('Y-m-d\TH:i');
        $minPhotos   = setting_int('photos_min_return');
        $lateAuto    = setting_on('late_fee_auto');
        $rates       = booking_rates($b);
        $place       = locations_on() ? ($b['return_place'] ?: $b['pickup_place'] ?: place_default()) : '';

        if (is_post()) {
            $mileage  = post('mileage_return');
            $rating   = post('rating');
            $comments = post('comments');
            $place    = locations_on() ? (post_place('return_place') ?: $place) : '';
            $tags     = posted_tags(booking_tag_keys('return'));
            $km       = to_uint($mileage);
            // When the car actually came back (staff may record it a bit later).
            $returnedRaw = post('returned_at', $returnedRaw);
            $returnedAt  = parse_dt_local($returnedRaw);
            if (!$returnedAt) {
                $errors[] = 'Enter when the car came back.';
            } elseif ($returnedAt > date('Y-m-d H:i:s', strtotime('+5 minutes'))) {
                $errors[] = 'The return time cannot be in the future.';
            } elseif ($returnedAt < $b['pickup_at']) {
                $errors[] = 'The return time cannot be before the pickup.';
            }
            if (chosen_files('photos') < $minPhotos) {
                $errors[] = 'Take at least ' . $minPhotos . ' photo' . ($minPhotos === 1 ? '' : 's') . ' of the car.';
            }
            $errors   = array_merge($errors, tag_conflict_errors($tags));
            if ($rating === '') { // no stars sent (e.g. JavaScript off): use the chips
                $rating = (string) rating_from_tags(array_merge($preTags, $tags));
            }

            if ($km === null) {
                $errors[] = 'Enter the return mileage as a whole number.';
            } elseif ($km < (int) $b['mileage_pickup']) {
                $errors[] = 'Return mileage cannot be lower than pickup mileage (' . number_format((int) $b['mileage_pickup']) . ' km).';
            }
            $stars = $rating === '' ? null : to_uint($rating);
            if ($rating !== '' && ($stars < 1 || $stars > 5)) {
                $errors[] = 'Rating must be 1 to 5 stars.';
            }

            if (!$errors) {
                $pdo = db();
                $pdo->beginTransaction();
                $ok = BookingRepository::complete($km, $stars, $comments !== '' ? $comments : null, $returnedAt, $id);
                if ($ok) {
                    CarRepository::raiseMileage($km, $b['car_id']);
                    if ($place !== '') { // the car is now where it was dropped off
                        BookingRepository::setColumn('return_place', $place, $id);
                        CarRepository::setPlace($place, $b['car_id']);
                    }
                    save_booking_tags($id, $tags, booking_tag_keys('return'), (int) current_user()['id']);
                    // Late return (if on in Settings) and extra-km fees.
                    $fees = auto_charges($b, $returnedAt, $km - (int) $b['mileage_pickup']);
                    foreach ($fees as $f) {
                        add_charge($id, $f['type'], $f['description'], $f['amount'], true, (int) current_user()['id']);
                    }
                    $pdo->commit();
                    [$saved, $photoErrors] = save_booking_photos($id, 'return', 'photos', (int) current_user()['id']);
                    foreach ($photoErrors as $pe) {
                        flash('warning', 'Photo not saved: ' . $pe);
                    }
                    if ($fees) {
                        $feeTotal = array_sum(array_map(fn($f) => (float) $f['amount'], $fees));
                        log_activity('charge.add', 'Automatic fees on #' . $id . ': ' . implode('; ', array_column($fees, 'description')), 'booking', $id);
                        flash('warning', 'Extra charges added: ' . money($feeTotal) . ' (' . implode(', ', array_map(fn($f) => charge_types()[$f['type']], $fees)) . '). Collect it, or waive it with a reason on the booking page.');
                    }
                    $d = booking_distance(['km_allowance' => $b['km_allowance'], 'mileage_pickup' => $b['mileage_pickup'],
                                           'mileage_return' => $km, 'duration_hours' => $b['duration_hours']]);
                    log_activity('booking.checkin', 'Car returned for #' . $id . ' (' . $b['full_name'] . ', ' . $b['nickname'] . '): '
                        . number_format($d['km']) . ' km, ' . number_format($d['avg'], 1) . ' km/h'
                        . ($d['over'] !== null && $d['over'] > 0 ? ', over allowance by ' . number_format($d['over']) . ' km' : '')
                        . ($place !== '' ? ', left at ' . $place : '') . ($tags ? '. Marked: ' . tag_labels($tags) : ''), 'booking', $id);
                    flash('success', 'Car returned. Booking completed.');
                    foreach ($place !== '' ? place_warnings(['return_place' => $place, 'status' => 'ongoing'] + $b) : [] as $m) {
                        flash('warning', $m);
                    }
                    if ($d['over'] !== null && $d['over'] > 0) {
                        flash('warning', 'Distance driven is ' . number_format($d['over']) . ' km over the allowance of ' . number_format($d['allowance']) . ' km.');
                    }
                    if ($b['payment_status'] === 'unpaid') {
                        flash('warning', 'This booking is still unpaid.');
                    }
                } else {
                    $pdo->rollBack();
                    flash('danger', 'Booking status changed in the meantime. Please check again.');
                }
                redirect('bookings/view.php?id=' . $id);
            }
        }

        $allowance = booking_distance($b)['allowance'];

        $title = 'Car returned #' . $id;
        view('bookings/checkin', get_defined_vars());
    }
}
