<?php

namespace App\Controllers\Api;

use App\Repositories\BookingRepository;

/**
 * Live price + availability preview for the booking form (JSON).
 */
final class QuoteController
{
    public function __invoke(): void
    {
        if (!current_user()) {
            json_out(['error' => 'Not logged in'], 401);
        }

        $quote = build_quote([
            'customer_id' => to_uint(get('customer_id')),
            'car_id'      => to_uint(get('car_id')),
            'pickup_at'   => parse_dt_local(get('pickup')),
            'hours'       => to_uint(get('hours')),
            'promo_code'  => get('promo_code'),
            'booking_id'  => (int) get('booking_id'),
            'car_price'    => get('car_price'),
            'pickup_place' => place_input(get('pickup_place'), get('pickup_place_other')),
            'return_place' => place_input(get('return_place'), get('return_place_other')),
        ]);

        $pickup = parse_dt_local(get('pickup'));
        $hours  = to_uint(get('hours'));
        $gap    = rental_gap_minutes();
        $close  = ($gap && $pickup && $hours && $hours <= 720) ? busy_car_ids($pickup, add_hours($pickup, $hours), (int) get('booking_id'), $gap) : [];
        $busy   = ($pickup && $hours && $hours <= 720) ? busy_car_ids($pickup, add_hours($pickup, $hours), (int) get('booking_id')) : [];

        // A paid booking whose price would change: the form asks what to do about the difference.
        $change = null;
        $old = get('booking_id') !== '' ? BookingRepository::findPaid((int) get('booking_id')) : null;
        if ($old && $quote['final_price'] !== null && !$quote['same_price']) {
            $settled = booking_price_settled($old);
            $diff = round((float) $quote['final_price'] - $settled, 2);
            if (abs($diff) >= 0.01) {
                $change = ['old' => money($settled), 'new' => money($quote['final_price']), 'diff' => money(abs($diff)), 'up' => $diff > 0];
            }
        }

        json_out([
            'change'        => $change,
            'car_place'     => $quote['car_place'],
            'price_choice'  => $quote['price_choice'] ? array_map(fn($v) => $v === null ? '–' : money($v), $quote['price_choice']) : null,
            'busy_car_ids'  => $busy,
            'close_car_ids' => array_values(array_diff($close, $busy)), // free, but inside the gap between rentals
            'errors'        => $quote['errors'],
            'warnings'      => array_values($quote['warnings']),
            'return_at'     => $quote['return_at'] ? format_datetime($quote['return_at']) : null,
            'base_price'    => $quote['base_price'] !== null ? money($quote['base_price']) : null,
            'breakdown'     => $quote['breakdown'],
            'covered_hours' => $quote['covered_hours'],
            'km_allowance'  => $quote['km_allowance'] !== null ? number_format($quote['km_allowance']) . ' km' : null,
            'surcharge'     => (float) $quote['surcharge'] > 0 ? money($quote['surcharge']) : null,
            'surcharge_label' => (float) $quote['surcharge'] > 0 && $pickup ? date('l', strtotime($pickup)) . ' +' . rtrim(rtrim(number_format($quote['surcharge_pct'], 1), '0'), '.') . '%' : null,
            'promo'         => $quote['promotion'] ? $quote['promotion']['code'] . ' (' . promo_label($quote['promotion']) . ')' : null,
            'discount'      => money($quote['discount']),
            'final_price'   => $quote['final_price'] !== null ? money($quote['final_price']) : null,
            'conflicts'     => array_map(fn($c) => '#' . $c['id'] . ' ' . $c['full_name'] . ': '
                . format_dt_short($c['pickup_at']) . ' → ' . format_dt_short($c['return_at']), $quote['conflicts']),
        ]);
    }
}
