<?php

namespace App\Repositories;

/** SQL for price groups. */
final class PriceGroupRepository
{
    public static function nameTaken($name, $idExcept): mixed
    {
        return q('SELECT 1 FROM price_groups WHERE name = ? AND id <> ?', [$name, $idExcept])->fetchColumn();
    }

    /** A new group starts as a copy of another one: fees and packages. */
    public static function copy($name, $fromId): int
    {
        q('INSERT INTO price_groups (name, late_fee, extra_km_first, extra_km_rate1, extra_km_rate2, extension_rate)
           SELECT ?, late_fee, extra_km_first, extra_km_rate1, extra_km_rate2, extension_rate FROM price_groups WHERE id = ?', [$name, $fromId]);
        $id = (int) db()->lastInsertId();
        q('INSERT INTO price_tiers (group_id, hours, price, km_included) SELECT ?, hours, price, km_included FROM price_tiers WHERE group_id = ?', [$id, $fromId]);
        return $id;
    }

    public static function update(array $params): void
    {
        q('UPDATE price_groups SET name = ?, late_fee = ?, extra_km_first = ?, extra_km_rate1 = ?, extra_km_rate2 = ?, extension_rate = ? WHERE id = ?', $params);
    }

    public static function countCars($id): int
    {
        return (int) q('SELECT COUNT(*) FROM cars WHERE price_group_id = ?', [$id])->fetchColumn();
    }

    public static function delete($id): void
    {
        q('DELETE FROM price_tiers WHERE group_id = ?', [$id]);
        q('DELETE FROM price_groups WHERE id = ?', [$id]);
    }
}
