<?php

namespace App\Repositories;

/** SQL for cash data used by the controllers. */
final class CashRepository
{
    public static function isClosed($closeDate): mixed
    {
        return q('SELECT 1 FROM cash_closes WHERE close_date = ?', [$closeDate])->fetchColumn();
    }

    public static function insertClose($closeDate, $expected, $counted, $note, $closedBy, $createdAt): void
    {
        q('INSERT INTO cash_closes (close_date, expected, counted, note, closed_by, created_at) VALUES (?, ?, ?, ?, ?, ?)', [$closeDate, $expected, $counted, $note, $closedBy, $createdAt]);
    }

    public static function closesOn($closeDate): array
    {
        return q('SELECT cc.*, u.name AS by_name FROM cash_closes cc JOIN users u ON u.id = cc.closed_by WHERE cc.close_date = ? ORDER BY cc.id DESC', [$closeDate])->fetchAll();
    }

    public static function recentCloses(): array
    {
        return q('SELECT cc.*, u.name AS by_name FROM cash_closes cc JOIN users u ON u.id = cc.closed_by ORDER BY cc.close_date DESC, cc.id DESC LIMIT 30')->fetchAll();
    }
}
