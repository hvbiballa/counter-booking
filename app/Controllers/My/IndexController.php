<?php

namespace App\Controllers\My;

use App\Repositories\BookingRepository;
use App\Repositories\BookingRequestRepository;
use App\Repositories\ChargeRepository;

/**
 * Customer account home: bookings waiting for confirmation, upcoming and current rentals, history.
 */
final class IndexController
{
    public function __invoke(): void
    {
        $publicPage = true;
        $me = require_customer();
        $id = (int) $me['id'];

        $waiting = BookingRequestRepository::openForCustomer($id);
        $active  = BookingRepository::activeForCustomer($id);
        $past    = BookingRepository::pastForCustomer($id);
        $owed    = (float) BookingRepository::owedByCustomer($id)
                 + (float) ChargeRepository::owedByCustomer($id);
        [$lic, $licDays] = license_state($me['license_expiry']);

        $row = function (array $b, string $link, string $badge, string $extra = ''): string {
            return '<a class="list-group-item list-group-item-action py-3" href="' . e($link) . '">'
                . '<div class="d-flex justify-content-between align-items-start gap-2"><div class="min-w-0">'
                . '<div class="fw-semibold">' . e(format_range($b['pickup_at'], $b['return_at'])) . '</div>'
                . '<div class="small text-body-secondary">' . e($b['model']) . (car_nickname($b) !== '' ? ' (' . e(car_nickname($b)) . ')' : '') . ', ' . e(hours_label((int) $b['duration_hours'])) . $extra . '</div>'
                . '</div><div class="text-end">' . $badge . '<div class="fw-semibold mt-1">' . money($b['final_price'] ?? $b['quoted_price']) . '</div></div></div></a>';
        };

        // The booking that matters most right now: the car they have, or the next pickup.
        $next = $active[0] ?? null;
        foreach ($active as $b) {
            if ($b['status'] === 'ongoing') {
                $next = $b;
                break;
            }
        }
        $rest = array_values(array_filter($active, fn($b) => !$next || $b['id'] !== $next['id']));
        $when = function (string $at): string {
            $s = strtotime($at) - time();
            if ($s < 0) {
                return 'passed';
            }
            if ($s < 3600) {
                return 'in ' . max(1, (int) round($s / 60)) . ' min';
            }
            if ($s < 86400) {
                return 'in ' . (int) round($s / 3600) . ' h';
            }
            $d = (int) round($s / 86400);
            return 'in ' . $d . ' day' . ($d === 1 ? '' : 's');
        };

        $title = 'My bookings';
        view('my/index', get_defined_vars());
    }
}
