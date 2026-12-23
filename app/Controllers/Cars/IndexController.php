<?php

namespace App\Controllers\Cars;

use App\Repositories\CarRepository;

/**
 * Cars list. Staff can view; only admin can add or edit.
 */
final class IndexController
{
    public function __invoke(): void
    {
        require_login();

        $status = get('status');
        $where  = '';
        $params = [];
        if (isset(car_statuses()[$status])) {
            $where    = 'WHERE status = ?';
            $params[] = $status;
        } else {
            $status = '';
            $where  = "WHERE status <> 'retired'";
        }

        $cars  = CarRepository::list($where, $params);
        $maint = maintenance_status($cars);
        $admin = is_admin();

        $title = 'Cars';
        $wide = true;
        view('cars/index', get_defined_vars());
    }
}
