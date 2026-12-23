<?php

namespace App\Controllers\Promotions;

use App\Repositories\PromotionRepository;

/**
 * Admin: create / edit a promo code. Promos are deactivated, not deleted.
 */
final class EditController
{
    public function __invoke(): void
    {
        require_admin();

        $id     = (int) get('id');
        $isEdit = $id > 0;

        $promo = ['code' => '', 'name' => '', 'type' => 'percent', 'value' => '', 'start_date' => today(), 'end_date' => '',
                  'max_uses' => null, 'max_uses_per_customer' => null, 'is_active' => 1];
        if ($isEdit) {
            $promo = PromotionRepository::find($id);
            if (!$promo) {
                abort(404, 'Promotion not found.');
            }
        }

        $errors = [];

        if (is_post()) {
            $promo['code']       = normalize_promo_code(post('code'));
            $promo['name']       = post('name');
            $promo['type']       = post('type') === 'fixed' ? 'fixed' : 'percent';
            $promo['value']      = post('value');
            $promo['start_date'] = post('start_date');
            $promo['end_date']   = post('end_date');
            $promo['max_uses']   = post('max_uses');
            $promo['max_uses_per_customer'] = post('max_uses_per_customer');
            $promo['is_active']  = isset($_POST['is_active']) ? 1 : 0;

            if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $promo['code'])) {
                $errors[] = 'Code must be 3–30 characters: letters, numbers, dash or underscore.';
            } elseif (PromotionRepository::codeTaken($promo['code'], $id)) {
                $errors[] = 'This code already exists.';
            }
            if ($promo['name'] === '') {
                $errors[] = 'Name is required.';
            }
            $value = to_money($promo['value']);
            if ($value === null || (float) $value <= 0) {
                $errors[] = 'Enter a valid discount value.';
            } elseif ($promo['type'] === 'percent' && (float) $value > 100) {
                $errors[] = 'Percent discount cannot be more than 100.';
            }
            $start = parse_date($promo['start_date']);
            $end   = parse_date($promo['end_date']);
            if (!$start || !$end) {
                $errors[] = 'Enter valid start and end dates.';
            } elseif ($end < $start) {
                $errors[] = 'End date must be on or after the start date.';
            }
            $maxUses = $promo['max_uses'] === '' ? null : to_uint($promo['max_uses']);
            $maxPer  = $promo['max_uses_per_customer'] === '' ? null : to_uint($promo['max_uses_per_customer']);
            if (($promo['max_uses'] !== '' && !$maxUses) || ($promo['max_uses_per_customer'] !== '' && !$maxPer)) {
                $errors[] = 'Usage limits must be whole numbers of 1 or more, or left empty for unlimited.';
            }

            if (!$errors) {
                $params = [$promo['code'], $promo['name'], $promo['type'], $value, $start, $end, $maxUses, $maxPer, $promo['is_active']];
                if ($isEdit) {
                    PromotionRepository::update(array_merge($params, [$id]));
                    log_activity('promo.edit', 'Edited promo code ' . $promo['code'] . ' (' . promo_label(['type' => $promo['type'], 'value' => $value]) . ', ' . ($promo['is_active'] ? 'active' : 'inactive') . ')', 'promo', $id);
                    flash('success', 'Promotion updated.');
                } else {
                    PromotionRepository::insert($params);
                    log_activity('promo.create', 'Added promo code ' . $promo['code'] . ' (' . promo_label(['type' => $promo['type'], 'value' => $value]) . ')', 'promo', (int) db()->lastInsertId());
                    flash('success', 'Promotion added.');
                }
                redirect('promotions/index.php');
            }
        }

        $title = $isEdit ? 'Edit promo' : 'Add promo';
        view('promotions/edit', get_defined_vars());
    }
}
