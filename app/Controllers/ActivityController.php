<?php

namespace App\Controllers;

use App\Repositories\ActivityRepository;
use App\Repositories\UserRepository;

/**
 * Admin: activity log - who did what, and when.
 */
final class ActivityController
{
    public function __invoke(): void
    {
        require_admin();

        $users   = UserRepository::allForFilter();
        $userId  = (int) get('user');
        $group   = isset(activity_groups()[get('group')]) ? get('group') : '';
        $from    = parse_date(get('from')) ?? date('Y-m-d', strtotime('-6 days'));
        $to      = parse_date(get('to')) ?? today();
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $search  = get('q');

        $where  = ['a.created_at >= ?', 'a.created_at < ?'];
        $params = [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'];
        if ($userId) {
            $where[]  = 'a.user_id = ?';
            $params[] = $userId;
        }
        if ($group !== '') {
            $actions = array_keys(array_filter(activity_actions(), fn($a) => $a[2] === $group));
            $where[] = 'a.action IN (' . implode(',', array_fill(0, count($actions), '?')) . ')';
            array_push($params, ...$actions);
        }
        if ($search !== '') {
            $where[]  = 'a.summary LIKE ?';
            $params[] = '%' . $search . '%';
        }
        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $p = paginate((int) ActivityRepository::count($whereSql, $params), 50);
        $rows = ActivityRepository::page($whereSql, $p, $params);

        // Per-person summary for the same filters (without the person filter).
        $sumWhere  = $where;
        $sumParams = $params;
        if ($userId) {
            $idx = array_search('a.user_id = ?', $sumWhere, true);
            unset($sumWhere[$idx]);
            $sumParams = array_values(array_diff_key($sumParams, [2 => true]));
        }
        $summary = ActivityRepository::summaryByUser($sumWhere, $sumParams);
        $failedUnknown = (int) ActivityRepository::failedUnknownLogins($params[0], $params[1]);

        $actionsMeta = activity_actions();

        $title = 'Activity';
        view('activity', get_defined_vars());
    }
}
