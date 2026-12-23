<?php
// Scheduled jobs, run by cron.php every few minutes (see README: "Scheduled tasks").
// Each job is safe to run again: messages are sent once only (see notifications table).

/** Run everything that is due. Returns log lines. */
function run_scheduled_jobs(bool $forceDaily = false): array
{
    $log = [];
    $run = function (string $name, callable $fn) use (&$log) {
        try {
            $r = $fn();
            $log[] = $name . ': ' . ($r === null ? 'ok' : $r);
        } catch (Throwable $ex) {
            $log[] = $name . ': FAILED - ' . $ex->getMessage();
            error_log('Scheduled job ' . $name . ' failed: ' . $ex->getMessage());
        }
    };

    $run('customer reminders', 'job_customer_reminders');
    $run('staff alerts', 'job_staff_alerts');

    // Once a day, at or after the daily summary hour (or 8 AM when the summary is off).
    $hour = setting('daily_summary_hour') === '' ? 8 : max(0, min(23, setting_int('daily_summary_hour')));
    if ($forceDaily || (setting('last_daily_jobs') !== today() && (int) date('G') >= $hour)) {
        set_setting('last_daily_jobs', today());
        $run('daily summary', 'job_daily_summary');
        $run('backup', 'job_backup');
        $run('license reminders', 'job_license_reminders');
    }
    set_setting('cron_last_run', now());
    return $log;
}

/** Pickup and return reminders, overdue notices and receipts by email (customers who gave an email). */
function job_customer_reminders(): string
{
    if (!email_ready()) {
        return 'emails off';
    }
    $n = 0;
    $now = now();

    // Pickup reminder: confirmed, pickup within the next N hours (not for bookings made in the last 30 minutes).
    $until = date('Y-m-d H:i:s', strtotime('+' . max(1, setting_int('remind_pickup_hours')) . ' hours'));
    foreach (q("SELECT b.id FROM bookings b JOIN customers c ON c.id = b.customer_id
                 WHERE b.status = 'confirmed' AND b.pickup_at > ? AND b.pickup_at <= ? AND c.email IS NOT NULL AND c.email <> ''
                   AND b.created_at < ?", [$now, $until, date('Y-m-d H:i:s', strtotime('-30 minutes'))])->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $n += (int) email_booking('pickup_reminder', (int) $id);
    }

    // Return reminder: car out, due back within N minutes.
    $until = date('Y-m-d H:i:s', strtotime('+' . max(5, setting_int('remind_return_minutes')) . ' minutes'));
    foreach (q("SELECT b.id FROM bookings b JOIN customers c ON c.id = b.customer_id
                 WHERE b.status = 'ongoing' AND b.return_at > ? AND b.return_at <= ? AND c.email IS NOT NULL AND c.email <> ''",
        [$now, $until])->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $n += (int) email_booking('return_reminder', (int) $id);
    }

    // Overdue: car still out N minutes after the return time.
    $since = date('Y-m-d H:i:s', strtotime('-' . max(0, setting_int('overdue_after_minutes')) . ' minutes'));
    foreach (q("SELECT b.id FROM bookings b JOIN customers c ON c.id = b.customer_id
                 WHERE b.status = 'ongoing' AND b.return_at < ? AND c.email IS NOT NULL AND c.email <> ''", [$since])->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $n += (int) email_booking('overdue', (int) $id);
    }
    return $n . ' emails';
}

/** Telegram: cars overdue, pickups missed. */
function job_staff_alerts(): string
{
    if (!telegram_ready()) {
        return 'Telegram off';
    }
    $n = 0;
    $since = date('Y-m-d H:i:s', strtotime('-' . max(0, setting_int('overdue_after_minutes')) . ' minutes'));
    foreach (q("SELECT b.id, b.return_at, c.full_name, c.phone, car.nickname, car.plate_no FROM bookings b
                  JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id
                 WHERE b.status = 'ongoing' AND b.return_at < ?", [$since])->fetchAll() as $b) {
        $n += (int) telegram_alert('overdue', 'b' . $b['id'], '🔴 <b>Car overdue</b>: ' . tg($b['nickname'] . ' (' . $b['plate_no'] . ')')
            . "\nDue " . tg(format_dt_short($b['return_at'])) . ', ' . tg($b['full_name']) . ' ' . tg($b['phone'])
            . "\n" . '<a href="' . tg(app_link('bookings/view.php?id=' . $b['id'])) . '">Booking #' . $b['id'] . '</a>');
    }
    foreach (q("SELECT b.id, b.pickup_at, c.full_name, c.phone, car.nickname FROM bookings b
                  JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id
                 WHERE b.status = 'confirmed' AND b.pickup_at < ? AND b.return_at > ?", [date('Y-m-d H:i:s', strtotime('-60 minutes')), now()])->fetchAll() as $b) {
        $n += (int) telegram_alert('pickup_missed', 'b' . $b['id'], '🟠 <b>Pickup not done</b>: ' . tg($b['full_name']) . ' ' . tg($b['phone'])
            . "\nWas due " . tg(format_dt_short($b['pickup_at'])) . ', ' . tg($b['nickname'])
            . "\n" . '<a href="' . tg(app_link('bookings/view.php?id=' . $b['id'])) . '">Booking #' . $b['id'] . '</a> (hand over, or mark no-show)');
    }
    return $n . ' alerts';
}

/** The owner's morning summary on Telegram. */
function job_daily_summary(): string
{
    if (!telegram_ready() || setting('daily_summary_hour') === '') {
        return 'off';
    }
    $today = today();
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $lines = ['☀️ <b>' . tg(business_name()) . ' – ' . tg(date('l j M')) . '</b>'];

    $pickups = q("SELECT b.id, b.pickup_at, c.full_name, car.nickname FROM bookings b JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id
                   WHERE b.status = 'confirmed' AND b.pickup_at >= ? AND b.pickup_at < ? ORDER BY b.pickup_at", [$today . ' 00:00:00', $tomorrow . ' 00:00:00'])->fetchAll();
    $returns = q("SELECT b.id, b.return_at, c.full_name, car.nickname FROM bookings b JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id
                   WHERE b.status = 'ongoing' AND b.return_at >= ? AND b.return_at < ? ORDER BY b.return_at", [$today . ' 00:00:00', $tomorrow . ' 00:00:00'])->fetchAll();
    $lines[] = "\n<b>Pickups today: " . count($pickups) . '</b>';
    foreach ($pickups as $p) {
        $lines[] = '• ' . date('g:i A', strtotime($p['pickup_at'])) . ' ' . tg($p['nickname']) . ' – ' . tg($p['full_name']);
    }
    $lines[] = '<b>Returns today: ' . count($returns) . '</b>';
    foreach ($returns as $r) {
        $lines[] = '• ' . date('g:i A', strtotime($r['return_at'])) . ' ' . tg($r['nickname']) . ' – ' . tg($r['full_name']);
    }

    $overdue = (int) q("SELECT COUNT(*) FROM bookings WHERE status = 'ongoing' AND return_at < ?", [now()])->fetchColumn();
    if ($overdue) {
        $lines[] = "\n🔴 Overdue now: <b>$overdue</b>";
    }
    $owed = q("SELECT COUNT(*) AS n, COALESCE(SUM(final_price - paid_amount), 0) AS t FROM bookings WHERE payment_status = 'unpaid' AND status IN ('ongoing','completed')")->fetch();
    $charges = q("SELECT COUNT(*) AS n, COALESCE(SUM(amount), 0) AS t FROM booking_charges WHERE waived = 0 AND paid_at IS NULL")->fetch();
    if ((int) $owed['n'] || (int) $charges['n']) {
        $lines[] = '💰 Unpaid: ' . money((float) $owed['t'] + (float) $charges['t']) . ' (' . ((int) $owed['n']) . ' booking' . ((int) $owed['n'] === 1 ? '' : 's')
            . ((int) $charges['n'] ? ', ' . (int) $charges['n'] . ' extra charge' . ((int) $charges['n'] === 1 ? '' : 's') : '') . ')';
    }
    $requests = (int) q('SELECT COUNT(*) FROM booking_requests r WHERE ' . online_action_where())->fetchColumn();
    if ($requests) {
        $lines[] = '🌐 Online bookings waiting: <b>' . $requests . '</b>';
    }

    // Yesterday's money.
    $y = date('Y-m-d', strtotime('-1 day'));
    $collected = (float) q('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE kind IN ' . INCOME_KINDS_SQL . ' AND paid_at >= ? AND paid_at < ?', [$y . ' 00:00:00', $today . ' 00:00:00'])->fetchColumn()
               + (float) q('SELECT COALESCE(SUM(amount), 0) FROM booking_charges WHERE waived = 0 AND paid_at >= ? AND paid_at < ?', [$y . ' 00:00:00', $today . ' 00:00:00'])->fetchColumn();
    $lines[] = "\nCollected yesterday: " . money($collected);
    $close = q('SELECT expected, counted FROM cash_closes WHERE close_date = ? ORDER BY id DESC LIMIT 1', [$y])->fetch();
    $cashY = cash_expected($y);
    if ($close) {
        $diff = (float) $close['counted'] - (float) $close['expected'];
        $lines[] = 'Cash close: ' . (abs($diff) < 0.01 ? 'matched ✅' : 'difference ' . money_diff($diff) . ' ⚠️');
    } elseif ($cashY > 0) {
        $lines[] = '⚠️ No cash close yesterday (cash recorded: ' . money($cashY) . ')';
    }

    // Car maintenance and documents.
    $cars = q("SELECT * FROM cars WHERE status <> 'retired' ORDER BY nickname")->fetchAll();
    $status = maintenance_status($cars);
    $carLines = [];
    foreach ($cars as $c) {
        foreach (maintenance_alerts($status[(int) $c['id']] ?? []) as $a) {
            $carLines[] = '🔧 ' . tg($c['nickname']) . ': ' . tg($a['label']) . ' – ' . tg(lcfirst(maintenance_due_text($a)));
        }
        foreach (car_document_alerts($c) as $d) {
            $carLines[] = '📄 ' . tg($c['nickname']) . ': ' . tg($d);
        }
    }
    if ($carLines) {
        $lines[] = "\n<b>Cars</b>";
        array_push($lines, ...$carLines);
    }
    $lines[] = "\n" . '<a href="' . tg(app_link('index.php')) . '">Open Counter Booking</a>';
    telegram_alert('daily_summary', $today, implode("\n", $lines));
    set_setting('last_daily_summary', $today);
    return 'sent';
}

function job_backup(): string
{
    $file = backup_create();
    set_setting('last_backup', now());
    $pruned = backup_prune();
    $msg = basename($file) . ' (' . round(filesize($file) / 1024) . ' KB)' . ($pruned ? ', removed ' . $pruned . ' old' : '');
    if (setting_on('backup_files')) {
        try {
            $files = backup_files_create();
            $msg .= $files ? ', ' . basename($files) . ' (' . round(filesize($files) / 1048576, 1) . ' MB)' : ', files unchanged';
        } catch (Throwable $ex) { // the database backup is still good
            $msg .= ', FILES BACKUP FAILED: ' . $ex->getMessage();
            error_log('Files backup failed: ' . $ex->getMessage());
            telegram_alert('backup_failed', today(), '⚠️ <b>Backup of uploaded files failed</b>: ' . tg($ex->getMessage()));
        }
    }
    if (setting_on('telegram_backup')) {
        telegram_document($file, 'Database backup ' . date('j M Y'));
    }
    return $msg;
}

/** Remind customers (with an email) whose licence expires soon. Only customers active in the last year or with a booking ahead. */
function job_license_reminders(): string
{
    if (!email_ready()) {
        return 'emails off';
    }
    $days = max(1, setting_int('license_reminder_days'));
    $rows = q("SELECT c.id, c.full_name, c.email, c.license_expiry FROM customers c
                WHERE c.email IS NOT NULL AND c.email <> '' AND c.license_expiry >= ? AND c.license_expiry <= ?
                  AND EXISTS (SELECT 1 FROM bookings b WHERE b.customer_id = c.id AND b.status <> 'cancelled' AND b.pickup_at >= ?)",
        [today(), date('Y-m-d', strtotime('+' . $days . ' days')), date('Y-m-d', strtotime('-1 year'))])->fetchAll();
    $n = 0;
    foreach ($rows as $c) {
        $n += (int) email_customer($c['email'], 'license_expiry', 'c' . $c['id'] . '-' . $c['license_expiry'], 'Your driving licence expires soon',
            'Hi ' . first_name($c['full_name']) . ",\n\nOur records show your driving licence expires on " . format_date($c['license_expiry'])
            . ".\nPlease renew it and show us the new licence at your next rental.");
    }
    return $n . ' emails';
}
