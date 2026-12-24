<?php

namespace App\Controllers\Settings;

use App\Repositories\CarRepository;
use App\Repositories\LocationRepository;
use App\Repositories\NotificationRepository;
use Throwable;
use UploadError;

/**
 * Admin settings: an overview (/admin/settings) and one short page per topic (/admin/settings/brand ...).
 */
final class IndexController
{
    public function __invoke(): void
    {
        $user = require_admin();

        $errors = [];
        $info   = [];

        /** The pages: key => [group, title, icon, what it is for]. Each one has its own short form (views/settings/pages/). */
        $pages = [
            'brand'    => ['Your site', 'Brand', 'bi-palette', 'Name, logo, colours, style'],
            'home'     => ['Your site', 'Home page', 'bi-house', 'Headline, photo, sections, questions'],
            'contact'  => ['Your site', 'Contact details', 'bi-telephone', 'Phone, location, opening hours, social media'],
            'online'   => ['Bookings', 'Online booking', 'bi-globe2', 'On or off, who confirms, limits'],
            'places'   => ['Bookings', 'Locations', 'bi-geo-alt', 'Where cars are picked up and returned'],
            'rules'    => ['Bookings', 'Rental rules', 'bi-sliders', 'Gap between rentals, car photos'],
            'fees'     => ['Bookings', 'Extra fees', 'bi-percent', 'Late return, busy days'],
            'payment'  => ['Bookings', 'Online payment', 'bi-qr-code', 'DuitNow QR, bank details'],
            'emails'   => ['Messages', 'Customer emails', 'bi-envelope', 'Confirmations and reminders'],
            'telegram' => ['Messages', 'Telegram alerts', 'bi-telegram', 'Alerts for you and staff'],
            'security' => ['System', 'Login security', 'bi-shield-lock', '2-step login for admins and staff'],
            'system'   => ['System', 'Backups and tasks', 'bi-shield-check', 'Backups, automatic tasks'],
        ];
        $tab = get('tab');
        if ($tab !== '' && !isset($pages[$tab])) {
            abort(404, 'Page not found.');
        }
        $here = 'settings/index.php' . ($tab !== '' ? '?tab=' . $tab : '');

        /** Fields saved by the page that is open (only these; the other pages stay as they are): name => [type, label, min, max]. */
        $fields = [
            'brand' => [
                'brand_name' => ['text'],
                'brand_color' => ['color', 'Brand colour'],
                'brand_color2' => ['color', 'Second colour', true],
                'brand_font' => ['choice', array_keys(brand_fonts())],
                'brand_shape' => ['choice', array_keys(brand_shapes())],
                'brand_header' => ['choice', array_keys(brand_headers())],
                'brand_name_show' => ['choice', ['auto', 'yes', 'no']],
            ],
            'home' => [
                'home_title' => ['text'],
                'home_text' => ['text'],
                'home_show_cars' => ['check'],
                'home_show_prices' => ['check'],
                'home_show_how' => ['check'],
                'home_show_faq' => ['check'],
                'home_faq' => ['textarea', null, 4000],
                'home_about' => ['textarea'],
            ],
            'contact' => [
                'business_phone' => ['text'],
                'business_whatsapp' => ['text'],
                'business_email' => ['email', 'Enter a valid contact email address, or leave it empty.'],
                'business_address' => ['text'],
                'opening_hours' => ['textarea'],
                'maps_url' => ['url', 'Google Maps link'],
                'instagram_url' => ['url', 'Instagram link'],
                'facebook_url' => ['url', 'Facebook link'],
                'tiktok_url' => ['url', 'TikTok link'],
            ],
            'payment' => [
                'payment_details' => ['textarea'],
            ],
            'online' => [
                'online_enabled' => ['check'],
                'online_mode' => ['choice', ['verified', 'approval']],
                'online_min_notice_hours' => ['int', 'Minimum notice', 0, 72],
                'online_max_days' => ['int', 'How far ahead', 1, 365],
                'online_max_hours' => ['int', 'Longest online booking', 1, 720],
                'ask_faculty' => ['check'],
            ],
            'places' => [
                'locations_on' => ['check'],
            ],
            'rules' => [
                'rental_gap_on' => ['check'],
                'rental_gap_minutes' => ['int', 'Gap between rentals', 5, 720],
                'photos_min_pickup' => ['int', 'Photos at handover', 0, 12],
                'photos_min_return' => ['int', 'Photos at return', 0, 12],
            ],
            'fees' => [
                'late_fee_auto' => ['check'],
                'late_grace_minutes' => ['int', 'Grace time', 0, 240],
            ],
            'emails' => [
                'email_enabled' => ['check'],
                'email_from' => ['email'],
                'email_from_name' => ['text'],
                'remind_pickup_hours' => ['int', 'Pickup reminder', 1, 48],
                'remind_return_minutes' => ['int', 'Return reminder', 5, 600],
                'overdue_after_minutes' => ['int', 'Overdue after', 0, 600],
                'license_reminder_days' => ['int', 'Licence reminder', 1, 90],
            ],
            'telegram' => [
                'telegram_token' => ['text'],
                'telegram_chats' => ['text'],
                'daily_summary_hour' => ['hour'],
                'telegram_backup' => ['check'],
            ],
            'security' => [
                'two_step_policy' => ['choice', ['optional', 'admins', 'everyone']],
            ],
            'system' => [
                'backup_files' => ['check'],
                'backup_keep_days' => ['int', 'Keep backups', 1, 365],
            ],
        ][$tab] ?? [];

        if (is_post()) {
            $action = post('action');

            if ($action === 'save' && $tab !== '') {
                $values = [];
                foreach ($fields as $name => $def) {
                    $raw = trim(post($name));
                    switch ($def[0]) {
                        case 'check':
                            $values[$name] = isset($_POST[$name]) ? '1' : '0';
                            break;
                        case 'choice':
                            $values[$name] = in_array($raw, $def[1], true) ? $raw : $def[1][0];
                            break;
                        case 'int':
                            $v = to_uint($raw);
                            if ($v === null || $v < $def[2] || $v > $def[3]) {
                                $errors[] = $def[1] . ' must be a whole number from ' . $def[2] . ' to ' . $def[3] . '.';
                            } else {
                                $values[$name] = (string) $v;
                            }
                            break;
                        case 'money':
                            $v = to_money($raw === '' ? '0' : $raw);
                            if ($v === null) {
                                $errors[] = $def[1] . ' must be an amount, e.g. 8 or 0.50 (0 = off).';
                            } else {
                                $values[$name] = $v;
                            }
                            break;
                        case 'hour':
                            $values[$name] = $raw === '' ? '' : (string) max(0, min(23, (int) $raw));
                            break;
                        case 'email':
                            if ($raw !== '' && !valid_email($raw)) {
                                $errors[] = $def[1] ?? 'Enter a valid sender email address, e.g. booking@yourdomain.com.';
                            }
                            $values[$name] = $raw;
                            break;
                        case 'color':
                            $raw = $raw !== '' && $raw[0] !== '#' ? '#' . $raw : $raw;
                            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $raw) && !($raw === '' && !empty($def[2]))) {
                                $errors[] = $def[1] . ' must be a colour code like #0b6e4f.';
                            }
                            $values[$name] = strtolower($raw);
                            break;
                        case 'url':
                            if ($raw !== '' && safe_link($raw) === '') {
                                $errors[] = $def[1] . ' must start with https://';
                            }
                            $values[$name] = mb_substr($raw, 0, 500);
                            break;
                        default:
                            $values[$name] = str_replace("\r", '', mb_substr($raw, 0, $def[0] === 'textarea' ? ($def[2] ?? 1000) : 255));
                    }
                }
                if (($values['email_enabled'] ?? '0') === '1' && ($values['email_from'] ?? '') === '') {
                    $errors[] = 'To send customer emails, enter the sender email address.';
                }
                $tgChats = array_filter(array_map('trim', explode(',', $values['telegram_chats'] ?? '')));
                foreach ($tgChats as $c) {
                    if (!preg_match('/^-?\d{3,20}$/', $c)) {
                        $errors[] = 'Telegram chat IDs are numbers, separated by commas (e.g. 123456789, -1001234567890).';
                        break;
                    }
                }
                foreach ($tab === 'fees' ? weekday_names() : [] as $n => $day) {
                    $v = trim(post('surcharge_' . $n));
                    if ($v !== '' && (!is_numeric($v) || (float) $v < 0 || (float) $v > 200)) {
                        $errors[] = $day . ' surcharge must be a percentage from 0 to 200.';
                    }
                    $values['surcharge_' . $n] = $v === '' ? '0' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
                }
                // DuitNow QR, logo and home page photo
                $newQr = null;
                $brandFiles = match ($tab) { // setting => form field
                    'brand' => ['brand_logo_file' => 'brand_logo', 'brand_icon_file' => 'brand_icon'],
                    'home'  => ['home_photo_file' => 'home_photo'],
                    default => [],
                };
                $newBrand = [];
                if (!$errors) {
                    try {
                        foreach ($brandFiles as $k => $field) {
                            if ($f = save_upload($field, 'brand', UPLOAD_TYPES_IMAGE)) {
                                $newBrand[$k] = $f;
                            }
                        }
                    } catch (UploadError $ex) {
                        $errors[] = ($tab === 'home' ? 'Photo: ' : 'Logo or app icon: ') . $ex->getMessage();
                    }
                    try {
                        $newQr = $tab === 'payment' ? save_upload('duitnow_qr', 'settings', UPLOAD_TYPES_IMAGE) : null;
                    } catch (UploadError $ex) {
                        $errors[] = 'DuitNow QR: ' . $ex->getMessage();
                    }
                }
                if (!$errors) {
                    $before = settings_all();
                    foreach ($values as $k => $v) {
                        set_setting($k, $v);
                    }
                    if ($newQr) {
                        delete_upload($before['duitnow_qr_file'] ?: null);
                        set_setting('duitnow_qr_file', $newQr);
                    } elseif ($tab === 'payment' && isset($_POST['remove_qr'])) {
                        delete_upload($before['duitnow_qr_file'] ?: null);
                        set_setting('duitnow_qr_file', '');
                    }
                    $changed = [];
                    foreach ($brandFiles as $k => $field) {
                        if (isset($newBrand[$k]) || isset($_POST['remove_' . $field])) {
                            delete_upload($before[$k] ?: null);
                            set_setting($k, $newBrand[$k] ?? '');
                            $changed[] = ['brand_logo' => 'logo', 'brand_icon' => 'app icon', 'home_photo' => 'home page photo'][$field];
                        }
                    }
                    foreach ($values as $k => $v) {
                        if (($before[$k] ?? '') !== $v) {
                            $changed[] = $k === 'telegram_token' ? 'telegram_token (hidden)' : $k;
                        }
                    }
                    logo_info(); // look at the new logo now, not on a customer's first visit
                    if ($newQr || ($tab === 'payment' && isset($_POST['remove_qr']))) {
                        $changed[] = 'DuitNow QR';
                    }
                    if ($changed) {
                        log_activity('settings.save', 'Changed settings: ' . implode(', ', $changed));
                    }
                    flash('success', $changed ? 'Saved.' : 'Nothing changed.');
                    redirect($here);
                }
            } elseif ($action === 'place_save' && $tab === 'places') {
                $id   = (int) post('id');
                $was  = $id ? LocationRepository::find($id) : null;
                $name = mb_substr(trim(preg_replace('/\s+/u', ' ', post('name'))), 0, 100);
                $addr = mb_substr(trim(post('address')), 0, 255);
                $map  = mb_substr(trim(post('maps_url')), 0, 500);
                if ($id && !$was) {
                    $errors[] = 'That location no longer exists.';
                } elseif ($name === '' || $name === '__other') {
                    $errors[] = 'Give the location a name.';
                } elseif (LocationRepository::nameTaken($name, $id)) {
                    $errors[] = 'There is already a location with this name.';
                }
                if ($map !== '' && safe_link($map) === '') {
                    $errors[] = 'The map link must start with https://';
                }
                if (!$errors) {
                    if ($was) {
                        db()->beginTransaction();
                        LocationRepository::update($name, $addr, $map, $id);
                        if ($was['name'] !== $name) {
                            LocationRepository::renameEverywhere($was['name'], $name);
                        }
                        db()->commit();
                    } else {
                        LocationRepository::insert($name, $addr, $map);
                    }
                    log_activity('settings.save', ($was ? 'Changed the location ' . $was['name'] . ($was['name'] !== $name ? ' to ' . $name : '') : 'Added the location ' . $name));
                    flash('success', $was ? 'Location saved.' : 'Location added.');
                    redirect($here);
                }
            } elseif ($action === 'place_delete' && $tab === 'places') {
                $was = LocationRepository::find((int) post('id'));
                if (!$was) {
                    $errors[] = 'That location no longer exists.';
                } elseif (LocationRepository::inUse($was['name'], place_same($was['name'], place_default()))) {
                    $errors[] = 'A car is at ' . $was['name'] . ', or an open booking uses it. Move the car or change the booking first.';
                } else {
                    LocationRepository::delete($was['id']);
                    log_activity('settings.save', 'Deleted the location ' . $was['name']);
                    flash('success', 'Location deleted.');
                    redirect($here);
                }
            } elseif ($action === 'telegram_test') {
                if (!telegram_ready()) {
                    $errors[] = 'Save the bot token and at least one chat ID first.';
                } else {
                    $ok = telegram_alert('test', null, '✅ Test message from <b>' . tg(business_name()) . '</b> Counter Booking. Alerts will arrive here.');
                    $ok ? flash('success', 'Test message sent. Check Telegram.') : flash('danger', 'Sending failed. Check the token and chat IDs (the error is under "Recent alerts").');
                    redirect($here);
                }
            } elseif ($action === 'telegram_find') {
                [$ok, $res] = telegram_api('getUpdates', ['limit' => 50]);
                if (!$ok) {
                    $errors[] = 'Telegram: ' . $res . '. Check the bot token and save it first.';
                } else {
                    $found = [];
                    foreach ($res['result'] ?? [] as $u) {
                        $chat = $u['message']['chat'] ?? $u['my_chat_member']['chat'] ?? $u['channel_post']['chat'] ?? null;
                        if ($chat) {
                            $found[$chat['id']] = trim(($chat['title'] ?? '') . ' ' . ($chat['first_name'] ?? '') . ' ' . ($chat['last_name'] ?? '') . ' ' . (isset($chat['username']) ? '@' . $chat['username'] : ''));
                        }
                    }
                    $info[] = $found
                        ? 'Chats that messaged the bot: ' . implode('; ', array_map(fn($id, $n) => $id . ' (' . $n . ')', array_keys($found), $found)) . '. Copy the IDs into "Chat IDs" and save.'
                        : 'No chats found. Open your bot in Telegram, press Start (or send any message), then try again.';
                }
            } elseif ($action === 'email_test') {
                $to = trim(post('test_email'));
                if (!email_ready()) {
                    $errors[] = 'Turn on customer emails and save the sender address first.';
                } elseif (!valid_email($to)) {
                    $errors[] = 'Enter an email address to send the test to.';
                } else {
                    $ok = email_customer($to, 'test', null, 'Test email from ' . business_name(), "This is a test email from Counter Booking.\nIf you can read this, customer emails work.");
                    $ok ? flash('success', 'Test email sent to ' . $to . '. Check the inbox and the spam folder.') : flash('danger', 'The server could not send the email. Check the sender address belongs to your hosting domain.');
                    redirect($here);
                }
            } elseif ($action === 'backup_now') {
                try {
                    $file = backup_create();
                    set_setting('last_backup', now());
                    $files = setting_on('backup_files') ? backup_files_create(true) : null;
                    log_activity('backup.create', 'Made a backup: ' . basename($file) . ($files ? ' and ' . basename($files) : ''));
                    flash('success', 'Backup made: ' . basename($file) . ($files ? ' and ' . basename($files) : ''));
                } catch (Throwable $ex) {
                    flash('danger', 'Backup failed: ' . $ex->getMessage());
                }
                redirect($here);
            } elseif ($action === 'run_jobs') {
                $lines = run_scheduled_jobs(post('daily') === '1');
                flash('info', 'Scheduled tasks ran: ' . implode('; ', $lines));
                redirect($here);
            }
        }

        // Download a backup.
        if (get('download') !== '') {
            $path = backup_path(get('download'));
            if (!$path) {
                abort(404, 'Backup not found.');
            }
            log_activity('backup.download', 'Downloaded backup ' . basename($path));
            header('Content-Type: ' . (str_ends_with($path, '.tar') ? 'application/x-tar' : 'application/gzip'));
            header('Content-Disposition: attachment; filename="' . basename($path) . '"');
            header('Content-Length: ' . filesize($path));
            readfile($path);
            exit;
        }

        $s = settings_all();
        $twoStepCounts = \App\Repositories\UserRepository::twoStepCounts();
        if (is_post() && $errors && post('action') === 'save') {
            foreach ($fields as $k => $_) { // keep what was typed
                $s[$k] = $fields[$k][0] === 'check' ? (isset($_POST[$k]) ? '1' : '0') : post($k);
            }
            foreach ($tab === 'fees' ? weekday_names() : [] as $n => $_) {
                $s['surcharge_' . $n] = post('surcharge_' . $n);
            }
        }
        $cronOk = $s['cron_last_run'] !== '' && strtotime($s['cron_last_run']) > time() - 3600;

        $chk = fn(string $k) => ($s[$k] ?? '') === '1' ? 'checked' : '';
        $val = fn(string $k) => e($s[$k] ?? '');
        /** Number field with its unit, e.g. [ 30 | minutes ]. */
        $num = fn(string $k, string $label, string $unit) => '<div class="col-sm-6">'
            . ($label !== '' ? '<label class="form-label" for="' . $k . '">' . e($label) . '</label>' : '')
            . '<div class="input-group"><input class="form-control" id="' . $k . '" name="' . $k . '" value="' . $val($k) . '" inputmode="numeric" maxlength="4"'
            . ($label === '' ? ' aria-label="' . e($unit) . '"' : ' aria-describedby="u_' . $k . '"') . '><span class="input-group-text" id="u_' . $k . '">' . e($unit) . '</span></div></div>';
        /** Recent emails or Telegram alerts, folded. */
        $log = function (string $channel): string {
            $rows = NotificationRepository::recent($channel);
            $failed = count(array_filter($rows, fn($r) => $r['status'] !== 'sent'));
            $html = '<details class="card mb-3 fold"><summary>Recent ' . ($channel === 'email' ? 'emails' : 'alerts') . ($failed ? ' <span class="text-danger small">' . $failed . ' failed</span>' : '') . '</summary><div class="fold-body">';
            if (!$rows) {
                return $html . '<p class="small text-body-secondary mb-0">Nothing sent yet.</p></div></details>';
            }
            foreach ($rows as $r) {
                $html .= '<div class="log-row"><div><strong>' . e($r['subject'] ?: ucfirst(str_replace('_', ' ', $r['type']))) . '</strong><small class="text-break">' . e(format_dt_short($r['created_at'])) . ', to ' . e($r['recipient']) . '</small>'
                    . ($r['status'] !== 'sent' ? '<small class="text-danger">' . e(mb_strimwidth((string) $r['error'], 0, 160, '…')) . '</small>' : '') . '</div>'
                    . ($r['status'] === 'sent' ? '<span class="text-success small">Sent</span>' : '<span class="text-danger small">Failed</span>') . '</div>';
            }
            return $html . '</div></details>';
        };

        $menu = [];
        foreach ($pages as $k => [$group]) {
            $menu[$group][] = $k;
        }

        $title = $tab === '' ? 'Settings' : $pages[$tab][1];
        $wide = true;
        if ($tab === '') {
            // What a new owner still has to fill in: [done, text, page].
            $todo = [
                [$s['brand_name'] !== '', 'Business name', 'brand'],
                [$s['brand_logo_file'] !== '', 'Logo', 'brand'],
                [$s['home_photo_file'] !== '', 'Home page photo', 'home'],
                [$s['business_whatsapp'] !== '' || $s['business_phone'] !== '', 'Phone or WhatsApp number', 'contact'],
                [$s['business_address'] !== '', 'Pickup location', 'contact'],
                [$s['opening_hours'] !== '', 'Opening hours', 'contact'],
                [(bool) CarRepository::anyWithPhoto(), 'Photos of your cars', ''],
                [$s['online_enabled'] === '1', 'Turn on online booking', 'online'],
            ];
            $left = array_values(array_filter($todo, fn($t) => !$t[0]));
            // Where each page stands: [text, tone].
            $busyDays = count(array_filter(array_keys(weekday_names()), fn($n) => (float) $s['surcharge_' . $n] > 0));
            $state = [
                'online'   => $s['online_enabled'] === '1' ? ['On', 'ok'] : ['Off', ''],
                'places'   => locations_on() ? ['On', 'ok'] : ['Off', ''],
                'rules'    => rental_gap_minutes() ? ['Gap: ' . gap_label(rental_gap_minutes()), 'ok'] : ['No gap', ''],
                'fees'     => $busyDays ? [$busyDays . ' busy day' . ($busyDays === 1 ? '' : 's'), 'ok'] : ['', ''],
                'payment'  => $s['duitnow_qr_file'] !== '' ? ['QR added', 'ok'] : ['No QR', ''],
                'emails'   => email_ready() ? ['On', 'ok'] : ['Off', ''],
                'telegram' => telegram_ready() ? ['On', 'ok'] : ['Off', ''],
                'security' => $s['two_step_policy'] === 'optional' ? ['2-step optional', ''] : ['2-step required', 'ok'],
                'system'   => $cronOk ? ['Running', 'ok'] : ['Tasks not running', 'warn'],
            ];
        }
        view('settings/index', get_defined_vars());
    }
}
