<?php

namespace App\Controllers\Pricing;

use App\Repositories\CarRepository;
use App\Repositories\PriceGroupRepository;
use App\Repositories\PriceTierRepository;

/**
 * Admin: price groups. Each has its own packages (price, km included) and fees; every car is in one group.
 * Changes apply to new bookings only; existing bookings keep the price and allowance they were saved with.
 * Every change also updates the terms of use (new version with the new prices).
 */
final class IndexController
{
    public function __invoke(): void
    {
        $user = require_admin();

        $errors = [];
        $groups = price_groups();
        $gid    = isset($groups[(int) get('group')]) ? (int) get('group') : PRICE_GROUP_STANDARD;
        $group  = $groups[$gid];
        $here   = 'pricing/index.php' . ($gid !== PRICE_GROUP_STANDARD ? '?group=' . $gid : '');
        $in     = count($groups) > 1 ? $group['name'] . ': ' : '';
        $typed  = [];

        if (is_post()) {
            terms_current(); // make sure the terms have a version with the prices from BEFORE this change
            $action = post('action');
            $id     = (int) post('id');
            $old    = $id > 0 ? PriceTierRepository::find($id) : null;
            if ($old && (int) $old['group_id'] !== $gid) {
                $old = null;
            }

            if ($action === 'group_add') {
                $name = mb_substr(trim(post('name')), 0, 60);
                if ($name === '') {
                    $errors[] = 'Give the group a name, e.g. SUV.';
                } elseif (PriceGroupRepository::nameTaken($name, 0)) {
                    $errors[] = 'There is already a group with this name.';
                } else {
                    db()->beginTransaction();
                    $new = PriceGroupRepository::copy($name, $gid);
                    db()->commit();
                    price_cache_clear();
                    terms_record_price_change((int) $user['id']);
                    log_activity('pricing.save', 'Added the price group ' . $name . ' (copied from ' . $group['name'] . ')');
                    flash('success', $name . ' starts with the prices of ' . $group['name'] . '. Change them, then choose its cars.');
                    redirect('pricing/index.php?group=' . $new);
                }
            } elseif ($action === 'group_save') {
                $typed = ['name' => mb_substr(trim(post('name')), 0, 60)];
                if ($typed['name'] === '') {
                    $errors[] = 'Give the group a name.';
                } elseif (PriceGroupRepository::nameTaken($typed['name'], $gid)) {
                    $errors[] = 'There is already a group with this name.';
                }
                foreach (['late_fee' => 'Late return', 'extra_km_first' => 'The first part', 'extra_km_rate1' => 'Extra distance', 'extra_km_rate2' => 'Extra distance after that', 'extension_rate' => 'Extra time'] as $k => $l) {
                    $v = $k === 'extra_km_first' ? to_uint(post($k)) : to_money(post($k));
                    if ($v === null || $v < 0 || $v > 20000) {
                        $errors[] = $l . ($k === 'extra_km_first' ? ' must be a whole number, 0 or more.' : ' must be an amount, e.g. 9 or 0.60 (0 = free).');
                    }
                    $typed[$k] = $v ?? post($k);
                }
                if (!$errors) {
                    PriceGroupRepository::update([...array_values($typed), $gid]);
                    price_cache_clear();
                    terms_record_price_change((int) $user['id']);
                    log_activity('pricing.save', 'Fees of ' . $typed['name'] . ': late ' . money($typed['late_fee']) . '/h, extra km ' . extra_km_rule_text(group_rates($gid)) . ', extra time ' . money($typed['extension_rate']) . '/h');
                    flash('success', 'Saved. New bookings use these fees, and the terms of use were updated.');
                    redirect($here);
                }
            } elseif ($action === 'group_cars') {
                $move = array_map('intval', array_filter((array) ($_POST['cars'] ?? []), 'is_scalar'));
                $moved = [];
                foreach (CarRepository::notRetiredGroups() as $c) {
                    if (in_array((int) $c['id'], $move, true) && (int) $c['price_group_id'] !== $gid) {
                        CarRepository::setPriceGroup($gid, $c['id']);
                        $moved[] = $c['nickname'] . ' (' . $c['plate_no'] . ')';
                    }
                }
                if ($moved) {
                    log_activity('pricing.save', 'Moved to the price group ' . $group['name'] . ': ' . implode(', ', $moved));
                }
                flash('success', $moved ? 'Moved to ' . $group['name'] . ': ' . implode(', ', $moved) . '. Bookings already made keep their price.' : 'Nothing changed.');
                redirect($here);
            } elseif ($action === 'group_delete') {
                if ($gid === PRICE_GROUP_STANDARD) {
                    $errors[] = 'The first group can\'t be deleted. You can rename it.';
                } elseif (PriceGroupRepository::countCars($gid)) {
                    $errors[] = 'Move its cars to another group first (retired cars too).';
                } else {
                    db()->beginTransaction();
                    PriceGroupRepository::delete($gid);
                    db()->commit();
                    price_cache_clear();
                    terms_record_price_change((int) $user['id']);
                    log_activity('pricing.delete', 'Deleted the price group ' . $group['name']);
                    flash('success', 'Price group deleted.');
                    redirect('pricing/index.php');
                }
            } elseif ($action === 'delete') {
                if (!$old) {
                    $errors[] = 'That price tier no longer exists.';
                } elseif ((int) PriceTierRepository::count($gid) <= 1) {
                    $errors[] = 'At least one price tier is required.';
                } else {
                    PriceTierRepository::delete($id);
                    price_cache_clear();
                    terms_record_price_change((int) $user['id']);
                    log_activity('pricing.delete', $in . 'Deleted the ' . $old['hours'] . 'h tier (' . money($old['price']) . ')');
                    flash('success', 'Price tier deleted. The terms of use were updated.');
                    redirect($here);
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
                if (!$errors && PriceTierRepository::hoursTaken($gid, $hours, $id)) {
                    $errors[] = 'A tier for ' . $hours . ' hours already exists.';
                }
                if (!$errors) {
                    if ($old) {
                        PriceTierRepository::update($hours, $price, $km, $id);
                        $changed = (int) $old['hours'] !== $hours || $old['price'] !== $price || (int) $old['km_included'] !== $km;
                        if ($changed) {
                            log_activity('pricing.save', $in . 'Changed the ' . $old['hours'] . 'h tier: ' . money($old['price']) . ', ' . number_format((int) $old['km_included'])
                                . ' km → ' . $hours . 'h, ' . money($price) . ', ' . number_format($km) . ' km');
                        }
                        flash('success', $changed ? 'Price tier updated. The terms of use were updated.' : 'Nothing changed.');
                    } else {
                        PriceTierRepository::insert($gid, $hours, $price, $km);
                        log_activity('pricing.save', $in . 'Added a ' . $hours . 'h tier: ' . money($price) . ', ' . number_format($km) . ' km');
                        flash('success', 'Price tier added. The terms of use were updated.');
                    }
                    price_cache_clear();
                    terms_record_price_change((int) $user['id']);
                    redirect($here);
                }
            }
        }

        $tiers = PriceTierRepository::all($gid);

        $cars  = CarRepository::notRetiredGroups();
        $mine  = array_filter($cars, fn($c) => (int) $c['price_group_id'] === $gid);
        $others = array_filter($cars, fn($c) => (int) $c['price_group_id'] !== $gid);
        $outdated = terms_outdated();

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
