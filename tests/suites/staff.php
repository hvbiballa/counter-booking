<?php
// The counter, through the real pages: book, pay in parts, deposit, hand over, return, refund. And logins.
use App\Repositories\UserRepository;

$adminId = make_user('boss', 'admin');
$amyId = make_user('amy');
$car = make_car('Red');
$cust = make_customer('Ali Ahmad');
q("INSERT INTO settings (name, value) VALUES ('photos_min_pickup', '0'), ('photos_min_return', '0') ON DUPLICATE KEY UPDATE value = VALUES(value)");

$amy = new Browser();
$amy->get('bookings/index.php');
same('not logged in: sent to the login', '/staff/login', $amy->url);
check('wrong password', $amy->login('amy', 'nope')->has('Wrong username or password'));
$amy->login('amy');
same('logged in, back to the page asked for', '/staff/bookings', $amy->url);
same('staff cannot open admin pages', 404, $amy->get('settings/index.php')->status);

// Book and pay in parts
$amy->post('bookings/form.php', ['customer_id' => $cust, 'car_id' => $car, 'pickup' => date('Y-m-d\TH:i'), 'hours' => 24, 'promo_code' => '']);
$id = (int) q('SELECT MAX(id) FROM bookings')->fetchColumn();
check('booking created', $id > 0 && $amy->url === '/staff/bookings/' . $id, $amy->messages());
$amy->post("payments/create.php?booking_id=$id", ['method' => 'cash', 'amount' => '30', 'paid_at' => date('Y-m-d\TH:i'), 'note' => '']);
check('part payment', $amy->has('Still to pay: RM60.00') && $amy->has('Part paid'), $amy->messages());
$amy->post("payments/create.php?booking_id=$id", ['method' => 'cash', 'amount' => '61', 'paid_at' => date('Y-m-d\TH:i'), 'note' => '']);
check('too much is refused', $amy->has('Only RM60.00 is left to pay'), $amy->messages());
$amy->post("payments/create.php?booking_id=$id&for=deposit", ['method' => 'cash', 'amount' => '50', 'paid_at' => date('Y-m-d\TH:i'), 'note' => '']);
check('deposit', $amy->has('Deposit of RM50.00 recorded'), $amy->messages());
check('a form without the security code is refused', (function () use ($amy, $id) {
    $amy->html = '';
    return $amy->post("payments/create.php?booking_id=$id", ['method' => 'cash', 'amount' => '1'], '')->status === 400;
})());

// Hand over
q("UPDATE cars SET status = 'maintenance' WHERE id = ?", [$car]);
$amy->post("bookings/checkout.php?id=$id", ['mileage_pickup' => '1000']);
check('not from maintenance', $amy->has('in maintenance') && booking($id)['status'] === 'confirmed', $amy->messages());
q("UPDATE cars SET status = 'active' WHERE id = ?", [$car]);
$amy->post("bookings/checkout.php?id=$id", ['mileage_pickup' => '1000']);
same('handed over', 'ongoing', booking($id)['status']);
$amy->post("bookings/checkin.php?id=$id", ['mileage_return' => '1050', 'rating' => '5', 'comments' => '', 'returned_at' => date('Y-m-d\TH:i')]);
check('returned', booking($id)['status'] === 'completed', $amy->messages());

// Settle from the deposit, refunds
$amy->post("payments/refund.php?booking_id=$id", ['action' => 'use_deposit'], "bookings/view.php?id=$id");
check('deposit too small for part of it: uses what is there', $amy->has('RM50.00 was taken from the deposit'), $amy->messages());
same('rest', 10.0, booking_balance(booking($id)));
$amy->post("payments/create.php?booking_id=$id", ['method' => 'duitnow', 'amount' => '10', 'paid_at' => date('Y-m-d\TH:i'), 'note' => '']);
same('paid', 'paid', booking($id)['payment_status']);
check('staff cannot refund the rental', $amy->get("payments/refund.php?booking_id=$id")->has('Only an admin can refund'), $amy->messages());

$boss = new Browser();
$boss->login('boss');
$boss->post("payments/refund.php?booking_id=$id", ['what' => 'rental', 'method' => 'cash', 'amount' => '15', 'note' => '']);
check('a refund needs a reason', $boss->has('Write the reason'), $boss->messages());
$boss->post("payments/refund.php?booking_id=$id", ['what' => 'rental', 'method' => 'cash', 'amount' => '15', 'note' => 'Flat tyre']);
check('refund', $boss->has('RM15.00 refunded') && (float) booking($id)['refunded_amount'] === 15.0, $boss->messages());
foreach (['reports.php', 'cash.php', 'payments/index.php', "customers/view.php?id=$cust", "agreement.php?booking=$id", 'bookings/index.php', 'index.php', 'activity.php', 'staff/index.php', 'bookings/requests.php'] as $page) {
    same($page . ' opens', 200, $boss->get($page)->status);
}
check('report shows the refund', $boss->get('reports.php')->has('after RM15.00 refunds'));
$csv = $boss->get('reports.php?export=csv')->html;
check('one line per booking in the export', substr_count($csv, 'Ali Ahmad') <= 1, substr($csv, 0, 300));

// Changing the price of a paid booking: correct the last payment, or refuse when it is too small
$id2 = make_booking($cust, $car, '+3 days', 24);
record_payment($id2, 'rental', 'cash', 85, null, null, $adminId, now());
record_payment($id2, 'rental', 'cash', 5, null, null, $adminId, now());
$edit = ['customer_id' => $cust, 'car_id' => $car, 'pickup' => date('Y-m-d\TH:i', strtotime('+3 days')), 'hours' => 12, 'promo_code' => ''];
$boss->post("bookings/form.php?id=$id2", $edit + ['settle' => 'correct']);
check('last payment too small', $boss->has('record a refund on the booking page'), $boss->messages());
$boss->post("bookings/form.php?id=$id2", $edit + ['settle' => 'keep']);
same('kept: the booking keeps the price it was paid at', 90.0, booking($id2)['final_price']);
$id3 = make_booking($cust, $car, '+5 days', 24);
record_payment($id3, 'rental', 'cash', 80, null, null, $adminId, now());
$boss->post("bookings/form.php?id=$id3", ['pickup' => date('Y-m-d\TH:i', strtotime('+5 days'))] + $edit);
check('part-paid booking gets cheaper: told what to give back', $boss->has('RM10.00 more than the new price') && booking($id3)['payment_status'] === 'paid', $boss->messages());

// Cancel after a payment
$boss->post('bookings/status.php', ['id' => $id2, 'status' => 'cancelled'], "bookings/view.php?id=$id2");
check('cancelled booking shows the money to give back', $boss->has('RM90.00 can be given back'), $boss->messages());

// A password change logs out the other devices
$phone = new Browser();
$phone->login('amy');
$amy->post('account.php', ['current' => 'Test-pass-1', 'current_password' => 'Test-pass-1', 'new' => 'Other-pass-2', 'new_password' => 'Other-pass-2', 'repeat' => 'Other-pass-2', 'confirm' => 'Other-pass-2', 'confirm_password' => 'Other-pass-2']);
check('password changed', $amy->has('Password changed'), $amy->messages());
same('this device stays logged in', '/staff', $amy->get('index.php')->url);
same('the phone is logged out', '/staff/login', $phone->get('index.php')->url);
$phone->login('amy', 'Other-pass-2');
$amy->post('account.php', ['action' => 'logout_others']);
same('log out other devices', '/staff/login', $phone->get('index.php')->url);
$phone->login('amy', 'Other-pass-2');
$boss->post("staff/edit.php?id=$amyId", ['name' => 'Amy', 'username' => 'amy', 'role' => 'staff', 'is_active' => '1', 'password' => 'Third-pass-3', 'confirm_password' => 'Third-pass-3']);
same('admin sets a new password: logged out everywhere', '/staff/login', $amy->get('index.php')->url);

// 2-step login: the admin decides
$boss->post('settings/index.php?tab=security', ['action' => 'save', 'two_step_policy' => 'admins']);
same('policy saved', 'admins', q("SELECT value FROM settings WHERE name = 'two_step_policy'")->fetchColumn());
same('the admin has to set it up first', '/staff/account', $boss->get('reports.php')->url);
$amy->login('amy', 'Third-pass-3');
same('staff are not affected', '/staff', $amy->get('index.php')->url);
same('logging out still works', 200, (new Browser())->get('login.php')->status);
$boss->post('account.php', ['action' => '2fa_start']);
$secret = preg_match('/\b([A-Z2-7]{16,64})\b/', str_replace(' ', '', strip_tags(preg_replace('/<script.*?<\/script>/s', '', $boss->html))), $m) ? $m[1] : '';
if (!preg_match('/secret=([A-Z2-7]+)/', $boss->html, $m2)) {
    preg_match_all('/[A-Z2-7]{4}(?: [A-Z2-7]{4})+/', $boss->html, $m2);
    $secret = str_replace(' ', '', $m2[0][0] ?? $secret);
} else {
    $secret = $m2[1];
}
$boss->post('account.php', ['action' => '2fa_confirm', 'code' => totp_code($secret, intdiv(time(), 30))], '');
same('2-step is on', 1, (int) q('SELECT totp_enabled FROM users WHERE id = ?', [$adminId])->fetchColumn());
same('then everything opens', '/admin/reports', $boss->get('reports.php')->url);
$boss->post('account.php', ['action' => '2fa_off', 'password' => 'Test-pass-1', 'code' => totp_code($secret, intdiv(time(), 30))]);
same('cannot be turned off while required', 1, (int) q('SELECT totp_enabled FROM users WHERE id = ?', [$adminId])->fetchColumn());
$again = new Browser();
$again->login('boss');
check('login asks for the code', $again->has('code') && $again->url === '/staff/login');
$again->post('login.php', ['step' => '2fa', 'code' => totp_code($secret, intdiv(time(), 30))], '');
same('logged in with the code', '/staff', $again->url);
UserRepository::disableTwoStep($adminId);

same('no PHP errors', '', test_php_errors());
