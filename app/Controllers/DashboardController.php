<?php

namespace App\Controllers;

use App\Repositories\BookingRepository;
use App\Repositories\CarRepository;
use App\Repositories\CashRepository;
use App\Repositories\ChargeRepository;

/**
 * Dashboard: what needs attention today.
 */
final class DashboardController
{
    public function __invoke(): void
    {
        $user = require_login();

        $now      = now();
        $dayEnd   = today() . ' 23:59:59';
        $from     = 'FROM bookings b JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id';
        $cols     = 'SELECT ' . BOOKING_LIST_COLUMNS . ' ' . $from;

        // Overdue returns first, they need action now.
        $overdue = BookingRepository::overdueList($cols, $now);
        // Pickups: confirmed, due today or already late.
        $pickups = BookingRepository::pickupsUntil($cols, $dayEnd);
        // Returns due later today (not yet overdue).
        $returns = BookingRepository::returnsBetween($cols, $now, $dayEnd);
        // Unpaid after the car was handed over.
        $unpaid  = BookingRepository::unpaidList($cols);

        $outNow      = (int) BookingRepository::countOngoing();
        $unpaidCount = (int) BookingRepository::countUnpaid();
        $activeCars  = (int) CarRepository::countActive();

        // Maintenance due soon or overdue (cars that are not retired).
        $maintCars = CarRepository::notRetiredMileages();
        $maintDue  = [];
        foreach (maintenance_status($maintCars) as $carId => $items) {
            foreach (maintenance_alerts($items) as $a) {
                $maintDue[] = ['car' => current(array_filter($maintCars, fn($c) => (int) $c['id'] === $carId))] + $a;
            }
        }
        usort($maintDue, fn($a, $b) => ($b['state'] === 'overdue') <=> ($a['state'] === 'overdue'));

        // Car documents (road tax, insurance) expiring or expired.
        $docDue = [];
        foreach (CarRepository::notRetiredDocuments() as $c) {
            foreach (car_document_alerts($c) as $text) {
                $docDue[] = ['car' => $c, 'text' => $text];
            }
        }
        // Things the automation can't do alone.
        $onlineWaiting = online_waiting_count();
        $chargesDue    = ChargeRepository::dueTotals();
        $toMove        = cars_to_move();
        $yesterday     = date('Y-m-d', strtotime('-1 day'));
        $cashUnclosed  = cash_expected($yesterday) > 0 && !CashRepository::isClosed($yesterday);
        $cronLate      = is_admin() && (setting('cron_last_run') === '' || strtotime(setting('cron_last_run')) < time() - 3 * 3600);

        $hour     = (int) date('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

        $title = 'Dashboard';
        $wide  = true;
        view('dashboard', get_defined_vars());
    }
}
