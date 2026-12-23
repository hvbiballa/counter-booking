<?php
// Customers, through the real pages: accounts, account requests, cancelling.
$adminId = make_user('boss', 'admin');
$car = make_car('Red');
$old = make_customer('Siti Aminah', '0123456789');
$last4 = substr(q('SELECT id_number FROM customers WHERE id = ?', [$old])->fetchColumn(), -4);
$pw = 'Sunny-day-77';

// Someone who knows the phone and the last 4 digits gets nothing but a request
$web = new Browser();
$web->post('my/signup.php', ['action' => 'lookup', 'lookup_phone' => '0123456789', 'lookup_last4' => $last4]);
check('record found', $web->has('Ask for my account link'), $web->messages());
check('no way to set a password here', !str_contains($web->html, 'type="password"'));
$web->post('my/signup.php', ['action' => 'claim', 'password' => $pw, 'password2' => $pw, 'email' => 'thief@example.com', 'accept_terms' => '1'], '');
check('request sent', $web->has('WhatsApp number we have on file'), $web->messages());
$row = q('SELECT password_hash, email FROM customers WHERE id = ?', [$old])->fetch();
same('nothing was changed', [null, null], [$row['password_hash'], $row['email']]);
same('account page still closed', '/login', $web->get('my/index.php')->url);
claim_request($old, '1.2.3.4');
same('one request at a time', 1, count(claims_pending()));

// Staff approve: a link for the number on file
$boss = new Browser();
$boss->login('boss');
check('listed under Online bookings', $boss->get('bookings/requests.php')->has('Siti Aminah'));
$boss->post("customers/view.php?id=$old", ['action' => 'account_link']);
check('link made', (bool) preg_match('~reset-password/([a-f0-9]{48})~', $boss->html, $m), $boss->messages());
same('request closed', 0, count(claims_pending()));
$web->post('my/reset.php', ['password' => $pw, 'password2' => $pw], 'my/reset.php?token=' . ($m[1] ?? ''));
check('password set with the link', q('SELECT password_hash FROM customers WHERE id = ?', [$old])->fetchColumn() !== null, $web->messages());
$mine = new Browser();
$mine->post('my/login.php', ['phone' => '0123456789', 'password' => $pw]);
same('customer can log in', '/account', $mine->url);

// Decline
$c2 = make_customer('Omar', '0198887777');
claim_request($c2, '1.2.3.4');
$boss->post("customers/view.php?id=$c2", ['action' => 'claim_decline']);
same('declined', 'declined', q('SELECT status FROM account_claims WHERE customer_id = ?', [$c2])->fetchColumn());

// The customer's own booking: part paid cannot be cancelled online, unpaid can
$b = make_booking($old, $car, '+3 days', 24);
$b2 = make_booking($old, $car, '+6 days', 24);
record_payment($b, 'rental', 'cash', 40, null, null, $adminId, now());
$page = 'my/booking.php?code=' . booking_code($b);
$mine->get($page);
check('shows what is left', $mine->has('Still to pay') && $mine->has('RM50.00'), $mine->messages());
$mine->post($page, ['action' => 'cancel']);
same('part-paid booking stays', 'confirmed', booking($b)['status']);
$mine->post('my/booking.php?code=' . booking_code($b2), ['action' => 'cancel']);
same('unpaid booking is cancelled', 'cancelled', booking($b2)['status']);
$omar = make_booking($c2, $car, '+9 days', 24);
same('nobody sees another customer\'s booking', 404, $mine->get('my/booking.php?code=' . booking_code($omar))->status);

// New customer
$new = new Browser();
$pic = $GLOBALS['testEnv']['dir'] . '/pic.png';
file_put_contents($pic, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
$photo = new CURLFile($pic, 'image/png', 'pic.png');
$new->post('my/signup.php', ['action' => '', 'full_name' => 'New Person', 'id_type' => 'ic', 'id_number' => '950505055555', 'phone' => '0171112222', 'email' => '', 'license_expiry' => date('Y-m-d', strtotime('+1 year')),
    'faculty' => '', 'emergency_name' => 'Mum', 'emergency_phone' => '0171113333', 'password' => $pw, 'password2' => $pw, 'accept_terms' => '1', 'website' => '', 'ic_file' => $photo, 'license_file' => $photo]);
check('ID copies cannot be opened by others', (function () use ($web) {
    $f = q("SELECT ic_file FROM customers WHERE full_name = 'New Person'")->fetchColumn();
    return $f && $web->get('file.php?f=' . $f)->url === '/staff/login';
})());
check('sign up', (bool) q("SELECT 1 FROM customers WHERE account_phone IS NOT NULL AND full_name = 'New Person'")->fetchColumn(), $new->messages());

// Public pages
foreach (['', 'book', 'terms'] as $p) {
    same('/' . $p . ' opens', 200, $new->get($p)->status);
}
foreach (['.env', 'config/config.php', 'tests/run.php', 'database/schema.sql', 'app/bootstrap.php', 'storage/backups/'] as $secret) {
    same($secret . ' is not served', 404, $web->get($secret)->status);
}
// Every style sheet, script and picture the pages ask for exists
foreach (['book', 'login', 'staff/login'] as $p) {
    preg_match_all('~(?:href|src)="/(assets/[^"?]+)~', (new Browser())->get($p)->html, $m);
    check($p . ' uses assets', count($m[1]) > 2);
    foreach ($m[1] as $a) {
        check($a . ' exists', is_file(APP_ROOT . '/' . $a));
    }
}
same('no PHP errors', '', test_php_errors());
