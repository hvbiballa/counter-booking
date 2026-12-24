<?php
// Settings the admin changes on the Settings page, stored in the `settings` table.
// Every setting has a default here, so a missing row is never a problem.
// Everything new starts switched off, so nothing changes until the admin turns it on.

function settings_defaults(): array
{
    return [
        // Brand and home page (what customers see)
        'brand_name'            => '',   // empty = BUSINESS_NAME in .env
        'brand_color'           => '#0b6e4f',
        'brand_color2'          => '',   // optional second colour (contact section); empty = dark grey
        'brand_font'            => 'archivo',
        'brand_shape'           => 'soft',
        'brand_header'          => 'light',
        'brand_name_show'       => 'auto', // name next to the logo: auto | yes | no
        'brand_logo_file'       => '',
        'brand_logo_info'       => '',   // worked out by the system (see logo_info)
        'brand_icon_file'       => '',   // square app icon; empty = made from the logo or the brand colour
        'home_photo_file'       => '',   // big photo on the home page
        'home_title'            => '',   // empty = a standard headline
        'home_text'             => '',
        'home_about'            => '',   // optional "about us" text
        'home_show_cars'        => '1',  // home page sections that can be hidden
        'home_show_prices'      => '1',
        'home_show_how'         => '1',
        'home_show_faq'         => '1',
        'home_faq'              => '',   // extra questions: question on one line, answer below, blank line between
        'tiktok_url'            => '',
        'business_email'        => '',
        'opening_hours'         => '',
        'maps_url'              => '',
        'instagram_url'         => '',
        'facebook_url'          => '',
        'ask_faculty'           => '1',  // ask customers for their faculty (campus rentals)

        // Business details shown to customers
        'business_phone'        => '',
        'business_whatsapp'     => '',
        'business_address'      => '',
        'duitnow_qr_file'       => '',   // uploaded QR image (storage/uploads/settings/...)
        'payment_details'       => '',   // e.g. bank name + account, shown with the QR

        // Online booking
        'online_enabled'        => '0',
        'rental_gap_on'         => '1',  // keep time free between two rentals of the same car (staff and admins can change it)
        'rental_gap_minutes'    => '30',
        'online_mode'           => 'verified', // verified: verified customers are confirmed instantly | approval: staff approve all
        'online_min_notice_hours' => '2',
        'online_max_days'       => '60',
        'online_max_hours'      => '168',

        // Customer emails
        'email_enabled'         => '0',
        'email_from'            => '',
        'email_from_name'       => '',
        'remind_pickup_hours'   => '2',
        'remind_return_minutes' => '60',
        'overdue_after_minutes' => '15',
        'license_reminder_days' => '14',

        // Telegram alerts
        'telegram_token'        => '',
        'telegram_chats'        => '',   // chat ids, comma separated
        'daily_summary_hour'    => '8',  // '' = off
        'telegram_backup'       => '0',

        // Backups
        'backup_keep_days'      => '14',
        'backup_files'          => '1',  // also save uploaded files (IC copies, receipts, photos) when they changed
        'backup_files_print'    => '',   // worked out by the system: what the last files backup contained

        // Who must use 2-step login: optional | admins | everyone
        'two_step_policy'       => 'optional',

        // Pickup and drop-off locations (needs at least one in the list)
        'locations_on'          => '0',

        // Extra fees at return. The rates are part of the price groups (Pricing).
        'late_fee_auto'         => '0',  // add the late return fee automatically at return
        'late_grace_minutes'    => '30',

        // Condition photos (0 = optional)
        'photos_min_pickup'     => '0',
        'photos_min_return'     => '0',

        // Weekday surcharges in % (1 = Monday ... 7 = Sunday), by pickup day
        'surcharge_1' => '0', 'surcharge_2' => '0', 'surcharge_3' => '0', 'surcharge_4' => '0',
        'surcharge_5' => '0', 'surcharge_6' => '0', 'surcharge_7' => '0',

        // Scheduled tasks (managed by the system)
        'cron_key'              => '',
        'cron_last_run'         => '',
        'last_daily_summary'    => '',
        'last_backup'           => '',
        'last_daily_jobs'       => '',
    ];
}

/** All settings, defaults filled in. Cached for the request. */
function settings_all(bool $reload = false, array $try = []): array
{
    static $cache = null;
    if ($cache === null || $reload) {
        $cache = settings_defaults();
        try {
            $stored = [];
            foreach (q('SELECT name, value FROM settings')->fetchAll() as $r) {
                $cache[$r['name']] = (string) $r['value'];
                $stored[$r['name']] = true;
            }
            // Older installs had a late fee rate (0 = off): keep automatic late fees on if one was set.
            if (!isset($stored['late_fee_auto']) && (float) ($cache['late_fee_per_hour'] ?? 0) > 0) {
                $cache['late_fee_auto'] = '1';
            }
        } catch (Throwable $ex) {
            // Table missing (migration not run yet): run on defaults.
        }
    }
    if ($try) {
        $cache = $try + $cache; // values being tried out in the brand preview; never saved
    }
    return $cache;
}

function setting(string $name): string
{
    return settings_all()[$name] ?? '';
}

function setting_int(string $name): int
{
    return (int) setting($name);
}

function setting_on(string $name): bool
{
    return setting($name) === '1';
}

function set_setting(string $name, string $value): void
{
    q('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$name, $value]);
    settings_all(true);
}

/** Secret key for calling cron.php over the web; created on first use. */
function cron_key(): string
{
    $k = setting('cron_key');
    if ($k === '') {
        $k = bin2hex(random_bytes(16));
        set_setting('cron_key', $k);
    }
    return $k;
}

/** Surcharge % for a pickup time (by weekday), 0 when none. */
function weekday_surcharge_pct(string $pickupAt): float
{
    return max(0.0, min(500.0, (float) setting('surcharge_' . date('N', strtotime($pickupAt)))));
}

/** [1 => 'Monday', ...] */
function weekday_names(): array
{
    return [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
}

/** Business display name. */
function business_name(): string
{
    return setting('brand_name') ?: (string) (config('business_name') ?: config('app_name'));
}
