<?php

namespace App\Repositories;

/** SQL for expense data used by the controllers. */
final class ExpenseRepository
{
    public static function insert($carId, $category, $amount, $expenseDate, $note, $receiptFile, $createdBy, $createdAt): void
    {
        q('INSERT INTO car_expenses (car_id, category, amount, expense_date, note, receipt_file, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$carId, $category, $amount, $expenseDate, $note, $receiptFile, $createdBy, $createdAt]);
    }

    public static function findWithCar($id): mixed
    {
        return q('SELECT e.*, c.nickname FROM car_expenses e JOIN cars c ON c.id = e.car_id WHERE e.id = ?', [$id])->fetch();
    }

    public static function delete($id): void
    {
        q('DELETE FROM car_expenses WHERE id = ?', [$id]);
    }

    public static function forCar($carId): array
    {
        return q('SELECT e.*, u.name AS created_by_name FROM car_expenses e JOIN users u ON u.id = e.created_by WHERE e.car_id = ? ORDER BY e.expense_date DESC, e.id DESC', [$carId])->fetchAll();
    }
}
