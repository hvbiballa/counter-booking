<?php

namespace App\Repositories;

/** SQL for payment data used by the controllers. */
final class PaymentRepository
{
    public static function setAmount($amount, $id): void
    {
        q('UPDATE payments SET amount = ? WHERE id = ?', [$amount, $id]);
    }

    public static function cashBetween($paidAtFrom, $paidAtBefore): array
    {
        return q(
            "SELECT pay.paid_at AS at, pay.amount, pay.booking_id, c.full_name, pay.kind AS what, u.name AS by_name
             FROM payments pay JOIN bookings b ON b.id = pay.booking_id JOIN customers c ON c.id = b.customer_id JOIN users u ON u.id = pay.recorded_by
            WHERE pay.method = 'cash' AND pay.paid_at >= ? AND pay.paid_at < ?",
            [$paidAtFrom, $paidAtBefore]
        )->fetchAll();
    }

    public static function totalForCustomer($customerId): mixed
    {
        return q('SELECT COALESCE(SUM(pay.amount), 0) FROM payments pay JOIN bookings b ON b.id = pay.booking_id WHERE pay.kind IN ' . INCOME_KINDS_SQL . ' AND b.customer_id = ?', [$customerId])->fetchColumn();
    }


    public static function count($from, $whereSql, array $params): mixed
    {
        return q("SELECT COUNT(*) $from $whereSql", $params)->fetchColumn();
    }

    public static function page($from, $whereSql, $p, array $params): array
    {
        return q("SELECT x.* $from $whereSql ORDER BY x.paid_at DESC LIMIT {$p['per']} OFFSET {$p['offset']}", $params)->fetchAll();
    }
}
