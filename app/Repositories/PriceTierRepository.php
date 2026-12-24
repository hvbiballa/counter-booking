<?php

namespace App\Repositories;

/** SQL for price tier data used by the controllers. */
final class PriceTierRepository
{
    public static function find($id): mixed
    {
        return q('SELECT * FROM price_tiers WHERE id = ?', [$id])->fetch();
    }

    public static function count($groupId): mixed
    {
        return q('SELECT COUNT(*) FROM price_tiers WHERE group_id = ?', [$groupId])->fetchColumn();
    }

    public static function delete($id): void
    {
        q('DELETE FROM price_tiers WHERE id = ?', [$id]);
    }

    public static function hoursTaken($groupId, $hours, $idExcept): mixed
    {
        return q('SELECT 1 FROM price_tiers WHERE group_id = ? AND hours = ? AND id <> ?', [$groupId, $hours, $idExcept])->fetchColumn();
    }

    public static function update($hours, $price, $kmIncluded, $id): void
    {
        q('UPDATE price_tiers SET hours = ?, price = ?, km_included = ? WHERE id = ?', [$hours, $price, $kmIncluded, $id]);
    }

    public static function insert($groupId, $hours, $price, $kmIncluded): void
    {
        q('INSERT INTO price_tiers (group_id, hours, price, km_included) VALUES (?, ?, ?, ?)', [$groupId, $hours, $price, $kmIncluded]);
    }

    public static function all($groupId): array
    {
        return q('SELECT * FROM price_tiers WHERE group_id = ? ORDER BY hours', [$groupId])->fetchAll();
    }
}
