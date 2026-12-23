<?php

namespace App\Controllers\Bookings;

use App\Repositories\BookingRepository;

/**
 * Bookings list with filters.
 */
final class IndexController
{
    public function __invoke(): void
    {
        require_login();

        $tabs = [
            'active'    => 'Active',
            'upcoming'  => 'Upcoming',
            'completed' => 'Completed',
            'unpaid'    => 'Unpaid',
            'cancelled' => 'Cancelled / no-show',
            'all'       => 'All',
        ];
        $tab    = isset($tabs[get('tab')]) ? get('tab') : 'active'; // old links (e.g. tab=ongoing) land on Active

        // Active = cars out now + today's pickups (and earlier pickups not handed over yet).
        $activeSql = "(b.status = 'ongoing' OR (b.status = 'confirmed' AND b.pickup_at < ?))";
        $tomorrow  = date('Y-m-d', strtotime('+1 day')) . ' 00:00:00';
        $search = get('q');
        $date   = parse_date(get('date')) ?? '';

        $where  = [];
        $params = [];
        $order  = 'b.pickup_at DESC';
        switch ($tab) {
            case 'active':
                $where[]  = $activeSql;
                $params[] = $tomorrow;
                $order    = "CASE WHEN b.status = 'ongoing' THEN b.return_at ELSE b.pickup_at END ASC";
                break;
            case 'upcoming':
                $where[] = "b.status = 'confirmed'";
                $order   = 'b.pickup_at ASC';
                break;
            case 'completed':
                $where[] = "b.status = 'completed'";
                break;
            case 'unpaid':
                // Rental not paid, or extra charges (late fee, fuel, saman...) not collected.
                $where[] = "((b.payment_status = 'unpaid' AND b.status IN ('confirmed','ongoing','completed'))
                    OR EXISTS (SELECT 1 FROM booking_charges ch WHERE ch.booking_id = b.id AND ch.waived = 0 AND ch.paid_at IS NULL))";
                break;
            case 'cancelled':
                $where[] = "b.status IN ('cancelled','no_show')";
                break;
        }
        if ($search !== '') {
            // Name, IC, plate, car, booking number (#12) or the customer's booking reference (K7Q2M9AB).
            $where[] = '(c.full_name LIKE ? OR c.id_number LIKE ? OR car.plate_no LIKE ? OR car.nickname LIKE ? OR b.id = ? OR b.ref_code = ?)';
            $like    = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, ctype_digit(ltrim($search, '#')) ? (int) ltrim($search, '#') : 0, strtoupper(trim($search)));
        }
        if ($date !== '') {
            // Bookings active on that day (pickup before end of day and return after start of day).
            $where[] = 'b.pickup_at < ? AND b.return_at > ?';
            array_push($params, $date . ' 23:59:59', $date . ' 00:00:00');
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $from     = 'FROM bookings b JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id';

        $total = (int) BookingRepository::count($from, $whereSql, $params);

        // Every chip starts short: 5 bookings, or as many as there are active bookings if that's more.
        // "Load all" (full=1) switches to the normal paged list. Searching shows every match.
        $short = get('full') !== '1' && $search === '' && $date === '';
        if ($short) {
            $activeCount = (int) BookingRepository::countActive($activeSql, $tomorrow);
            $limit = max(5, $activeCount);
            $p = ['page' => 1, 'pages' => 1, 'per' => $limit, 'offset' => 0, 'total' => $total];
        } else {
            $p = paginate($total);
        }
        $bookings = BookingRepository::page($from, $whereSql, $order, $p, $params);

        $title = 'Bookings';
        view('bookings/index', get_defined_vars());
    }
}
