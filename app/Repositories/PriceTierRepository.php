<?php

namespace App\Repositories;

/** SQL for price tier data used by the controllers. */
final class PriceTierRepository
{
    public static function find($id): mixed
    {
        return q('SELECT * FROM price_tiers WHERE id = ?', [$id])->fetch();
    }

    public static function count(): mixed
    {
        return q('SELECT COUNT(*) FROM price_tiers')->fetchColumn();
    }

    public static function delete($id): void
    {
        q('DELETE FROM price_tiers WHERE id = ?', [$id]);
    }

    public static function hoursTaken($hours, $idExcept): mixed
    {
        return q('SELECT 1 FROM price_tiers WHERE hours = ? AND id <> ?', [$hours, $idExcept])->fetchColumn();
    }

    public static function update($hours, $price, $kmIncluded, $id): void
    {
        q('UPDATE price_tiers SET hours = ?, price = ?, km_included = ? WHERE id = ?', [$hours, $price, $kmIncluded, $id]);
    }

    public static function insert($hours, $price, $kmIncluded): void
    {
        q('INSERT INTO price_tiers (hours, price, km_included) VALUES (?, ?, ?)', [$hours, $price, $kmIncluded]);
    }

    public static function all(): array
    {
        return q('SELECT * FROM price_tiers ORDER BY hours')->fetchAll();
    }
}
