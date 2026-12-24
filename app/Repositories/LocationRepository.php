<?php

namespace App\Repositories;

/** SQL for pickup and drop-off locations. */
final class LocationRepository
{
    public static function find($id): mixed
    {
        return q('SELECT * FROM locations WHERE id = ?', [$id])->fetch();
    }

    public static function nameTaken($name, $idExcept): mixed
    {
        return q('SELECT 1 FROM locations WHERE name = ? AND id <> ?', [$name, $idExcept])->fetchColumn();
    }

    public static function insert($name, $address, $mapsUrl): void
    {
        q('INSERT INTO locations (name, address, maps_url) VALUES (?, ?, ?)', [$name, $address, $mapsUrl]);
    }

    public static function update($name, $address, $mapsUrl, $id): void
    {
        q('UPDATE locations SET name = ?, address = ?, maps_url = ? WHERE id = ?', [$name, $address, $mapsUrl, $id]);
    }

    /** A new name also goes onto cars, open bookings and waiting requests. Finished bookings keep what they had. */
    public static function renameEverywhere($old, $new): void
    {
        q('UPDATE cars SET place = ? WHERE place = ?', [$new, $old]);
        foreach (['pickup_place', 'return_place'] as $col) {
            q("UPDATE bookings SET $col = ? WHERE $col = ? AND status IN ('confirmed', 'ongoing')", [$new, $old]);
            q("UPDATE booking_requests SET $col = ? WHERE $col = ? AND status = 'pending'", [$new, $old]);
        }
    }

    /** Is a car there, or does an open booking or waiting request use it? Rows without a place count for the default one. */
    public static function inUse($name, bool $isDefault): bool
    {
        $any = $isDefault ? "OR %1\$s IS NULL OR %1\$s = ''" : '';
        $where = fn(string ...$cols) => '(' . implode(' OR ', array_map(fn($c) => "$c = ? " . sprintf($any, $c), $cols)) . ')';
        return (bool) q("SELECT EXISTS (SELECT 1 FROM cars WHERE status <> 'retired' AND " . $where('place') . ")
                             OR EXISTS (SELECT 1 FROM bookings WHERE status IN ('confirmed', 'ongoing') AND " . $where('pickup_place', 'return_place') . ")
                             OR EXISTS (SELECT 1 FROM booking_requests WHERE status = 'pending' AND " . $where('pickup_place', 'return_place') . ')',
            array_fill(0, 5, $name))->fetchColumn();
    }

    public static function delete($id): void
    {
        q('DELETE FROM locations WHERE id = ?', [$id]);
    }
}
