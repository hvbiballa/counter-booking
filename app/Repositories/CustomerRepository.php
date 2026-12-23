<?php

namespace App\Repositories;

/** SQL for customer data used by the controllers. */
final class CustomerRepository
{
    public static function quickSearch($fullName, $idNumber, $phone): array
    {
        return q(
            'SELECT id, full_name, id_type, id_number, phone, license_expiry
             FROM customers
            WHERE full_name LIKE ? OR id_number LIKE ? OR phone LIKE ?
            ORDER BY full_name LIMIT 10',
            [$fullName, $idNumber, $phone]
        )->fetchAll();
    }

    public static function find($id): mixed
    {
        return q('SELECT * FROM customers WHERE id = ?', [$id])->fetch();
    }

    public static function findForUpdate($id): mixed
    {
        return q('SELECT * FROM customers WHERE id = ? FOR UPDATE', [$id])->fetch();
    }

    public static function markVerified($docsVerifiedAt, $docsVerifiedBy, $id): void
    {
        q('UPDATE customers SET docs_verified_at = ?, docs_verified_by = ? WHERE id = ?', [$docsVerifiedAt, $docsVerifiedBy, $id]);
    }

    public static function name($id): mixed
    {
        return q('SELECT full_name FROM customers WHERE id = ?', [$id])->fetchColumn();
    }

    public static function findSummary($id): mixed
    {
        return q('SELECT id, full_name, id_type, id_number, phone FROM customers WHERE id = ?', [$id])->fetch();
    }

    public static function findByIdNumber($idNumber): mixed
    {
        return q('SELECT id, full_name, phone FROM customers WHERE id_number = ?', [$idNumber])->fetch();
    }

    public static function otherWithIdNumber($idNumber, $idExcept): mixed
    {
        return q('SELECT id, full_name FROM customers WHERE id_number = ? AND id <> ?', [$idNumber, $idExcept])->fetch();
    }

    public static function findIdentity($id): mixed
    {
        return q('SELECT id_number, phone, docs_verified_at, password_hash FROM customers WHERE id = ?', [$id])->fetch();
    }

    public static function setAccountPhone($accountPhone, $id): void
    {
        q('UPDATE customers SET account_phone = ? WHERE id = ?', [$accountPhone, $id]);
    }

    public static function clearVerification($id): void
    {
        q('UPDATE customers SET docs_verified_at = NULL, docs_verified_by = NULL WHERE id = ?', [$id]);
    }

    public static function update(array $params): void
    {
        q('UPDATE customers SET full_name = ?, id_type = ?, id_number = ?, phone = ?, emergency_name = ?, emergency_phone = ?, license_expiry = ?, faculty = ?, notes = ?, email = ?, ic_file = ?, license_file = ? WHERE id = ?', $params);
    }

    public static function insert(array $params): void
    {
        q('INSERT INTO customers (full_name, id_type, id_number, phone, emergency_name, emergency_phone, license_expiry, faculty, notes, email, ic_file, license_file, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $params);
    }

    public static function countByFilter($countSql, $from): mixed
    {
        return q('SELECT COUNT(*) AS `all`, ' . implode(', ', $countSql) . " $from")->fetch();
    }

    public static function count($from, $whereSql, array $params): mixed
    {
        return q("SELECT COUNT(*) $from $whereSql", $params)->fetchColumn();
    }

    public static function page($from, $whereSql, $order, $p, array $params): array
    {
        return q(
            "SELECT c.id, c.full_name, c.id_type, c.id_number, c.phone, c.license_expiry, c.notes, c.created_at, s.*
            $from $whereSql ORDER BY $order LIMIT {$p['per']} OFFSET {$p['offset']}",
            $params
        )->fetchAll();
    }

    public static function setVerification($docsVerifiedAt, $docsVerifiedBy, $id): void
    {
        q('UPDATE customers SET docs_verified_at = ?, docs_verified_by = ? WHERE id = ?', [$docsVerifiedAt, $docsVerifiedBy, $id]);
    }

    public static function stats($customerId): mixed
    {
        return q(customer_stats_sql(true), [$customerId])->fetch();
    }

    public static function findByAccountPhone($accountPhone): mixed
    {
        return q('SELECT id, full_name, email FROM customers WHERE account_phone = ?', [$accountPhone])->fetch();
    }

    public static function updateProfile($phone, $accountPhone, $email, $faculty, $emergencyName, $emergencyPhone, $id): void
    {
        q('UPDATE customers SET phone = ?, account_phone = ?, email = ?, faculty = ?, emergency_name = ?, emergency_phone = ? WHERE id = ?', [$phone, $accountPhone, $email, $faculty, $emergencyName, $emergencyPhone, $id]);
    }

    public static function replaceLicence($licenseExpiry, $licenseFile, $id): void
    {
        q('UPDATE customers SET license_expiry = ?, license_file = ?, docs_verified_at = NULL, docs_verified_by = NULL WHERE id = ?', [$licenseExpiry, $licenseFile, $id]);
    }

    public static function findClaimable($id): mixed
    {
        return q('SELECT * FROM customers WHERE id = ? AND password_hash IS NULL', [$id])->fetch();
    }

    public static function findAccountByIdNumber($idNumber): mixed
    {
        return q('SELECT id, password_hash FROM customers WHERE id_number = ?', [$idNumber])->fetch();
    }

    public static function insertAccount($fullName, $idType, $idNumber, $phone, $email, $emergencyName, $emergencyPhone, $licenseExpiry, $faculty, $icFile, $licenseFile, $accountPhone, $passwordHash, $accountCreatedAt, $passwordChangedAt): void
    {
        q(
            'INSERT INTO customers (full_name, id_type, id_number, phone, email, emergency_name, emergency_phone, license_expiry, faculty,
                                   ic_file, license_file, account_phone, password_hash, account_created_at, password_changed_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$fullName, $idType, $idNumber, $phone, $email, $emergencyName, $emergencyPhone, $licenseExpiry, $faculty, $icFile, $licenseFile, $accountPhone, $passwordHash, $accountCreatedAt, $passwordChangedAt]
        );
    }
}
