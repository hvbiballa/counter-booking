<?php

namespace App\Controllers;

use App\Repositories\CashRepository;
use App\Repositories\ChargeRepository;
use App\Repositories\PaymentRepository;

/**
 * Daily cash close: count the cash in the drawer and compare it with the cash recorded in the system.
 */
final class CashController
{
    public function __invoke(): void
    {
        $user = require_login();

        $date = parse_date(get('date')) ?? today();
        if ($date > today()) {
            $date = today();
        }
        $errors = [];
        $counted = '';
        $note = '';

        if (is_post()) {
            $date    = parse_date(post('date')) ?? today();
            $counted = post('counted');
            $note    = trim(post('note'));
            $amount  = to_money(str_replace(',', '', $counted));
            if ($amount === null) {
                $errors[] = 'Enter the cash you counted, e.g. 240 or 240.50.';
            }
            if ($date > today()) {
                $errors[] = 'You cannot close a day in the future.';
            }
            $expected = cash_expected($date);
            if (!$errors && abs((float) $amount - $expected) >= 0.01 && $note === '') {
                $errors[] = 'The count does not match the system. Add a note explaining the difference.';
            }
            if (!$errors) {
                CashRepository::insertClose($date, number_format($expected, 2, '.', ''), $amount, $note !== '' ? mb_substr($note, 0, 255) : null, $user['id'], now());
                $diff = (float) $amount - $expected;
                log_activity('cash.close', 'Closed cash for ' . format_date($date) . ': counted ' . money($amount) . ', system ' . money($expected)
                    . (abs($diff) >= 0.01 ? ', difference ' . money_diff($diff) : ', matched'));
                if (abs($diff) >= 0.01) {
                    telegram_alert('cash_diff', null, '⚠️ <b>Cash difference</b> on ' . tg(format_date($date)) . ': counted ' . tg(money($amount)) . ', system ' . tg(money($expected))
                        . ' (' . tg(money_diff($diff)) . ")\nBy " . tg($user['name']) . ($note !== '' ? ': ' . tg($note) : ''));
                }
                flash(abs($diff) < 0.01 ? 'success' : 'warning', abs($diff) < 0.01 ? 'Cash closed. It matches.' : 'Cash closed with a difference of ' . money_diff($diff) . '.');
                redirect('cash.php?date=' . $date);
            }
        }

        $from = $date . ' 00:00:00';
        $to   = date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00';
        $items = array_merge(
            PaymentRepository::cashBetween($from, $to),
            ChargeRepository::cashBetween($from, $to)
        );
        usort($items, fn($a, $b) => strcmp($a['at'], $b['at']));
        $expected = cash_expected($date);
        $closes = CashRepository::closesOn($date);
        $history = is_admin() ? CashRepository::recentCloses() : [];

        $title = 'Cash close';
        view('cash', get_defined_vars());
    }
}
