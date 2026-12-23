<?php
// Extensions, overdue cars, handover and promo codes.
$u = make_user('amy');
$cust = make_customer('Ali');
$price = fn(int $h) => (float) calculate_price($h)['price'];
$extend = function (int $b, int $hours) use ($u, $cust): void {
    $x = booking($b);
    q("INSERT INTO booking_extensions (booking_id, customer_id, extra_hours, old_return_at, new_return_at, extra_price, status, created_at) VALUES (?, ?, ?, ?, ?, 0, 'pending', ?)",
        [$b, $x['customer_id'], $hours, $x['return_at'], add_hours($x['return_at'], $hours), now()]);
    same('extension approved', null, extension_approve((int) db()->lastInsertId(), $u));
};

// Paid booking, extended twice: in total the customer pays the price of the whole time, once.
$b = make_booking($cust, make_car('A'), '+1 day', 12);
record_payment($b, 'rental', 'cash', $price(12), null, null, $u, now());
$extend($b, 12);
$extend($b, 12);
$extra = (float) q("SELECT SUM(amount) FROM booking_charges WHERE booking_id = ? AND type = 'extension'", [$b])->fetchColumn();
same('12h + 12h + 12h costs the same as 36h', $price(36) - $price(12), $extra);
q("UPDATE booking_charges SET waived = 1 WHERE booking_id = ?", [$b]);
same('time given for free is not billed later', $price(48) - $price(36), extension_quote(booking($b), 12)['extra_price']);

// Unpaid and part-paid
$n = make_booking($cust, make_car('B'), '+1 day', 12);
record_payment($n, 'rental', 'cash', 20, null, null, $u, now());
$extend($n, 12);
$extend($n, 12);
same('unpaid: new price', $price(36), booking($n)['final_price']);
same('unpaid: rest to pay', $price(36) - 20, booking_balance(booking($n)));

// Overdue car
$late = make_car('Late');
$other = make_car('Free');
$out = make_booking($cust, $late, '-2 days', 24, ['status' => 'ongoing']);
$ids = fn(string $from, bool $staff) => array_map('intval', array_column(online_free_cars(at($from), at($from . ' +6 hours'), $staff), 'id'));
check('customers cannot book an overdue car for today', !in_array($late, $ids('+3 hours', false), true));
check('other cars stay bookable', in_array($other, $ids('+3 hours', false), true));
check('staff still see it', in_array($late, $ids('+3 hours', true), true));
check('later days are open', in_array($late, $ids('+3 days', false), true));
$quote = fn(string $when, bool $online) => build_quote(['customer_id' => $cust, 'car_id' => $late, 'pickup_at' => at($when), 'hours' => 6, 'promo_code' => '', 'booking_id' => 0, 'strict_gap' => $online]);
check('online price check says it is not back', str_contains(implode(' ', $quote('+3 hours', true)['errors']), 'not back'));
same('the counter gets a warning, not an error', [], $quote('+3 hours', false)['errors']);

// Handover
$next = make_booking(make_customer('Ben'), $late, '+1 hour', 6);
check('not while someone else has the car', str_contains((string) handover_problem(booking($next)), 'still out'));
q("UPDATE bookings SET status = 'completed', returned_at = ? WHERE id = ?", [now(), $out]);
same('fine once it is back', null, handover_problem(booking($next)));
q("UPDATE cars SET status = 'maintenance' WHERE id = ?", [$late]);
check('not from maintenance', str_contains((string) handover_problem(booking($next)), 'maintenance'));
q("UPDATE cars SET status = 'active' WHERE id = ?", [$late]);
$far = make_booking($cust, $late, '+2 days', 24);
check('not early over another booking', str_contains((string) handover_problem(booking($far)), 'booked for Ben'));
q("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$next]);
same('early is fine when nobody is in between', null, handover_problem(booking($far)));

// Promo code with one use left, two bookings at the same moment
q("INSERT INTO promotions (code, name, type, value, start_date, end_date, max_uses) VALUES ('ONCE', 'Once', 'fixed', 5, '2020-01-01', '2099-01-01', 1)");
$req = function (int $c, int $car): array {
    $x = q('SELECT * FROM customers WHERE id = ?', [$c])->fetch();
    q("INSERT INTO booking_requests (token, customer_id, full_name, id_type, id_number, phone, license_expiry, car_id, pickup_at, duration_hours, return_at, promo_code, quoted_price, pay_method, terms_accepted_at, created_at)
       VALUES (?, ?, ?, 'ic', ?, ?, ?, ?, ?, 24, ?, 'ONCE', 85, 'counter', ?, ?)", [request_token(), $c, $x['full_name'], $x['id_number'], $x['phone'], $x['license_expiry'], $car, at('+6 days'), at('+7 days'), now(), now()]);
    return q('SELECT * FROM booking_requests WHERE id = ?', [db()->lastInsertId()])->fetch();
};
$r1 = $req($cust, make_car('P1'));
$r2 = $req(make_customer('Cat'), make_car('P2'));
db()->beginTransaction();
[$first, $err] = online_make_booking($r1, (int) $r1['car_id'], $u, false);
same('first booking gets the code', null, $err);
$wait = test_parallel("\$r = q('SELECT * FROM booking_requests WHERE id = {$r2['id']}')->fetch(); db()->beginTransaction(); [\$id, \$err] = online_make_booking(\$r, {$r2['car_id']}, null, false); echo \$err ?? 'BOOKED'; \$err ? db()->rollBack() : db()->commit();");
usleep(700000);
db()->commit();
$second = $wait();
check('second booking is told the code is used up', !str_contains($second, 'BOOKED') && $second !== '', $second);
db()->beginTransaction();
[$third] = online_make_booking($r2, (int) $r2['car_id'], $u, false);
db()->commit();
same('approved by staff: booked at the normal price', 90.0, booking($third)['final_price']);
same('uses', 1, (int) q("SELECT COUNT(*) FROM bookings WHERE promotion_id IS NOT NULL AND status <> 'cancelled'")->fetchColumn());
