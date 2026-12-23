<?php

namespace App\Repositories;

/** SQL for promotion data used by the controllers. */
final class PromotionRepository
{

    public static function usedByCustomer($customerId): array
    {
        return q(
            "SELECT p.code, COUNT(*) AS n FROM bookings b JOIN promotions p ON p.id = b.promotion_id
            WHERE b.customer_id = ? AND b.status <> 'cancelled' GROUP BY p.id ORDER BY n DESC",
            [$customerId]
        )->fetchAll();
    }

    public static function find($id): mixed
    {
        return q('SELECT * FROM promotions WHERE id = ?', [$id])->fetch();
    }

    public static function codeTaken($code, $idExcept): mixed
    {
        return q('SELECT 1 FROM promotions WHERE code = ? AND id <> ?', [$code, $idExcept])->fetchColumn();
    }

    public static function update(array $params): void
    {
        q('UPDATE promotions SET code = ?, name = ?, type = ?, value = ?, start_date = ?, end_date = ?, max_uses = ?, max_uses_per_customer = ?, is_active = ? WHERE id = ?', $params);
    }

    public static function insert(array $params): void
    {
        q('INSERT INTO promotions (code, name, type, value, start_date, end_date, max_uses, max_uses_per_customer, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', $params);
    }

    public static function listWithUses(): array
    {
        return q(
            "SELECT p.*,
                  (SELECT COUNT(*) FROM bookings b WHERE b.promotion_id = p.id AND b.status <> 'cancelled') AS uses
             FROM promotions p
            ORDER BY p.is_active DESC, p.end_date DESC"
        )->fetchAll();
    }
}
