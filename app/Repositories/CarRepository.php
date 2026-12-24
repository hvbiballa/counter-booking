<?php

namespace App\Repositories;

/** SQL for car data used by the controllers. */
final class CarRepository
{
    public static function allNotRetired(): array
    {
        return q("SELECT * FROM cars WHERE status <> 'retired' ORDER BY status = 'active' DESC, nickname")->fetchAll();
    }

    public static function lock($id): void
    {
        q('SELECT id FROM cars WHERE id = ? FOR UPDATE', [$id]);
    }

    public static function raiseMileage($currentMileage, $id): void
    {
        q('UPDATE cars SET current_mileage = GREATEST(current_mileage, ?) WHERE id = ?', [$currentMileage, $id]);
    }

    public static function setMileage($currentMileage, $id): void
    {
        q('UPDATE cars SET current_mileage = ? WHERE id = ?', [$currentMileage, $id]);
    }

    public static function currentMileage($id): mixed
    {
        return q('SELECT id, current_mileage FROM cars WHERE id = ?', [$id])->fetch();
    }

    public static function nickname($id): mixed
    {
        return q('SELECT nickname FROM cars WHERE id = ?', [$id])->fetchColumn();
    }

    public static function bookableOr($id): array
    {
        return q("SELECT id, nickname, plate_no, model, status FROM cars WHERE status = 'active' OR id = ? ORDER BY nickname", [$id])->fetchAll();
    }

    public static function find($id): mixed
    {
        return q('SELECT * FROM cars WHERE id = ?', [$id])->fetch();
    }

    public static function plateTaken($plateNo, $idExcept): mixed
    {
        return q('SELECT 1 FROM cars WHERE plate_no = ? AND id <> ?', [$plateNo, $idExcept])->fetchColumn();
    }

    public static function update(array $params): void
    {
        q('UPDATE cars SET nickname = ?, plate_no = ?, model = ?, year = ?, photo = ?, starting_mileage = ?, current_mileage = ?, status = ?, road_tax_expiry = ?, insurance_expiry = ?, price_group_id = ?, place = ? WHERE id = ?', $params);
    }

    public static function insert(array $params): void
    {
        q('INSERT INTO cars (nickname, plate_no, model, year, photo, starting_mileage, current_mileage, status, road_tax_expiry, insurance_expiry, price_group_id, place) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $params);
    }

    public static function setPlace($place, $id): void
    {
        q('UPDATE cars SET place = ? WHERE id = ?', [$place, $id]);
    }

    public static function notRetiredGroups(): array
    {
        return q("SELECT id, nickname, plate_no, price_group_id FROM cars WHERE status <> 'retired' ORDER BY nickname")->fetchAll();
    }

    public static function setPriceGroup($groupId, $id): void
    {
        q('UPDATE cars SET price_group_id = ? WHERE id = ?', [$groupId, $id]);
    }

    public static function findName($id): mixed
    {
        return q('SELECT id, nickname FROM cars WHERE id = ?', [$id])->fetch();
    }

    public static function list($where, array $params): array
    {
        return q("SELECT * FROM cars $where ORDER BY nickname", $params)->fetchAll();
    }

    public static function countActive(): mixed
    {
        return q("SELECT COUNT(*) FROM cars WHERE status = 'active'")->fetchColumn();
    }

    public static function notRetiredMileages(): array
    {
        return q("SELECT id, nickname, plate_no, current_mileage FROM cars WHERE status <> 'retired' ORDER BY nickname")->fetchAll();
    }

    public static function notRetiredDocuments(): array
    {
        return q("SELECT id, nickname, plate_no, road_tax_expiry, insurance_expiry FROM cars WHERE status <> 'retired' ORDER BY nickname")->fetchAll();
    }

    public static function forHomePage(): array
    {
        return q("SELECT id, nickname, model, year, photo, price_group_id FROM cars WHERE status = 'active' ORDER BY photo IS NULL, model, nickname LIMIT 9")->fetchAll();
    }

    public static function anyWithPhoto(): mixed
    {
        return q("SELECT 1 FROM cars WHERE status = 'active' AND photo IS NOT NULL LIMIT 1")->fetchColumn();
    }
}
