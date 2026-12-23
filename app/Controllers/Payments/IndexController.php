<?php

namespace App\Controllers\Payments;

use App\Repositories\PaymentRepository;

/**
 * Payments list.
 */
final class IndexController
{
    public function __invoke(): void
    {
        require_login();

        $method = get('method');
        $search = get('q');

        // Rental payments and extra-charge payments (charges paid together are one line).
        $union = "SELECT pay.kind, pay.booking_id, pay.method, pay.amount, pay.paid_at, pay.proof_file, c.full_name
            FROM payments pay JOIN bookings b ON b.id = pay.booking_id JOIN customers c ON c.id = b.customer_id
          UNION ALL
          SELECT 'charges' AS kind, ch.booking_id, ch.paid_method AS method, SUM(ch.amount) AS amount, ch.paid_at, MAX(ch.proof_file) AS proof_file, c.full_name
            FROM booking_charges ch JOIN bookings b ON b.id = ch.booking_id JOIN customers c ON c.id = b.customer_id
           WHERE ch.paid_at IS NOT NULL AND ch.waived = 0
           GROUP BY ch.booking_id, ch.paid_at, ch.paid_method, c.full_name";
        $where  = [];
        $params = [];
        if (isset(payment_methods()[$method])) {
            $where[]  = 'x.method = ?';
            $params[] = $method;
        } else {
            $method = '';
        }
        if ($search !== '') {
            $where[] = '(x.full_name LIKE ? OR x.booking_id = ?)';
            array_push($params, '%' . $search . '%', ctype_digit(ltrim($search, '#')) ? (int) ltrim($search, '#') : 0);
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $from     = "FROM ($union) x";

        $p = paginate((int) PaymentRepository::count($from, $whereSql, $params));
        $payments = PaymentRepository::page($from, $whereSql, $p, $params);

        $title = 'Payments';
        view('payments/index', get_defined_vars());
    }
}
