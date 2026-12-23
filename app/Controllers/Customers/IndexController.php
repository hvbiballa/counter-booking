<?php

namespace App\Controllers\Customers;

use App\Repositories\CustomerRepository;

/**
 * Customers list: search, filters that answer staff questions (who is out, who owes, whose licence is expiring,
 * who is flagged), sorting, and a quick read of each customer. Money spent is shown to admins only.
 */
final class IndexController
{
    public function __invoke(): void
    {
        require_login();
        $admin = is_admin();

        $filters = [
            'all'     => 'All',
            'out'     => 'Out now',
            'today'   => 'Pickup today',
            'owes'    => 'Owes money',
            'license' => 'Licence expiring',
            'flagged' => 'Flagged',
            'new'     => 'New this month',
        ];
        $sorts = ['name' => 'Name', 'recent' => 'Last visit', 'bookings' => 'Most bookings', 'newest' => 'Newest'];
        if ($admin) {
            $sorts['value'] = 'Most spent';
        }
        $filter = isset($filters[get('f')]) ? get('f') : 'all';
        $sort   = isset($sorts[get('sort')]) ? get('sort') : 'name';
        $search = get('q');

        $licenseLimit = date('Y-m-d', strtotime('+' . LICENSE_WARN_DAYS . ' days'));
        $monthStart   = date('Y-m-01 00:00:00');
        $conds = [
            'out'     => 's.out_now > 0',
            'today'   => 's.today_n > 0',
            'owes'    => 's.owed > 0',
            'license' => 'c.license_expiry <= ' . db()->quote($licenseLimit),
            'flagged' => customer_flag_sql(),
            'new'     => 'c.created_at >= ' . db()->quote($monthStart),
        ];
        $from = 'FROM customers c LEFT JOIN (' . customer_stats_sql() . ') s ON s.customer_id = c.id';

        // Counts for the filter chips (ignoring the search).
        $countSql = [];
        foreach ($conds as $k => $cond) {
            $countSql[] = "SUM($cond) AS `$k`";
        }
        $counts = CustomerRepository::countByFilter($countSql, $from);

        $where  = [];
        $params = [];
        if ($filter !== 'all') {
            $where[] = $conds[$filter];
        }
        if ($search !== '') {
            $where[] = '(c.full_name LIKE ? OR c.id_number LIKE ? OR c.phone LIKE ?)';
            $like    = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $order = [
            'name'     => 'c.full_name',
            'recent'   => 's.last_visit IS NULL, s.last_visit DESC, c.full_name',
            'bookings' => 'COALESCE(s.bookings, 0) DESC, c.full_name',
            'newest'   => 'c.created_at DESC',
            'value'    => 'COALESCE(s.total_value, 0) DESC, c.full_name',
        ][$sort];
        // Most urgent first when looking at a problem list.
        if ($filter === 'license' && $sort === 'name') {
            $order = 'c.license_expiry, c.full_name';
        } elseif ($filter === 'owes' && $sort === 'name') {
            $order = 's.owed DESC, c.full_name';
        }

        $p = paginate((int) CustomerRepository::count($from, $whereSql, $params));
        $customers = CustomerRepository::page($from, $whereSql, $order, $p, $params);

        $query = fn(array $over) => '?' . http_build_query(array_merge(['f' => $filter, 'sort' => $sort, 'q' => $search], $over));

        $title = 'Customers';
        view('customers/index', get_defined_vars());
    }
}
