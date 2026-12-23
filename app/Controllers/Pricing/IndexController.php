<?php

namespace App\Controllers\Pricing;

use App\Repositories\PriceTierRepository;

/**
 * Admin: price tiers (same for all cars) and their distance allowance.
 * Changes apply to new bookings only; existing bookings keep the price and allowance they were saved with.
 * Every change also updates the terms of use (new version with the new prices).
 */
final class IndexController
{
    public function __invoke(): void
    {
        $user = require_admin();

        $errors = [];

        if (is_post()) {
            terms_current(); // make sure the terms have a version with the prices from BEFORE this change
            $action = post('action');
            $id     = (int) post('id');
            $old    = $id > 0 ? PriceTierRepository::find($id) : null;

            if ($action === 'delete') {
                if (!$old) {
                    $errors[] = 'That price tier no longer exists.';
                } elseif ((int) PriceTierRepository::count() <= 1) {
                    $errors[] = 'At least one price tier is required.';
                } else {
                    PriceTierRepository::delete($id);
                    terms_record_price_change((int) $user['id']);
                    log_activity('pricing.delete', 'Deleted the ' . $old['hours'] . 'h tier (' . money($old['price']) . ')');
                    flash('success', 'Price tier deleted. The terms of use were updated.');
                    redirect('pricing/index.php');
                }
            } elseif ($action === 'save') {
                $hours = to_uint(post('hours'));
                $price = to_money(post('price'));
                $km    = to_uint(post('km_included'));
                if ($hours === null || $hours < 1 || $hours > 720) {
                    $errors[] = 'Hours must be a whole number between 1 and 720.';
                }
                if ($price === null || (float) $price <= 0) {
                    $errors[] = 'Enter a valid price, e.g. 40 or 40.00.';
                }
                if ($km === null || $km < 1 || $km > 20000) {
                    $errors[] = 'Km included must be a whole number between 1 and 20,000.';
                }
                if (!$errors && PriceTierRepository::hoursTaken($hours, $id)) {
                    $errors[] = 'A tier for ' . $hours . ' hours already exists.';
                }
                if (!$errors) {
                    if ($old) {
                        PriceTierRepository::update($hours, $price, $km, $id);
                        $changed = (int) $old['hours'] !== $hours || $old['price'] !== $price || (int) $old['km_included'] !== $km;
                        if ($changed) {
                            log_activity('pricing.save', 'Changed the ' . $old['hours'] . 'h tier: ' . money($old['price']) . ', ' . number_format((int) $old['km_included'])
                                . ' km → ' . $hours . 'h, ' . money($price) . ', ' . number_format($km) . ' km');
                        }
                        flash('success', $changed ? 'Price tier updated. The terms of use were updated.' : 'Nothing changed.');
                    } else {
                        PriceTierRepository::insert($hours, $price, $km);
                        log_activity('pricing.save', 'Added a ' . $hours . 'h tier: ' . money($price) . ', ' . number_format($km) . ' km');
                        flash('success', 'Price tier added. The terms of use were updated.');
                    }
                    terms_record_price_change((int) $user['id']);
                    redirect('pricing/index.php');
                }
            }
        }

        $tiers = PriceTierRepository::all();

        // Price calculator
        $calcHours = to_uint(get('calc'));
        $calc = null;
        $calcErr = '';
        if ($calcHours && $calcHours <= 720 && $tiers) {
            if ($calcHours < min_rental_hours($tiers)) {
                $calcErr = 'The shortest rental is ' . format_hours(min_rental_hours($tiers)) . '.';
            } else {
                $calc = calculate_price($calcHours, $tiers);
            }
        }

        // A longer tier should include more km than a shorter one.
        $kmWarnings = [];
        $top = null;
        foreach ($tiers as $t) {
            if ($top && (int) $t['km_included'] <= (int) $top['km_included']) {
                $kmWarnings[] = 'The ' . $t['hours'] . 'h tier includes ' . number_format((int) $t['km_included']) . ' km, not more than the ' . $top['hours'] . 'h tier (' . number_format((int) $top['km_included'])
                    . ' km).' . ((int) $t['km_included'] < (int) $top['km_included'] ? ' Until you change it, ' . $t['hours'] . 'h bookings get ' . number_format((int) $top['km_included']) . ' km.' : '');
            } else {
                $top = $t;
            }
        }

        $title = 'Pricing';
        view('pricing/index', get_defined_vars());
    }
}
