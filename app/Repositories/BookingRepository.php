<?php

namespace App\Repositories;

/** SQL for booking data used by the controllers. */
final class BookingRepository
{
    public static function forAgreement($id): mixed
    {
        return q(
            'SELECT b.*, c.full_name, c.id_type, c.id_number, c.phone, c.email, c.license_expiry, c.emergency_name, c.emergency_phone,
                  car.nickname, car.plate_no, car.model, car.year, p.code AS promo_code,
                  r.ip AS accepted_ip
             FROM bookings b JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id
             LEFT JOIN promotions p ON p.id = b.promotion_id
             LEFT JOIN booking_requests r ON r.booking_id = b.id
            WHERE b.id = ?',
            [$id]
        )->fetch();
    }

    public static function findPaid($id): mixed
    {
        return q("SELECT * FROM bookings WHERE id = ? AND payment_status = 'paid'", [$id])->fetch();
    }

    public static function timelineForCars($in, array $params): array
    {
        return q(
            "SELECT id, car_id, pickup_at, return_at, status FROM bookings
            WHERE car_id IN ($in)
              AND ( (status IN ('confirmed','ongoing') AND (status = 'ongoing' OR return_at > ?))
                 OR (status = 'completed' AND pickup_at < ? AND return_at > ?) )
            ORDER BY pickup_at",
            $params
        )->fetchAll();
    }

    public static function cancelUnpaid($id): int
    {
        return q("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status = 'confirmed' AND payment_status = 'unpaid' AND paid_amount = 0 AND deposit_held = 0", [$id])->rowCount();
    }

    public static function findForCharges($id): mixed
    {
        return q('SELECT b.id, b.car_id, b.price_group_id, b.fee_rates, b.status, b.km_allowance, b.mileage_pickup, b.mileage_return, b.duration_hours, c.full_name FROM bookings b JOIN customers c ON c.id = b.customer_id WHERE b.id = ?', [$id])->fetch();
    }

    public static function findForCheckin($id): mixed
    {
        return q(
            'SELECT b.*, c.full_name, car.nickname, car.plate_no
             FROM bookings b JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id
            WHERE b.id = ?',
            [$id]
        )->fetch();
    }

    public static function complete($mileageReturn, $rating, $comments, $returnedAt, $id): int
    {
        return q("UPDATE bookings SET status = 'completed', mileage_return = ?, rating = ?, comments = ?, returned_at = ? WHERE id = ? AND status = 'ongoing'", [$mileageReturn, $rating, $comments, $returnedAt, $id])->rowCount();
    }

    public static function findForCheckout($id): mixed
    {
        return q(
            'SELECT b.*, c.full_name, c.ic_file, c.license_file, c.docs_verified_at, car.nickname, car.plate_no, car.current_mileage, car.road_tax_expiry, car.insurance_expiry
             FROM bookings b JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id
            WHERE b.id = ?',
            [$id]
        )->fetch();
    }

    public static function startTrip($mileagePickup, $id): int
    {
        return q("UPDATE bookings SET status = 'ongoing', mileage_pickup = ?, needs_review = 0 WHERE id = ? AND status = 'confirmed'", [$mileagePickup, $id])->rowCount();
    }

    public static function returnTime($id): mixed
    {
        return q('SELECT return_at FROM bookings WHERE id = ?', [$id])->fetchColumn();
    }

    public static function findWithPromo($id): mixed
    {
        return q('SELECT b.*, p.code AS promo_code FROM bookings b LEFT JOIN promotions p ON p.id = b.promotion_id WHERE b.id = ?', [$id])->fetch();
    }

    public static function findForUpdate($id): mixed
    {
        return q('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$id])->fetch();
    }

    public static function update(array $params): void
    {
        q(
            'UPDATE bookings SET customer_id = ?, car_id = ?, pickup_at = ?, duration_hours = ?, return_at = ?,
                  base_price = ?, surcharge = ?, price_breakdown = ?, km_allowance = ?, promotion_id = ?, discount = ?, final_price = ?,
                  price_group_id = ?, fee_rates = ?, pickup_place = ?, return_place = ?
            WHERE id = ?',
            $params
        );
    }

    public static function setColumn($col, $colValue, $id): void
    {
        q("UPDATE bookings SET $col = ? WHERE id = ?", [$colValue, $id]);
    }

    public static function insert(array $params): void
    {
        q(
            'INSERT INTO bookings (customer_id, car_id, pickup_at, duration_hours, return_at,
                                  base_price, surcharge, price_breakdown, km_allowance, promotion_id, discount, final_price,
                                  price_group_id, fee_rates, pickup_place, return_place, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            $params
        );
    }

    public static function count($from, $whereSql, array $params): mixed
    {
        return q("SELECT COUNT(*) $from $whereSql", $params)->fetchColumn();
    }

    public static function countActive($activeSql, $pickupBefore): mixed
    {
        return q("SELECT COUNT(*) FROM bookings b WHERE $activeSql", [$pickupBefore])->fetchColumn();
    }

    public static function page($from, $whereSql, $order, $p, array $params): array
    {
        return q('SELECT ' . BOOKING_LIST_COLUMNS . " $from $whereSql ORDER BY $order LIMIT {$p['per']} OFFSET {$p['offset']}", $params)->fetchAll();
    }

    public static function carAndTimes($id): mixed
    {
        return q('SELECT car_id, pickup_at, return_at FROM bookings WHERE id = ?', [$id])->fetch();
    }

    public static function closeConfirmed($status, $id): int
    {
        return q("UPDATE bookings SET status = ? WHERE id = ? AND status = 'confirmed'", [$status, $id])->rowCount();
    }

    public static function names($id): mixed
    {
        return q('SELECT c.full_name, car.nickname FROM bookings b JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id WHERE b.id = ?', [$id])->fetch();
    }

    public static function findForTags($id): mixed
    {
        return q('SELECT b.id, b.status, b.rating, c.full_name FROM bookings b JOIN customers c ON c.id = b.customer_id WHERE b.id = ?', [$id])->fetch();
    }

    public static function setRating($rating, $id): void
    {
        q('UPDATE bookings SET rating = ? WHERE id = ?', [$rating, $id]);
    }

    public static function findFull($id): mixed
    {
        return q(
            'SELECT b.*, c.full_name, c.id_type, c.id_number, c.phone, c.email, c.license_expiry, c.ic_file, c.license_file,
                  car.nickname, car.plate_no, car.model, car.photo,
                  p.code AS promo_code, p.type AS promo_type, p.value AS promo_value,
                  u.name AS created_by_name
             FROM bookings b
             JOIN customers c ON c.id = b.customer_id
             JOIN cars car ON car.id = b.car_id
             LEFT JOIN users u ON u.id = b.created_by
             LEFT JOIN promotions p ON p.id = b.promotion_id
            WHERE b.id = ?',
            [$id]
        )->fetch();
    }

    public static function currentAndUpcomingForCar($carId): array
    {
        return q(
            "SELECT b.id, b.pickup_at, b.return_at, b.status, c.full_name
             FROM bookings b JOIN customers c ON c.id = b.customer_id
            WHERE b.car_id = ? AND b.status IN ('confirmed','ongoing')
            ORDER BY b.pickup_at LIMIT 20",
            [$carId]
        )->fetchAll();
    }

    public static function incomeForCar($carId): mixed
    {
        return q("SELECT COALESCE(SUM(final_price), 0) FROM bookings WHERE car_id = ? AND status IN ('ongoing','completed')", [$carId])->fetchColumn();
    }

    public static function ongoingForCustomer($customerId): array
    {
        return q(
            "SELECT b.id, b.return_at, car.nickname, car.plate_no FROM bookings b JOIN cars car ON car.id = b.car_id
            WHERE b.customer_id = ? AND b.status = 'ongoing' ORDER BY b.return_at",
            [$customerId]
        )->fetchAll();
    }

    public static function nextForCustomer($customerId, $returnAtAfter): mixed
    {
        return q(
            "SELECT b.id, b.pickup_at, car.nickname FROM bookings b JOIN cars car ON car.id = b.car_id
            WHERE b.customer_id = ? AND b.status = 'confirmed' AND b.return_at > ? ORDER BY b.pickup_at LIMIT 1",
            [$customerId, $returnAtAfter]
        )->fetch();
    }

    public static function unpaidForCustomer($customerId): array
    {
        return q(
            "SELECT id, final_price - paid_amount AS balance FROM bookings WHERE customer_id = ? AND payment_status = 'unpaid' AND status IN ('ongoing','completed')
            ORDER BY pickup_at",
            [$customerId]
        )->fetchAll();
    }

    public static function favouriteCar($customerId): mixed
    {
        return q(
            "SELECT car.nickname, COUNT(*) AS n FROM bookings b JOIN cars car ON car.id = b.car_id
            WHERE b.customer_id = ? AND b.status IN ('ongoing','completed') GROUP BY car.id ORDER BY n DESC, MAX(b.pickup_at) DESC LIMIT 1",
            [$customerId]
        )->fetch();
    }

    public static function ratedForCustomer($customerId): array
    {
        return q(
            "SELECT b.id, b.pickup_at, b.rating, b.comments, car.nickname FROM bookings b JOIN cars car ON car.id = b.car_id
            WHERE b.customer_id = ? AND (b.rating IS NOT NULL OR (b.comments IS NOT NULL AND b.comments <> '')
                  OR EXISTS (SELECT 1 FROM booking_tags t WHERE t.booking_id = b.id))
            ORDER BY b.pickup_at DESC",
            [$customerId]
        )->fetchAll();
    }

    public static function countForCustomer($customerId): mixed
    {
        return q('SELECT COUNT(*) FROM bookings WHERE customer_id = ?', [$customerId])->fetchColumn();
    }

    public static function recentForCustomer($showAll, $customerId): array
    {
        return q(
            'SELECT ' . BOOKING_LIST_COLUMNS . '
             FROM bookings b
             JOIN customers c ON c.id = b.customer_id
             JOIN cars car ON car.id = b.car_id
            WHERE b.customer_id = ?
            ORDER BY b.pickup_at DESC, b.id DESC' . ($showAll ? '' : ' LIMIT 5'),
            [$customerId]
        )->fetchAll();
    }

    public static function overdueList($cols, $returnAtBefore): array
    {
        return q("$cols WHERE b.status = 'ongoing' AND b.return_at < ? ORDER BY b.return_at", [$returnAtBefore])->fetchAll();
    }

    public static function pickupsUntil($cols, $pickupAtTo): array
    {
        return q("$cols WHERE b.status = 'confirmed' AND b.pickup_at <= ? ORDER BY b.pickup_at", [$pickupAtTo])->fetchAll();
    }

    public static function returnsBetween($cols, $returnAtFrom, $returnAtTo): array
    {
        return q("$cols WHERE b.status = 'ongoing' AND b.return_at >= ? AND b.return_at <= ? ORDER BY b.return_at", [$returnAtFrom, $returnAtTo])->fetchAll();
    }

    public static function unpaidList($cols): array
    {
        return q("$cols WHERE b.payment_status = 'unpaid' AND b.status IN ('ongoing','completed') ORDER BY b.pickup_at LIMIT 10")->fetchAll();
    }

    public static function countOngoing(): mixed
    {
        return q("SELECT COUNT(*) FROM bookings WHERE status = 'ongoing'")->fetchColumn();
    }

    public static function countUnpaid(): mixed
    {
        return q("SELECT COUNT(*) FROM bookings WHERE payment_status = 'unpaid' AND status IN ('confirmed','ongoing','completed')")->fetchColumn();
    }

    public static function ownedId($id, $customerId): mixed
    {
        return q('SELECT id FROM bookings WHERE id = ? AND customer_id = ?', [$id, $customerId])->fetchColumn();
    }

    public static function findForCustomer($id, $customerId): mixed
    {
        return q(
            'SELECT b.*, car.model, car.nickname, car.plate_no, p.code AS promo_code
             FROM bookings b JOIN cars car ON car.id = b.car_id LEFT JOIN promotions p ON p.id = b.promotion_id
            WHERE b.id = ? AND b.customer_id = ?',
            [$id, $customerId]
        )->fetch();
    }


    public static function activeForCustomer($customerId): array
    {
        return q(
            "SELECT b.*, car.model, car.nickname, car.plate_no,
                  (SELECT COUNT(*) FROM booking_extensions x WHERE x.booking_id = b.id AND x.status = 'pending') AS ext_pending
             FROM bookings b JOIN cars car ON car.id = b.car_id
            WHERE b.customer_id = ? AND b.status IN ('confirmed','ongoing') ORDER BY b.pickup_at",
            [$customerId]
        )->fetchAll();
    }

    public static function pastForCustomer($customerId): array
    {
        return q(
            "SELECT b.*, car.model, car.nickname FROM bookings b JOIN cars car ON car.id = b.car_id
            WHERE b.customer_id = ? AND b.status IN ('completed','cancelled','no_show') ORDER BY b.pickup_at DESC LIMIT 30",
            [$customerId]
        )->fetchAll();
    }

    public static function owedByCustomer($customerId): mixed
    {
        return q("SELECT COALESCE(SUM(final_price - paid_amount), 0) FROM bookings WHERE customer_id = ? AND payment_status = 'unpaid' AND status = 'completed'", [$customerId])->fetchColumn();
    }

    public static function findForPayment($id): mixed
    {
        return q(
            'SELECT b.*, c.full_name, car.nickname, car.plate_no
             FROM bookings b JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id
            WHERE b.id = ?',
            [$id]
        )->fetch();
    }


}
