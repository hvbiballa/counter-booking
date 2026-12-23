<?php

namespace App\Repositories;

/** SQL for extension data used by the controllers. */
final class ExtensionRepository
{
    public static function find($id): mixed
    {
        return q('SELECT * FROM booking_extensions WHERE id = ?', [$id])->fetch();
    }

    public static function insert($bookingId, $customerId, $extraHours, $oldReturnAt, $newReturnAt, $extraPrice, $note, $createdAt): void
    {
        q(
            "INSERT INTO booking_extensions (booking_id, customer_id, extra_hours, old_return_at, new_return_at, extra_price, note, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [$bookingId, $customerId, $extraHours, $oldReturnAt, $newReturnAt, $extraPrice, $note, $createdAt]
        );
    }

    public static function cancelPending($handledAt, $id): void
    {
        q("UPDATE booking_extensions SET status = 'cancelled', handled_at = ? WHERE id = ? AND status = 'pending'", [$handledAt, $id]);
    }

    public static function answeredForBooking($bookingId): array
    {
        return q("SELECT * FROM booking_extensions WHERE booking_id = ? AND status <> 'pending' ORDER BY id DESC", [$bookingId])->fetchAll();
    }
}
