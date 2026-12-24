<?php
// Price groups (different prices per car) and pickup / drop-off locations, through the rules and the real pages.
use App\Repositories\BookingRepository;

$boss = make_user('boss', 'admin');
$cust = make_customer('Ali Ahmad', '0123456789');
$red = make_car('Red');
$big = make_car('Big');
q("INSERT INTO settings (name, value) VALUES ('photos_min_pickup', '0'), ('photos_min_return', '0'), ('online_enabled', '1'), ('online_min_notice_hours', '0') ON DUPLICATE KEY UPDATE value = VALUES(value)");
$set = function (string $k, string $v): void {
    q('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$k, $v]);
    settings_all(true);
    unset($GLOBALS['locationCache']);
};
$last = fn(): array => booking((int) q('SELECT MAX(id) FROM bookings')->fetchColumn());
$when = fn(string $t) => date('Y-m-d\TH:i', strtotime($t));

/* ---- one group: as before ---- */
check('one price for all cars', !prices_differ());
$web = new Browser();
check('home page says so', $web->get('')->has('Same price whichever one you take'));
$web->get('book.php?date=' . date('Y-m-d', strtotime('+2 days')) . '&time=10&hours=24');
check('one price for any car', $web->has('RM90') && $web->has('total, any car'));
check('no locations anywhere', !$web->has('Pickup:'));

/* ---- the admin makes a group ---- */
$a = new Browser();
$a->login('boss');
$a->post('pricing/index.php', ['action' => 'group_add', 'name' => 'SUV']);
$suv = (int) q("SELECT id FROM price_groups WHERE name = 'SUV'")->fetchColumn();
same('starts with the same packages', 5, (int) q('SELECT COUNT(*) FROM price_tiers WHERE group_id = ?', [$suv])->fetchColumn());
$page = 'pricing/index.php?group=' . $suv;
$a->post($page, ['action' => 'group_add', 'name' => 'suv']);
check('names are unique', $a->has('already a group with this name'), $a->messages());
foreach (q('SELECT * FROM price_tiers WHERE group_id = ?', [$suv])->fetchAll() as $t) {
    $a->post($page, ['action' => 'save', 'id' => $t['id'], 'hours' => $t['hours'], 'price' => (string) ($t['price'] * 2), 'km_included' => $t['km_included']]);
}
$std = q('SELECT id FROM price_tiers WHERE group_id = 1 LIMIT 1')->fetchColumn();
$a->post($page, ['action' => 'delete', 'id' => $std]);
check('a package of another group is not touched', $a->has('no longer exists') && (int) q('SELECT COUNT(*) FROM price_tiers WHERE group_id = 1')->fetchColumn() === 5, $a->messages());
$fees = ['action' => 'group_save', 'name' => 'SUV', 'late_fee' => '20', 'extra_km_first' => '10', 'extra_km_rate1' => '2', 'extra_km_rate2' => '3', 'extension_rate' => '15'];
$a->post($page, ['late_fee' => 'x'] + $fees);
check('fees must be amounts', $a->has('Late return must be an amount'), $a->messages());
$a->post($page, $fees);
$a->post($page, ['action' => 'group_cars', 'cars[0]' => $big]);
same('the car is in the group', $suv, (int) q('SELECT price_group_id FROM cars WHERE id = ?', [$big])->fetchColumn());
$a->post($page, ['action' => 'group_delete']);
check('a group with cars stays', $a->has('Move its cars'), $a->messages());
price_cache_clear();
check('prices differ now', prices_differ());
$terms = new Browser();
$terms->get('terms.php');
check('the terms show both price lists and fees', $terms->has('SUV') && $terms->has('RM180.00') && $terms->has('RM20.00 for each full hour late') && $terms->has('RM9.00 for each full hour late'));
check('home page: prices by kind of car', $web->get('')->has('Kind of car') && !$web->has('Same price whichever'));

/* ---- fees by group, locked into the booking ---- */
same('late fee', '40.00', late_fee(2, group_rates($suv)));
same('extra km', '35.00', extra_km_fee(15, group_rates($suv)));
same('extra km, standard', '80.00', extra_km_fee(100, group_rates(1)));
$form = fn(int $car, string $t, int $h, array $more = []) => $more + ['customer_id' => $cust, 'car_id' => $car, 'pickup' => $when($t), 'hours' => $h, 'promo_code' => ''];
$a->post('bookings/form.php', $form($big, '+1 day', 24));
$b = $last();
same('booked at the group price', ['180.00', $suv], [$b['final_price'], (int) $b['price_group_id']]);
q('UPDATE price_groups SET late_fee = 99, extension_rate = 99 WHERE id = ?', [$suv]);
price_cache_clear();
same('later fee changes do not touch it', ['20.00', '15.00'], [booking_rates($b)['late'], booking_rates($b)['ext']]);
same('extra time at its hourly rate', '30.00', extension_quote($b, 2)['extra_price']);
same('a new booking gets the new fees', '99.00', booking_rates(['fee_rates' => null, 'price_group_id' => $suv, 'car_id' => $big])['late']);
$set('late_fee_auto', '1');
$ch = auto_charges(booking((int) $b['id']), add_hours($b['return_at'], 3), (int) $b['km_allowance'] + 15);
same('fees at return', ['60.00', '35.00'], [array_column($ch, 'amount', 'type')['late'] ?? array_column($ch, 'amount', 'type')['extension'] ?? null, array_column($ch, 'amount', 'type')['extra_km'] ?? null]);
q('UPDATE price_groups SET late_fee = 20, extension_rate = 15 WHERE id = ?', [$suv]);
price_cache_clear();

/* ---- another car with other prices: staff choose ---- */
$edit = 'bookings/form.php?id=' . $b['id'];
$a->post($edit, $form($red, '+1 day', 24, ['pickup' => date('Y-m-d\TH:i', strtotime($b['pickup_at']))]));
check('asks which price', $a->has('Choose whether to keep the price') && (int) booking((int) $b['id'])['car_id'] === $big, $a->messages());
$q = json_decode($a->get('api/quote.php?' . http_build_query($form($red, '+1 day', 24, ['pickup' => date('Y-m-d\TH:i', strtotime($b['pickup_at'])), 'booking_id' => $b['id']])))->html, true);
same('both prices are shown', ['old' => 'RM180.00', 'new' => 'RM90.00'], $q['price_choice'] ?? null);
$a->post($edit, $form($red, '+1 day', 24, ['pickup' => date('Y-m-d\TH:i', strtotime($b['pickup_at'])), 'car_price' => 'old']));
$x = booking((int) $b['id']);
same('kept', [$red, '180.00', $suv], [(int) $x['car_id'], $x['final_price'], (int) $x['price_group_id']]);
$a->post($edit, $form($big, '+1 day', 24, ['pickup' => date('Y-m-d\TH:i', strtotime($b['pickup_at']))]));
same('back to its own car: nothing to ask', [$big, '180.00'], [(int) booking((int) $b['id'])['car_id'], booking((int) $b['id'])['final_price']]);
$a->post($edit, $form($red, '+1 day', 24, ['pickup' => date('Y-m-d\TH:i', strtotime($b['pickup_at'])), 'car_price' => 'new']));
$x = booking((int) $b['id']);
same('new car\'s price and fees', ['90.00', 1, '9.00'], [$x['final_price'], (int) $x['price_group_id'], booking_rates($x)['late']]);

/* ---- a promo code on an extended booking keeps the agreed extra time ---- */
$e = make_booking($cust, $red, '+20 days', 12);
q("INSERT INTO booking_extensions (booking_id, customer_id, extra_hours, old_return_at, new_return_at, extra_price, status, created_at) VALUES (?, ?, 2, ?, ?, 0, 'pending', ?)", [$e, $cust, booking($e)['return_at'], add_hours(booking($e)['return_at'], 2), now()]);
same('extended', null, extension_approve((int) db()->lastInsertId(), $boss));
same('12 h + 2 h at RM8', '86.00', booking($e)['final_price']);
q("INSERT INTO promotions (code, name, type, value, start_date, end_date) VALUES ('FIVE', 'Five', 'fixed', 5, '2020-01-01', '2099-01-01')");
$x = booking($e);
same('minus RM5', '81.00', build_quote(['customer_id' => $cust, 'car_id' => $red, 'pickup_at' => $x['pickup_at'], 'hours' => 14, 'promo_code' => 'FIVE', 'booking_id' => $e])['final_price']);
q("UPDATE bookings SET status = 'cancelled'");

/* ---- locations ---- */
$tab = 'settings/index.php?tab=places';
$a->post($tab, ['action' => 'save', 'locations_on' => '1']);
unset($GLOBALS['locationCache']);
settings_all(true);
check('on, but nothing in the list: stays off', !locations_on());
$a->post($tab, ['action' => 'place_save', 'id' => 0, 'name' => 'Main gate', 'address' => '1 Jalan Satu', 'maps_url' => 'javascript:alert(1)']);
check('map link is checked', $a->has('must start with https://'), $a->messages());
foreach (['Main gate' => '1 Jalan Satu', 'Airport' => '', 'Mall' => ''] as $n => $addr) {
    $a->post($tab, ['action' => 'place_save', 'id' => 0, 'name' => $n, 'address' => $addr, 'maps_url' => '']);
}
settings_all(true);
unset($GLOBALS['locationCache']);
check('on', locations_on() && count(locations()) === 3);
same('a car without a place is at the first one', 'Main gate', car_place_at($red, now()));

// Counter: hand over, return somewhere else, the car stays there
$a->post('bookings/form.php', $form($red, 'now', 6, ['pickup_place' => '', 'return_place' => 'Airport']));
$b = $last();
same('places of the booking', ['Main gate', 'Airport'], [$b['pickup_place'], $b['return_place']]);
$a->post('bookings/form.php', $form($red, '+2 days', 6, ['pickup_place' => 'Main gate', 'return_place' => '__other', 'return_place_other' => '  7 Private   Road ']));
$c = $last();
same('typed address', '7 Private Road', $c['return_place']);
check('warns that the car must be moved', $a->has('moved from Airport to Main gate'), $a->messages());
same('not on the to-do list yet: more than a day away', 0, count(cars_to_move()));
$a->post('bookings/checkout.php?id=' . $b['id'], ['mileage_pickup' => '1000', 'pickup_place' => 'Main gate']);
same('handed over', 'ongoing', booking((int) $b['id'])['status']);
check('car page: comes back to the airport', $a->get('cars/view.php?id=' . $red)->has('comes back to Airport'));
$a->post('bookings/checkin.php?id=' . $b['id'], ['mileage_return' => '1010', 'rating' => '5', 'comments' => '', 'returned_at' => date('Y-m-d\TH:i'), 'return_place' => 'Mall']);
same('the car is where it was really left', ['Mall', 'Mall'], [booking((int) $b['id'])['return_place'], q('SELECT place FROM cars WHERE id = ?', [$red])->fetchColumn()]);
check('and the next pickup gets a warning', $a->has('picks it up at Main gate'), $a->messages());
q('UPDATE bookings SET pickup_at = ?, return_at = ? WHERE id = ?', [at('+5 hours'), at('+11 hours'), $c['id']]);
check('dashboard: move the car', count(cars_to_move()) === 1 && $a->get('index.php')->has('Move Red from Mall to Main gate'));
$car = q('SELECT * FROM cars WHERE id = ?', [$red])->fetch();
$a->post('cars/edit.php?id=' . $red, ['nickname' => 'Red', 'plate_no' => $car['plate_no'], 'model' => 'Axia', 'year' => 2020, 'starting_mileage' => 1000, 'current_mileage' => 1010, 'status' => 'active',
    'road_tax_expiry' => '', 'insurance_expiry' => '', 'price_group_id' => 1, 'place' => 'Main gate']);
same('the admin corrects where the car is', 'Main gate', q('SELECT place FROM cars WHERE id = ?', [$red])->fetchColumn());
same('nothing to move any more', 0, count(cars_to_move()));

// Online: pickup where the car is, drop-off from the list only, a private address is never shown
$url = 'book.php?date=' . date('Y-m-d', strtotime('+4 days')) . '&time=10&hours=24';
$web->get($url);
check('each car has its price and place', $web->has('RM90') && $web->has('RM180') && $web->has('Pickup: Main gate'));
check('a typed address is not public', !$web->has('Private Road') && $web->has('we tell you when we confirm'));
$c1 = make_customer('Omar', '0198887777');
customer_set_password($c1, 'Sunny-day-77');
q("UPDATE customers SET ic_file = 'customers/a.jpg', license_file = 'customers/b.jpg' WHERE id = ?", [$c1]);
$set('online_mode', 'approval');
$om = new Browser();
$om->post('my/login.php', ['phone' => '0198887777', 'password' => 'Sunny-day-77']);
$book = ['promo_code' => '', 'pay_method' => 'counter', 'accept_terms' => '1', 'website' => ''];
$om->post($url . '&car=' . $big, $book + ['return_place' => '9 Somewhere Else']);
check('only places from the list', $om->has('Choose where you will return the car'), $om->messages());
$om->post($url . '&car=' . $big, $book + ['return_place' => 'Airport', 'pickup_place' => 'Mall']);
$r = q('SELECT * FROM booking_requests ORDER BY id DESC LIMIT 1')->fetch();
same('request: pickup where the car is, price of the car', ['Main gate', 'Airport', '180.00'], [$r['pickup_place'] ?? null, $r['return_place'] ?? null, $r['quoted_price'] ?? null]);
$req = 'bookings/request.php?id=' . $r['id'];
$a->get($req);
check('staff see both places', $a->has('Main gate') && $a->has('Airport') && $a->has('This car has other prices'));
$a->post($req, ['action' => 'approve', 'car_id' => $red, 'pickup_place' => 'Main gate', 'return_place' => 'Mall']);
check('another car: which price?', $a->has('Choose which price'), $a->messages());
$a->post($req, ['action' => 'approve', 'car_id' => $red, 'car_price' => 'old', 'pickup_place' => 'Main gate', 'return_place' => 'Mall']);
$b = $last();
same('approved: other car, price the customer saw, corrected drop-off', [$red, '180.00', 'Mall'], [(int) $b['car_id'], $b['final_price'], $b['return_place']]);
q("UPDATE bookings SET status = 'ongoing' WHERE id = ?", [$b['id']]);
$om->get('my/booking.php?code=' . booking_code($b));
check('customer sees the places and the rate for extra time', $om->has('Main gate') && $om->has('Mall') && $om->has('RM15.00 for each hour'), $om->messages());
$msg = customer_message('confirmed', message_booking((int) $b['id']))[1];
check('and in the message', str_contains($msg, 'Pickup at: Main gate, 1 Jalan Satu') && str_contains($msg, 'Return to: Mall'), $msg);
same('agreement opens', 200, $a->get('agreement.php?booking=' . $b['id'])->status);
check('with places and fees', $a->has('Return place') && $a->has('late return RM20.00'));

// Renaming and deleting
$mall = q("SELECT * FROM locations WHERE name = 'Mall'")->fetch();
$a->post($tab, ['action' => 'place_save', 'id' => $mall['id'], 'name' => 'City Mall', 'address' => '', 'maps_url' => '']);
same('new name on open bookings', 'City Mall', booking((int) $b['id'])['return_place']);
$a->post($tab, ['action' => 'place_delete', 'id' => $mall['id']]);
check('a place in use cannot be deleted', $a->has('an open booking uses it'), $a->messages());
q("UPDATE bookings SET status = 'cancelled'");
$a->post($tab, ['action' => 'place_delete', 'id' => $mall['id']]);
check('then it can', $a->has('Location deleted'), $a->messages());

// Switched off: as before
$a->post($tab, ['action' => 'save']);
check('off: nothing to choose', !str_contains($a->get('bookings/form.php')->html, 'name="pickup_place"') && !$web->get($url)->has('Pickup:'));
$a->post('bookings/form.php', $form($red, '+8 days', 6));
same('off: bookings have no places', [null, null], [$last()['pickup_place'], $last()['return_place']]);
foreach (['availability.php?pickup=' . $when('+9 days') . '&hours=6', 'cars/index.php', 'cars/view.php?id=' . $big, 'pricing/index.php', $page . '&calc=9', 'settings/index.php', 'settings/index.php?tab=fees', 'terms/edit.php', 'terms/history.php', 'reports.php'] as $p) {
    same($p . ' opens', 200, $a->get($p)->status);
}
same('no PHP errors', '', test_php_errors());
