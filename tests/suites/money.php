<?php
// Payments in parts, refunds and deposits.
use App\Repositories\BookingRepository;

$u = make_user('amy');
$car = make_car('Red');
$cust = make_customer('Ali');
$pay = fn(int $b, float $amt, string $kind = 'rental', string $method = 'cash') => record_payment($b, $kind, $method, $amt, null, null, $GLOBALS['u'] ?? 1, now());

// In parts
$b = make_booking($cust, $car, '+1 day', 24); // RM90
record_payment($b, 'rental', 'cash', 30, null, null, $u, now());
same('after a part payment', 'unpaid', booking($b)['payment_status']);
same('balance', 60.0, booking_balance(booking($b)));
check('more than the balance is refused', refused(fn() => record_payment($b, 'rental', 'cash', 60.01, null, null, $u, now())) !== null);
check('zero is refused', refused(fn() => record_payment($b, 'rental', 'cash', 0, null, null, $u, now())) !== null);
same('a part-paid booking cannot be cancelled online', 0, BookingRepository::cancelUnpaid($b));
record_payment($b, 'rental', 'duitnow', 60, null, null, $u, now());
same('after the rest', 'paid', booking($b)['payment_status']);
same('balance', 0.0, booking_balance(booking($b)));
check('a paid booking cannot be paid again', refused(fn() => record_payment($b, 'rental', 'cash', 1, null, null, $u, now())) !== null);

// Refunds
check('more than was paid is refused', refused(fn() => record_refund($b, 'rental', 'cash', 90.01, 'x', $u, now())) !== null);
record_refund($b, 'rental', 'cash', 20, 'Car had no aircon', $u, now());
same('refunded', 20.0, booking($b)['refunded_amount']);
same('a refund does not reopen the debt', 'paid', booking($b)['payment_status']);
same('still refundable', 70.0, refundable($b)['rental']);
same('nothing overpaid', 0.0, booking_overpaid(booking($b)));
q("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$b]);
same('cancelled: the rest is to give back', 70.0, booking_overpaid(booking($b)));

// Free booking
$free = make_booking($cust, $car, '+3 days', 6, ['final_price' => 0, 'discount' => 40]);
record_payment($free, 'rental', 'cash', 0, null, null, $u, now());
same('a free booking can be marked paid', 'paid', booking($free)['payment_status']);

// Deposit
$d = make_booking($cust, $car, '+5 days', 12); // RM70
record_payment($d, 'deposit', 'cash', 100, null, null, $u, now());
same('deposit held', 100.0, booking($d)['deposit_held']);
same('a deposit is not a payment', 70.0, booking_balance(booking($d)));
add_charge($d, 'other', 'Cleaning', '25.00', true, $u);
same('used for rental and charge', 95.0, use_deposit($d, $u));
same('rental is paid', 'paid', booking($d)['payment_status']);
same('charges due', 0.0, charges_due($d));
same('left of the deposit', 5.0, booking($d)['deposit_held']);
check('more than the deposit is refused', refused(fn() => record_refund($d, 'deposit', 'cash', 5.01, null, $u, now())) !== null);
record_refund($d, 'deposit', 'cash', 5, null, $u, now());
same('deposit returned', 0.0, booking($d)['deposit_held']);
same('paid charges can be refunded', 25.0, refundable($d)['charges']);
record_refund($d, 'charges', 'cash', 25, 'Was clean', $u, now());
same('only once', 0.0, refundable($d)['charges']);
$late = make_booking($cust, $car, '+9 days', 6, ['status' => 'completed']);
check('no deposit after the rental', refused(fn() => record_payment($late, 'deposit', 'cash', 50, null, null, $u, now())) !== null);

// Drawer: 30 - 20 + 0 + 100 (deposit in) + 70 + 25 (from deposit) - 95 - 5 - 25
same('cash that should be in the drawer', 80.0, cash_expected(today()));
$in = "(SELECT paid_at, amount, method FROM payments WHERE kind IN " . INCOME_KINDS_SQL . " UNION ALL SELECT paid_at, amount, paid_method FROM booking_charges WHERE waived = 0 AND paid_at IS NOT NULL) x";
same('income leaves the deposit out: 90 - 20 + 70 + 25 - 25', 140.0, q("SELECT SUM(amount) FROM $in")->fetchColumn());

// Two people press "Record payment" at the same moment
$two = make_booking($cust, $car, '+12 days', 24);
db()->beginTransaction();
q('SELECT id FROM bookings WHERE id = ? FOR UPDATE', [$two]);
$other = test_parallel("try { record_payment($two, 'rental', 'cash', 90, null, null, $u, now()); echo 'RECORDED'; } catch (RuntimeException \$e) { echo \$e->getMessage(); }");
usleep(700000);
insert_payment($two, 'rental', 'cash', 90, null, null, $u, now());
sync_booking_payments($two);
db()->commit();
check('the second one is refused', str_contains($other(), 'already paid'));
same('paid once', 90.0, booking($two)['paid_amount']);

// The price of a paid booking goes down
q('UPDATE bookings SET final_price = 70 WHERE id = ?', [$two]);
same('the difference is to give back', 20.0, booking_overpaid(booking($two)));
