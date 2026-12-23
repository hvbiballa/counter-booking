<?php

namespace App\Controllers\Cars;

use App\Repositories\BookingRepository;
use App\Repositories\CarRepository;
use App\Repositories\ChargeRepository;
use App\Repositories\ExpenseRepository;
use App\Repositories\MaintenanceRepository;

/**
 * Car page. Everyone: basic info, maintenance reminders and recording maintenance.
 * Staff also see the records they entered in the last MAINT_STAFF_EDIT_HOURS hours, to fix mistakes.
 * Admin: full maintenance history, costs, editing and deleting.
 */
final class ViewController
{
    public function __invoke(): void
    {
        require_login();
        $admin = is_admin();

        $id  = (int) get('id');
        $car = CarRepository::find($id);
        if (!$car) {
            abort(404, 'Car not found.');
        }

        $items  = maintenance_status([$car])[$id] ?? [];
        $alerts = maintenance_alerts($items);

        $upcoming = BookingRepository::currentAndUpcomingForCar($id);

        // History (admin only)
        $filter  = get('type');
        $history = [];
        $totals  = ['all' => 0.0, 'count' => 0];
        if ($admin) {
            $where  = 'm.car_id = ?';
            $params = [$id];
            if (isset(maintenance_types()[$filter])) {
                $where   .= ' AND m.type = ?';
                $params[] = $filter;
            } else {
                $filter = '';
            }
            $history = MaintenanceRepository::history($where, $params);
            $sum = MaintenanceRepository::totalsForCar($id);
            $totals = ['all' => (float) $sum['total'], 'count' => (int) $sum['n']];
            $expenses = ExpenseRepository::forCar($id);
            $income   = (float) BookingRepository::incomeForCar($id)
                      + (float) ChargeRepository::incomeForCar($id);
            $expenseTotal = array_sum(array_map(fn($e) => (float) $e['amount'], $expenses));
        }
        $docAlerts = car_document_alerts($car);

        /** Link to record the next service for a reminder card. */
        $recordLink = function (array $i) use ($id): string {
            if ($i['key'] === 'oil') {
                return url('cars/maintenance.php?car_id=' . $id . '&type=oil');
            }
            if (str_starts_with($i['key'], 'tyre_')) {
                return url('cars/maintenance.php?car_id=' . $id . '&type=tyre&position=' . substr($i['key'], 5));
            }
            return url('cars/maintenance.php?car_id=' . $id . '&type=custom&title=' . rawurlencode($i['label']));
        };

        $title = $car['nickname'];
        view('cars/view', get_defined_vars());
    }
}
