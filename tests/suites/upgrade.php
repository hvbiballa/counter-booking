<?php
// The database upgrade from v1.9, and backups.
$db = TEST_DB_PREFIX . 'old_' . getmypid();
$old = test_db_create($db, __DIR__ . '/../fixtures/schema-v1.9.sql');
$old->exec("INSERT INTO users (id, name, username, password_hash, role) VALUES (1, 'Boss', 'boss', 'x', 'admin');
    INSERT INTO cars (id, nickname, plate_no, model, year) VALUES (1, 'Red', 'ABC1', 'Axia', 2020);
    INSERT INTO customers (id, full_name, id_type, id_number, phone, license_expiry) VALUES (1, 'Ali', 'ic', '900101010001', '0120000001', '2030-01-01');
    INSERT INTO bookings (id, customer_id, car_id, pickup_at, duration_hours, return_at, base_price, price_breakdown, final_price, payment_status, updated_at)
      VALUES (1, 1, 1, '2026-01-01 10:00', 24, '2026-01-02 10:00', 90, '24h', 90, 'paid', '2026-01-03'), (2, 1, 1, '2026-02-01 10:00', 24, '2026-02-02 10:00', 90, '24h', 90, 'unpaid', '2026-02-03');
    INSERT INTO payments (booking_id, method, amount, recorded_by, paid_at) VALUES (1, 'cash', 90, 1, '2026-01-02 10:00')");
test_import($old, APP_ROOT . '/database/migrate-v2.0.sql');
test_import($old, APP_ROOT . '/database/migrate-v2.1.sql');
same('bookings keep the fees that applied', ['1', 'RM 9.00', 'RM 8.00'], (function () use ($old) {
    $b = $old->query('SELECT price_group_id, fee_rates FROM bookings WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    $r = json_decode($b['fee_rates'], true);
    return [(string) $b['price_group_id'], 'RM ' . $r['late'], 'RM ' . $r['ext']];
})());
$rows = $old->query('SELECT paid_amount, updated_at FROM bookings ORDER BY id')->fetchAll(PDO::FETCH_NUM);
same('payments are carried over', [['90.00', '2026-01-03 00:00:00'], ['0.00', '2026-02-03 00:00:00']], $rows);
same('old payments are rental payments', 'rental', $old->query('SELECT kind FROM payments')->fetchColumn());
$shape = fn(string $d) => [
    q('SELECT table_name, column_name, column_type, is_nullable, column_default FROM information_schema.columns WHERE table_schema = ? ORDER BY 1, ordinal_position', [$d])->fetchAll(PDO::FETCH_NUM),
    q('SELECT table_name, index_name, non_unique, seq_in_index, column_name FROM information_schema.statistics WHERE table_schema = ? ORDER BY 1, 2, 4', [$d])->fetchAll(PDO::FETCH_NUM)];
check('upgraded database = new install', $shape($db) === $shape((string) q('SELECT DATABASE()')->fetchColumn()));

// Backups
mkdir(STORAGE_ROOT . '/uploads/customers');
$content = random_bytes(3000);
$name = str_repeat('ab', 16) . '.jpg';
file_put_contents(STORAGE_ROOT . '/uploads/customers/' . $name, $content);
file_put_contents(STORAGE_ROOT . '/uploads/customers/empty.txt', '');
$tar = backup_files_create();
$phar = new PharData($tar);
check('the file is in the backup, unchanged', $phar['storage/uploads/customers/' . $name]->getContent() === $content);
same('all files', 2, iterator_count(new RecursiveIteratorIterator($phar)));
unset($phar);
same('nothing new: no second backup', null, backup_files_create());
file_put_contents(STORAGE_ROOT . '/uploads/customers/new.txt', 'x');
sleep(1);
check('a changed folder is saved again', backup_files_create() !== null);
sleep(1);
backup_files_create(true);
$files = array_values(array_filter(backup_list(), fn($b) => $b['kind'] === 'files'));
same('only the newest two are kept', 2, count($files));
$sql = backup_create();
check('the database backup is readable', str_contains((string) gzdecode(file_get_contents($sql)), 'account_claims'));
check('both can be downloaded', backup_path(basename($sql)) !== null && backup_path($files[0]['name']) !== null);
foreach (['../.env', 'backup-20260101-000000-files.tar/../x', "backup-20260101-000000-files.tar\n", 'env'] as $bad) {
    same('not a backup: ' . $bad, null, backup_path($bad));
}

// The daily tasks run (nothing is sent: no email or Telegram is set up)
check('daily backup task', str_contains(job_backup(), 'files unchanged'));
make_booking(make_customer('Ali'), make_car('Red'), '-2 days', 24, ['status' => 'ongoing']);
foreach (['job_customer_reminders', 'job_staff_alerts', 'job_daily_summary', 'job_license_reminders'] as $job) {
    check($job . ' runs', is_string($job()));
}
