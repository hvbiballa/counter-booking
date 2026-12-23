<?php

namespace App\Controllers\Api;

use App\Repositories\CustomerRepository;

/**
 * Customer search for the booking form (JSON).
 */
final class CustomersController
{
    public function __invoke(): void
    {
        if (!current_user()) {
            json_out(['error' => 'Not logged in'], 401);
        }

        $search = get('q');
        if (mb_strlen($search) < 2) {
            json_out(['results' => []]);
        }

        $like = '%' . $search . '%';
        $rows = CustomerRepository::quickSearch($like, $like, $like);

        json_out(['results' => array_map(fn($r) => [
            'id'      => (int) $r['id'],
            'name'    => $r['full_name'],
            'detail'  => strtoupper($r['id_type']) . ' ' . $r['id_number'] . ', ' . $r['phone'],
            'expired' => $r['license_expiry'] < today(),
        ], $rows)]);
    }
}
