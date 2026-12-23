<?php

namespace App\Repositories;

/** SQL for report data used by the controllers. */
final class ReportRepository
{
    public static function exportRows($pickupAtFrom, $pickupAtBefore): array
    {
        return q(
            "SELECT b.id, b.pickup_at, b.return_at, b.duration_hours, b.status, c.full_name, c.phone,
                  car.nickname, car.plate_no, b.base_price, b.price_breakdown, p.code AS promo_code, b.discount,
                  b.final_price, b.payment_status, b.paid_amount, b.refunded_amount, b.deposit_held, pay.methods, pay.paid_at, b.mileage_pickup, b.mileage_return,
                  b.rating, COALESCE(u.name, 'Online') AS created_by
             FROM bookings b
             JOIN customers c ON c.id = b.customer_id
             JOIN cars car ON car.id = b.car_id
             LEFT JOIN users u ON u.id = b.created_by
             LEFT JOIN promotions p ON p.id = b.promotion_id
             LEFT JOIN (SELECT booking_id, GROUP_CONCAT(DISTINCT method ORDER BY method) AS methods, MAX(paid_at) AS paid_at
                          FROM payments WHERE kind = 'rental' GROUP BY booking_id) pay ON pay.booking_id = b.id
            WHERE b.pickup_at >= ? AND b.pickup_at < ?
            ORDER BY b.pickup_at",
            [$pickupAtFrom, $pickupAtBefore]
        )->fetchAll();
    }

    public static function moneyInTotals($moneyIn, $paidAtFrom, $paidAtBefore): mixed
    {
        return q("SELECT COUNT(CASE WHEN amount >= 0 THEN 1 END) AS n, COALESCE(SUM(amount), 0) AS total, COALESCE(-SUM(CASE WHEN amount < 0 THEN amount END), 0) AS refunds FROM $moneyIn WHERE paid_at >= ? AND paid_at < ?", [$paidAtFrom, $paidAtBefore])->fetch();
    }

    public static function chargesTotal($paidAtFrom, $paidAtBefore): mixed
    {
        return q('SELECT COALESCE(SUM(amount), 0) FROM booking_charges WHERE paid_at >= ? AND paid_at < ? AND waived = 0', [$paidAtFrom, $paidAtBefore])->fetchColumn();
    }

    /** Deposits customers have with us right now (not income). */
    public static function depositsHeld(): mixed
    {
        return q('SELECT COALESCE(SUM(deposit_held), 0) FROM bookings')->fetchColumn();
    }

    public static function moneyInByMethod($moneyIn, $paidAtFrom, $paidAtBefore): array
    {
        return q("SELECT method, COUNT(*) AS n, SUM(amount) AS total FROM $moneyIn WHERE paid_at >= ? AND paid_at < ? GROUP BY method", [$paidAtFrom, $paidAtBefore])->fetchAll();
    }

    public static function moneyInByBucket($bucketSql, $moneyIn, $paidAtFrom, $paidAtBefore): array
    {
        return q("SELECT $bucketSql AS bucket, SUM(amount) AS total FROM $moneyIn WHERE paid_at >= ? AND paid_at < ? GROUP BY bucket", [$paidAtFrom, $paidAtBefore])->fetchAll();
    }

    public static function bookingsByStatus($pickupAtFrom, $pickupAtBefore): array
    {
        return q('SELECT status, COUNT(*) AS n FROM bookings WHERE pickup_at >= ? AND pickup_at < ? GROUP BY status', [$pickupAtFrom, $pickupAtBefore])->fetchAll();
    }

    public static function bookingTotals($pickupAtFrom, $pickupAtBefore): mixed
    {
        return q(
            "SELECT COUNT(*) AS n, COALESCE(SUM(final_price), 0) AS value, COALESCE(SUM(discount), 0) AS discount,
                  COALESCE(SUM(duration_hours), 0) AS hours,
                  COALESCE(SUM(CASE WHEN payment_status = 'unpaid' AND status IN ('ongoing','completed') THEN final_price - paid_amount END), 0) AS owed
             FROM bookings
            WHERE pickup_at >= ? AND pickup_at < ? AND status <> 'cancelled'",
            [$pickupAtFrom, $pickupAtBefore]
        )->fetch();
    }

    public static function overAllowanceCount($pickupAtFrom, $pickupAtBefore): mixed
    {
        return q(
            "SELECT COUNT(*) FROM bookings
            WHERE pickup_at >= ? AND pickup_at < ? AND status = 'completed'
              AND km_allowance IS NOT NULL AND mileage_return - mileage_pickup > km_allowance",
            [$pickupAtFrom, $pickupAtBefore]
        )->fetchColumn();
    }

    public static function owedNow(): mixed
    {
        return q(
            "SELECT COUNT(*) AS n, COALESCE(SUM(final_price - paid_amount), 0) AS total FROM bookings
            WHERE payment_status = 'unpaid' AND status IN ('ongoing','completed')"
        )->fetch();
    }

    public static function hoursByCar($rangeStart, $rangeEnd, $pickupAtBefore, $returnAtAfter): array
    {
        return q(
            "SELECT car_id,
                  SUM(GREATEST(0, TIMESTAMPDIFF(MINUTE, GREATEST(pickup_at, ?), LEAST(return_at, ?)))) / 60 AS hours_in_range
             FROM bookings
            WHERE status IN ('confirmed','ongoing','completed') AND pickup_at < ? AND return_at > ?
            GROUP BY car_id",
            [$rangeStart, $rangeEnd, $pickupAtBefore, $returnAtAfter]
        )->fetchAll();
    }

    public static function bookingsByCar($pickupAtFrom, $pickupAtBefore): array
    {
        return q(
            "SELECT car_id, COUNT(*) AS n, SUM(final_price) AS value,
                  SUM(CASE WHEN mileage_return IS NOT NULL THEN mileage_return - mileage_pickup ELSE 0 END) AS km
             FROM bookings
            WHERE pickup_at >= ? AND pickup_at < ? AND status <> 'cancelled'
            GROUP BY car_id",
            [$pickupAtFrom, $pickupAtBefore]
        )->fetchAll();
    }

    public static function maintenanceByCar($serviceDateFrom, $serviceDateTo): array
    {
        return q('SELECT car_id, COUNT(*) AS n, SUM(cost) AS cost FROM car_maintenance WHERE service_date >= ? AND service_date <= ? GROUP BY car_id', [$serviceDateFrom, $serviceDateTo])->fetchAll();
    }

    public static function maintenanceByType($serviceDateFrom, $serviceDateTo): array
    {
        return q('SELECT type, COUNT(*) AS n, SUM(cost) AS cost FROM car_maintenance WHERE service_date >= ? AND service_date <= ? GROUP BY type', [$serviceDateFrom, $serviceDateTo])->fetchAll();
    }

    public static function expensesByCar($expenseDateFrom, $expenseDateTo): array
    {
        return q('SELECT car_id, SUM(amount) AS t FROM car_expenses WHERE expense_date >= ? AND expense_date <= ? GROUP BY car_id', [$expenseDateFrom, $expenseDateTo])->fetchAll();
    }

    public static function cars(): array
    {
        return q('SELECT id, nickname, plate_no, status FROM cars ORDER BY nickname')->fetchAll();
    }

    public static function promotions($pickupAtFrom, $pickupAtBefore): array
    {
        return q(
            "SELECT p.code, p.type, p.value, COUNT(*) AS uses, SUM(b.discount) AS discount, SUM(b.final_price) AS booked_value
             FROM bookings b JOIN promotions p ON p.id = b.promotion_id
            WHERE b.pickup_at >= ? AND b.pickup_at < ? AND b.status <> 'cancelled'
            GROUP BY p.id ORDER BY uses DESC",
            [$pickupAtFrom, $pickupAtBefore]
        )->fetchAll();
    }

    public static function topCustomers($pickupAtFrom, $pickupAtBefore): array
    {
        return q(
            "SELECT c.id, c.full_name, COUNT(*) AS n, SUM(b.duration_hours) AS hours, SUM(b.final_price) AS value
             FROM bookings b JOIN customers c ON c.id = b.customer_id
            WHERE b.pickup_at >= ? AND b.pickup_at < ? AND b.status <> 'cancelled'
            GROUP BY c.id ORDER BY value DESC, n DESC LIMIT 10",
            [$pickupAtFrom, $pickupAtBefore]
        )->fetchAll();
    }

    public static function newCustomers($createdAtFrom, $createdAtBefore): mixed
    {
        return q('SELECT COUNT(*) FROM customers WHERE created_at >= ? AND created_at < ?', [$createdAtFrom, $createdAtBefore])->fetchColumn();
    }

    public static function bookingsByStaff($createdAtFrom, $createdAtBefore): array
    {
        return q(
            "SELECT CASE WHEN b.source = 'online' THEN 'Online (customer)' ELSE u.name END AS name, COUNT(*) AS n
             FROM bookings b LEFT JOIN users u ON u.id = b.created_by
            WHERE b.created_at >= ? AND b.created_at < ? GROUP BY name ORDER BY n DESC",
            [$createdAtFrom, $createdAtBefore]
        )->fetchAll();
    }

    public static function firstPickupDate(): mixed
    {
        return q("SELECT MIN(DATE(pickup_at)) FROM bookings WHERE status IN ('ongoing','completed')")->fetchColumn();
    }

    public static function tripsBetween($pickupAtBefore, $returnAtAfter): array
    {
        return q(
            "SELECT pickup_at, return_at, status FROM bookings
            WHERE status IN ('ongoing','completed') AND pickup_at < ? AND (return_at > ? OR status = 'ongoing')",
            [$pickupAtBefore, $returnAtAfter]
        )->fetchAll();
    }

    public static function pickupsByDay($pickupAtFrom, $pickupAtBefore): array
    {
        return q(
            "SELECT DATE(pickup_at) AS d, COUNT(*) AS n FROM bookings
            WHERE status NOT IN ('cancelled') AND pickup_at >= ? AND pickup_at < ? GROUP BY d",
            [$pickupAtFrom, $pickupAtBefore]
        )->fetchAll();
    }

    public static function carCount(): mixed
    {
        return q("SELECT COUNT(*) FROM cars WHERE status <> 'retired'")->fetchColumn();
    }

    public static function moneyInBetween($moneyIn, $paidAtFrom, $paidAtBefore): mixed
    {
        return q("SELECT COALESCE(SUM(amount), 0) FROM $moneyIn WHERE paid_at >= ? AND paid_at < ?", [$paidAtFrom, $paidAtBefore])->fetchColumn();
    }

    public static function bookingCount($pickupAtFrom, $pickupAtBefore): mixed
    {
        return q("SELECT COUNT(*) FROM bookings WHERE pickup_at >= ? AND pickup_at < ? AND status <> 'cancelled'", [$pickupAtFrom, $pickupAtBefore])->fetchColumn();
    }

    public static function lostBookings($pickupAtFrom, $pickupAtBefore): mixed
    {
        return q(
            "SELECT COUNT(*) AS n, COALESCE(SUM(final_price), 0) AS value FROM bookings
            WHERE pickup_at >= ? AND pickup_at < ? AND status IN ('cancelled','no_show')",
            [$pickupAtFrom, $pickupAtBefore]
        )->fetch();
    }

    public static function customerMix($pickupAtBefore, $pickupAtFrom, $pickupAtBefore2): mixed
    {
        return q(
            "SELECT COUNT(DISTINCT b.customer_id) AS total,
                 COUNT(DISTINCT CASE WHEN EXISTS (SELECT 1 FROM bookings o WHERE o.customer_id = b.customer_id
                       AND o.status <> 'cancelled' AND o.pickup_at < ?) THEN b.customer_id END) AS repeat_n
            FROM bookings b WHERE b.pickup_at >= ? AND b.pickup_at < ? AND b.status <> 'cancelled'",
            [$pickupAtBefore, $pickupAtFrom, $pickupAtBefore2]
        )->fetch();
    }

    public static function bookingsByLength($pickupAtFrom, $pickupAtBefore, $minHours, $maxHours): mixed
    {
        return q(
            "SELECT COUNT(*) AS n, COALESCE(SUM(final_price), 0) AS value FROM bookings
            WHERE pickup_at >= ? AND pickup_at < ? AND status <> 'cancelled' AND duration_hours BETWEEN ? AND ?",
            [$pickupAtFrom, $pickupAtBefore, $minHours, $maxHours]
        )->fetch();
    }

    public static function bookingsMatching($cond, $pickupAtFrom, $pickupAtBefore): mixed
    {
        return q("SELECT COUNT(*) FROM bookings WHERE pickup_at >= ? AND pickup_at < ? AND status <> 'cancelled' $cond", [$pickupAtFrom, $pickupAtBefore])->fetchColumn();
    }

    public static function bookingsByBucket($monthly, $rangeStart, $rangeEnd): array
    {
        return q(
            "SELECT " . ($monthly ? "DATE_FORMAT(pickup_at, '%Y-%m')" : 'DATE(pickup_at)') . " AS bucket, COUNT(*) AS n, SUM(duration_hours) AS hours
            FROM bookings WHERE pickup_at >= ? AND pickup_at < ? AND status <> 'cancelled' GROUP BY bucket",
            [$rangeStart, $rangeEnd]
        )->fetchAll();
    }

    public static function tags($pickupAtFrom, $pickupAtBefore): array
    {
        return q(
            'SELECT t.tag, COUNT(*) AS n FROM booking_tags t JOIN bookings b ON b.id = t.booking_id
            WHERE b.pickup_at >= ? AND b.pickup_at < ? GROUP BY t.tag',
            [$pickupAtFrom, $pickupAtBefore]
        )->fetchAll();
    }

    public static function tripCount($pickupAtFrom, $pickupAtBefore): mixed
    {
        return q("SELECT COUNT(*) FROM bookings WHERE pickup_at >= ? AND pickup_at < ? AND status IN ('ongoing','completed')", [$pickupAtFrom, $pickupAtBefore])->fetchColumn();
    }
}
