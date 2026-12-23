<?php

namespace App\Repositories;

/** SQL for terms data used by the controllers. */
final class TermsRepository
{
    public static function count(): mixed
    {
        return q('SELECT COUNT(*) FROM terms_versions')->fetchColumn();
    }

    public static function history($p): array
    {
        return q(
            "SELECT v.id, v.change_type, v.note, v.created_at, u.name AS created_by_name
             FROM terms_versions v LEFT JOIN users u ON u.id = v.created_by
            ORDER BY v.id DESC LIMIT {$p['per']} OFFSET {$p['offset']}"
        )->fetchAll();
    }

    public static function latestId(): mixed
    {
        return q('SELECT MAX(id) FROM terms_versions')->fetchColumn();
    }
}
