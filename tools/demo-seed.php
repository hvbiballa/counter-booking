<?php
// Fills a fresh demo database: admin + staff accounts, 4 cars, one verified customer,
// online booking switched on. Run with:  php tools/setup.php --demo
// Passwords are made up on each PC and shown once. Not for a real business.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once dirname(__DIR__) . '/app/bootstrap.php';

if ((int) q('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    echo "There is data already, no demo data added.\n";
    return;
}

$demoPw = array_map(fn() => bin2hex(random_bytes(6)), ['admin' => 1, 'staff' => 1, 'customer' => 1]);
q("INSERT INTO users (name, username, password_hash, role) VALUES (?, ?, ?, 'admin'), (?, ?, ?, 'staff')",
    ['Demo Admin', 'admin', password_hash($demoPw['admin'], PASSWORD_DEFAULT), 'Demo Staff', 'staff', password_hash($demoPw['staff'], PASSWORD_DEFAULT)]);
$adminId = (int) q("SELECT id FROM users WHERE username = 'admin'")->fetchColumn();

$cars = [
    ['Myvi',  'DEM 1001', 'Perodua Myvi 1.5', 2021, 40000],
    ['Axia',  'DEM 1002', 'Perodua Axia',     2020, 52000],
    ['Bezza', 'DEM 1003', 'Perodua Bezza',    2022, 31000],
    ['Alza',  'DEM 1004', 'Perodua Alza',     2023, 15000],
];
foreach ($cars as $c) {
    q('INSERT INTO cars (nickname, plate_no, model, year, starting_mileage, current_mileage, road_tax_expiry, insurance_expiry)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$c[0], $c[1], $c[2], $c[3], $c[4], $c[4], date('Y-m-d', strtotime('+200 days')), date('Y-m-d', strtotime('+250 days'))]);
}

// Verified returning customer, with sample document images already on file.
$dir = STORAGE_ROOT . '/uploads/customers';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}
foreach (['d3e0a1c0de000000000000000000a001.jpg', 'd3e0a1c0de000000000000000000a002.jpg'] as $f) {
    copy(__DIR__ . '/demo-files/' . $f, $dir . '/' . $f);
}
q("INSERT INTO customers (full_name, id_type, id_number, phone, license_expiry, ic_file, license_file, docs_verified_at, docs_verified_by, created_by)
   VALUES ('Ahmad Demo', 'ic', '900101015555', '0123456789', '2028-12-31',
           'customers/d3e0a1c0de000000000000000000a001.jpg', 'customers/d3e0a1c0de000000000000000000a002.jpg', ?, ?, ?)",
    [now(), $adminId, $adminId]);

customer_set_password((int) db()->lastInsertId(), $demoPw['customer']); // Ahmad logs in with 0123456789

set_setting('online_enabled', '1');
set_setting('online_mode', 'verified');
terms_current(); // creates the first version of the terms
log_activity('settings.save', 'Demo data created (accounts, cars, verified customer)', null, null, null, 'system');
echo "Demo data created. Write these down, they are not shown again:\n  Admin     admin / {$demoPw['admin']}\n  Staff     staff / {$demoPw['staff']}\n  Customer  0123456789 / {$demoPw['customer']}\n";
