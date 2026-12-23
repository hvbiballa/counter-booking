<?php

namespace App\Repositories;

/** SQL for booking request data used by the controllers. */
final class BookingRequestRepository
{
    public static function attachProof($proofFile, $proofAt, $id): void
    {
        q('UPDATE booking_requests SET proof_file = ?, proof_at = ? WHERE id = ?', [$proofFile, $proofAt, $id]);
    }

    public static function cancel($handledAt, $id): void
    {
        q("UPDATE booking_requests SET status = 'cancelled', handled_at = ? WHERE id = ?", [$handledAt, $id]);
    }

    public static function countFromIpSince($ip, $createdAtAfter): mixed
    {
        return q('SELECT COUNT(*) FROM booking_requests WHERE ip = ? AND created_at > ?', [$ip, $createdAtAfter])->fetchColumn();
    }

    public static function countPendingForIdNumber($idNumber): mixed
    {
        return q("SELECT COUNT(*) FROM booking_requests WHERE id_number = ? AND status = 'pending'", [$idNumber])->fetchColumn();
    }

    public static function insert($cols, array $params): void
    {
        q('INSERT INTO booking_requests (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')', $params);
    }

    public static function moveToCustomer($customerId, $token, $bookingId): void
    {
        q('UPDATE booking_requests SET customer_id = ?, token = ? WHERE booking_id = ?', [$customerId, $token, $bookingId]);
    }

    public static function findWithBooking($id): mixed
    {
        return q(
            'SELECT r.*, car.nickname, car.plate_no, car.model, b.status AS booking_status, b.payment_status, b.final_price
             FROM booking_requests r JOIN cars car ON car.id = r.car_id LEFT JOIN bookings b ON b.id = r.booking_id
            WHERE r.id = ?',
            [$id]
        )->fetch();
    }

    public static function lockStatus($id): mixed
    {
        return q('SELECT status FROM booking_requests WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
    }

    public static function approve($handledBy, $handledAt, $id): void
    {
        q("UPDATE booking_requests SET status = 'approved', handled_by = ?, handled_at = ? WHERE id = ?", [$handledBy, $handledAt, $id]);
    }

    public static function reject($rejectReason, $handledBy, $handledAt, $id): void
    {
        q("UPDATE booking_requests SET status = 'rejected', reject_reason = ?, handled_by = ?, handled_at = ? WHERE id = ?", [$rejectReason, $handledBy, $handledAt, $id]);
    }

    public static function count($where): mixed
    {
        return q("SELECT COUNT(*) FROM booking_requests r WHERE $where")->fetchColumn();
    }

    public static function page($where, $tab, $p): array
    {
        return q(
            "SELECT r.*, car.nickname, car.plate_no, b.payment_status FROM booking_requests r JOIN cars car ON car.id = r.car_id
             LEFT JOIN bookings b ON b.id = r.booking_id
            WHERE $where ORDER BY " . ($tab === 'done' || $tab === 'all' ? 'r.created_at DESC' : 'r.pickup_at ASC') . "
            LIMIT {$p['per']} OFFSET {$p['offset']}"
        )->fetchAll();
    }

    public static function latestForBooking($bookingId): mixed
    {
        return q('SELECT id, token, proof_file FROM booking_requests WHERE booking_id = ? ORDER BY id DESC LIMIT 1', [$bookingId])->fetch();
    }

    public static function latestFullForBooking($bookingId): mixed
    {
        return q('SELECT * FROM booking_requests WHERE booking_id = ? ORDER BY id DESC LIMIT 1', [$bookingId])->fetch();
    }

    public static function cancelKeepingHandled($handledAt, $id): void
    {
        q("UPDATE booking_requests SET status = 'cancelled', handled_at = COALESCE(handled_at, ?) WHERE id = ?", [$handledAt, $id]);
    }

    public static function openForCustomer($customerId): array
    {
        return q(
            "SELECT r.*, car.model, car.nickname FROM booking_requests r JOIN cars car ON car.id = r.car_id
            WHERE r.customer_id = ? AND r.status = 'pending' ORDER BY r.pickup_at",
            [$customerId]
        )->fetchAll();
    }

    public static function latestProofForBooking($bookingId): mixed
    {
        return q('SELECT id, proof_file, proof_at FROM booking_requests WHERE booking_id = ? ORDER BY id DESC LIMIT 1', [$bookingId])->fetch();
    }
}
