<?php

namespace App\Repositories;

/** SQL for maintenance data used by the controllers. */
final class MaintenanceRepository
{
    public static function find($id): mixed
    {
        return q('SELECT * FROM car_maintenance WHERE id = ?', [$id])->fetch();
    }

    public static function previousService($prevSql, array $params): mixed
    {
        return q($prevSql . ' ORDER BY service_date DESC, id DESC LIMIT 1', $params)->fetch();
    }

    public static function update(array $params): void
    {
        q(
            'UPDATE car_maintenance SET title = ?, tyre_position = ?, service_date = ?, mileage = ?, interval_km = ?, interval_months = ?,
            parts = ?, workshop = ?, cost = ?, receipt_file = ?, notes = ? WHERE id = ?',
            $params
        );
    }

    public static function insert(array $params): void
    {
        q(
            'INSERT INTO car_maintenance (title, tyre_position, service_date, mileage, interval_km, interval_months,
                   parts, workshop, cost, receipt_file, notes, car_id, type, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            $params
        );
    }

    public static function findWithCar($id): mixed
    {
        return q('SELECT m.*, c.nickname FROM car_maintenance m JOIN cars c ON c.id = m.car_id WHERE m.id = ?', [$id])->fetch();
    }

    public static function delete($id): void
    {
        q('DELETE FROM car_maintenance WHERE id = ?', [$id]);
    }

    public static function history($where, array $params): array
    {
        return q(
            "SELECT m.*, u.name AS created_by_name FROM car_maintenance m JOIN users u ON u.id = m.created_by
            WHERE $where ORDER BY m.service_date DESC, m.mileage DESC, m.id DESC",
            $params
        )->fetchAll();
    }

    public static function totalsForCar($carId): mixed
    {
        return q('SELECT COUNT(*) AS n, COALESCE(SUM(cost), 0) AS total FROM car_maintenance WHERE car_id = ?', [$carId])->fetch();
    }
}
