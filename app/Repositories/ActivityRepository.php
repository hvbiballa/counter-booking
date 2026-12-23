<?php

namespace App\Repositories;

/** SQL for activity data used by the controllers. */
final class ActivityRepository
{
    public static function count($whereSql, array $params): mixed
    {
        return q("SELECT COUNT(*) FROM activity_log a $whereSql", $params)->fetchColumn();
    }

    public static function page($whereSql, $p, array $params): array
    {
        return q(
            "SELECT a.*, u.name AS user_name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id
            $whereSql ORDER BY a.created_at DESC, a.id DESC LIMIT {$p['per']} OFFSET {$p['offset']}",
            $params
        )->fetchAll();
    }

    public static function summaryByUser($sumWhere, array $params): array
    {
        return q(
            'SELECT u.id, u.name, COUNT(a.id) AS n, MAX(a.created_at) AS last_at,
                  SUM(a.action = \'booking.create\') AS bookings, SUM(a.action = \'payment.record\') AS payments,
                  SUM(a.action = \'auth.login_failed\') AS failed
             FROM activity_log a JOIN users u ON u.id = a.user_id
            WHERE ' . implode(' AND ', $sumWhere) . '
            GROUP BY u.id ORDER BY n DESC',
            $params
        )->fetchAll();
    }

    public static function failedUnknownLogins($createdAtFrom, $createdAtBefore): mixed
    {
        return q("SELECT COUNT(*) FROM activity_log a WHERE a.user_id IS NULL AND a.action = 'auth.login_failed' AND a.created_at >= ? AND a.created_at < ?", [$createdAtFrom, $createdAtBefore])->fetchColumn();
    }

    public static function resetRequestsFromIpSince($ip, $createdAtAfter): mixed
    {
        return q("SELECT COUNT(*) FROM activity_log WHERE action = 'customer.reset_request' AND ip = ? AND created_at > ?", [$ip, $createdAtAfter])->fetchColumn();
    }

    public static function signupsFromIpSince($ip, $createdAtAfter): mixed
    {
        return q("SELECT COUNT(*) FROM activity_log WHERE action = 'customer.signup' AND ip = ? AND created_at > ?", [$ip, $createdAtAfter])->fetchColumn();
    }
}
