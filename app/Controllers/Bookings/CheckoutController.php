<?php

namespace App\Controllers\Bookings;

use App\Repositories\BookingRepository;
use App\Repositories\CarRepository;
use App\Repositories\CustomerRepository;

/**
 * Check-out: hand the car to the customer. Records pickup mileage, status -> ongoing.
 */
final class CheckoutController
{
    public function __invoke(): void
    {
        require_login();

        $id = (int) get('id');
        $b  = BookingRepository::findForCheckout($id);
        if (!$b) {
            abort(404, 'Booking not found.');
        }
        if ($b['status'] !== 'confirmed') {
            flash('danger', 'This car was already handed over, or the booking is closed.');
            redirect('bookings/view.php?id=' . $id);
        }

        $errors  = [];
        $mileage = (string) $b['current_mileage'];
        $tags    = [];
        $place   = locations_on() ? ($b['pickup_place'] ?: car_place_at((int) $b['car_id'], $b['pickup_at'], $id)) : '';
        $moves   = place_warnings($b);
        $needsReview = (int) $b['needs_review'] === 1;          // online booking, documents not verified: the check is required
        $unverified  = empty($b['docs_verified_at']);             // any customer whose IC/licence staff haven't verified yet
        $minPhotos   = setting_int('photos_min_pickup');
        $user        = current_user();

        // The car must be in service, back from the last customer, and not booked by someone else until this return.
        $blocked = handover_problem($b);
        if ($blocked) {
            $errors[] = $blocked;
        }

        if (is_post() && !$errors) {
            $mileage = post('mileage_pickup');
            $km      = to_uint($mileage);
            $place   = locations_on() ? (post_place('pickup_place') ?: $place) : '';
            $tags    = posted_tags(booking_tag_keys('pickup'));
            $errors  = array_merge($errors, tag_conflict_errors($tags));
            if ($needsReview && !isset($_POST['reviewed'])) {
                $errors[] = 'Online booking: tick the box once you have checked the customer\'s original IC/passport and licence.';
            }
            if (chosen_files('photos') < $minPhotos) {
                $errors[] = 'Take at least ' . $minPhotos . ' photo' . ($minPhotos === 1 ? '' : 's') . ' of the car (front, back and both sides).';
            }
            if ($km === null) {
                $errors[] = 'Enter the mileage as a whole number.';
            } elseif ($km < (int) $b['current_mileage']) {
                $errors[] = 'Mileage cannot be lower than the car\'s current mileage (' . number_format((int) $b['current_mileage']) . ' km).';
            }

            if (!$errors) {
                $pdo = db();
                $pdo->beginTransaction();
                // Handing over ends the review flag. Ticking the document check verifies the customer, so their
                // next online bookings can be confirmed instantly.
                $verifiedNow = $unverified && isset($_POST['reviewed']);
                CarRepository::lock($b['car_id']); // checked again: another counter may have handed it over meanwhile
                $blocked = handover_problem($b);
                $ok = !$blocked && BookingRepository::startTrip($km, $id);
                if ($ok) {
                    if ($verifiedNow) {
                        CustomerRepository::markVerified(now(), $user['id'], $b['customer_id']);
                    }
                    CarRepository::setMileage($km, $b['car_id']);
                    if ($place !== '') {
                        BookingRepository::setColumn('pickup_place', $place, $id);
                    }
                    save_booking_tags($id, $tags, booking_tag_keys('pickup'), (int) current_user()['id']);
                    $pdo->commit();
                    [$saved, $photoErrors] = save_booking_photos($id, 'pickup', 'photos', (int) $user['id']);
                    foreach ($photoErrors as $pe) {
                        flash('warning', 'Photo not saved: ' . $pe);
                    }
                    if ($verifiedNow) {
                        log_activity('customer.verified', 'Verified the IC and licence of ' . $b['full_name'] . ' at handover of #' . $id, 'customer', (int) $b['customer_id']);
                    }
                    log_activity('booking.checkout', 'Handed over ' . $b['nickname'] . ' (' . $b['plate_no'] . ') for #' . $id . ' to ' . $b['full_name']
                        . ' at ' . number_format($km) . ' km' . ($place !== '' ? ', ' . $place : '') . ($tags ? '. Marked: ' . tag_labels($tags) : '') . ($saved ? ', ' . $saved . ' photo' . ($saved === 1 ? '' : 's') : ''), 'booking', $id);
                    flash('success', 'Car handed over. The booking is now ongoing.');
                } else {
                    $pdo->rollBack();
                    flash('danger', $blocked ?? 'Booking status changed in the meantime. Please check again.');
                }
                redirect('bookings/view.php?id=' . $id);
            }
        }

        // Maintenance warnings for this car (shown, not blocking).
        $carRow      = CarRepository::currentMileage($b['car_id']);
        $maintAlerts = maintenance_alerts(maintenance_status([$carRow])[(int) $b['car_id']] ?? []);

        $title = 'Hand over car #' . $id;
        view('bookings/checkout', get_defined_vars());
    }
}
