<?php

namespace App\Controllers\Bookings;

use App\Repositories\BookingRequestRepository;

/**
 * Online bookings from the public page: what needs staff action, and history.
 */
final class RequestsController
{
    public function __invoke(): void
    {
        require_login();

        $tabs = ['action' => 'Needs action', 'auto' => 'Confirmed automatically', 'done' => 'Handled', 'all' => 'All'];
        $tab  = isset($tabs[get('tab')]) ? get('tab') : 'action';
        $where = [
            'action' => online_action_where(),
            'auto'   => "r.status = 'approved' AND r.handled_by IS NULL",
            'done'   => "r.status IN ('approved','rejected','cancelled') AND NOT " . online_action_where(),
            'all'    => '1 = 1',
        ][$tab];
        $counts = ['action' => online_waiting_count()];

        $p = paginate((int) BookingRequestRepository::count($where));
        $rows = BookingRequestRepository::page($where, $tab, $p);

        $claims = $tab === 'action' ? claims_pending() : [];

        $title = 'Online bookings';
        view('bookings/requests', get_defined_vars());
    }
}
