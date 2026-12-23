<?php

namespace App\Repositories;

/** SQL for charge data used by the controllers. */
final class ChargeRepository
{
    public static function findOnBooking($id, $bookingId): mixed
    {
        return q('SELECT * FROM booking_charges WHERE id = ? AND booking_id = ?', [$id, $bookingId])->fetch();
    }

    public static function waive($waiveReason, $id): void
    {
        q('UPDATE booking_charges SET waived = 1, waive_reason = ? WHERE id = ?', [$waiveReason, $id]);
    }

    public static function payAllDue($paidAt, $paidMethod, $proofFile, $paidBy, $bookingId): int
    {
        return q('UPDATE booking_charges SET paid_at = ?, paid_method = ?, proof_file = ?, paid_by = ? WHERE booking_id = ? AND waived = 0 AND paid_at IS NULL', [$paidAt, $paidMethod, $proofFile, $paidBy, $bookingId])->rowCount();
    }

    public static function incomeForCar($carId): mixed
    {
        return q('SELECT COALESCE(SUM(ch.amount), 0) FROM booking_charges ch JOIN bookings b ON b.id = ch.booking_id WHERE b.car_id = ? AND ch.waived = 0', [$carId])->fetchColumn();
    }

    public static function cashBetween($paidAtFrom, $paidAtBefore): array
    {
        return q(
            "SELECT ch.paid_at AS at, ch.amount, ch.booking_id, c.full_name, ch.type AS what, u.name AS by_name
             FROM booking_charges ch JOIN bookings b ON b.id = ch.booking_id JOIN customers c ON c.id = b.customer_id LEFT JOIN users u ON u.id = ch.paid_by
            WHERE ch.waived = 0 AND ch.paid_method = 'cash' AND ch.paid_at >= ? AND ch.paid_at < ?",
            [$paidAtFrom, $paidAtBefore]
        )->fetchAll();
    }

    public static function dueForCustomer($customerId): mixed
    {
        return q(
            'SELECT COUNT(*) AS n, COALESCE(SUM(ch.amount), 0) AS t, MIN(ch.booking_id) AS first_id FROM booking_charges ch JOIN bookings b ON b.id = ch.booking_id
            WHERE b.customer_id = ? AND ch.waived = 0 AND ch.paid_at IS NULL',
            [$customerId]
        )->fetch();
    }

    public static function dueTotals(): mixed
    {
        return q('SELECT COUNT(*) AS n, COALESCE(SUM(amount), 0) AS t FROM booking_charges WHERE waived = 0 AND paid_at IS NULL')->fetch();
    }

    public static function owedByCustomer($customerId): mixed
    {
        return q(
            "SELECT COALESCE(SUM(ch.amount), 0) FROM booking_charges ch JOIN bookings b ON b.id = ch.booking_id
            WHERE b.customer_id = ? AND ch.waived = 0 AND ch.paid_at IS NULL",
            [$customerId]
        )->fetchColumn();
    }
}
