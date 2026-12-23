<?php

namespace App\Controllers;

/**
 * Scheduled tasks: reminders, alerts, daily summary and backup.
 * Set it up once in cPanel > Cron Jobs to run every 15 minutes:
 * * /15 * * * * php /home/YOURUSER/public_html/cron.php >/dev/null 2>&1
 * It can also be called over the web with the secret key shown on the Settings page:
 * https://your-site/cron.php?key=SECRET
 */
final class CronController
{
    public function __invoke(): void
    {
        $cli = PHP_SAPI === 'cli';
        if (!$cli) {
            if (!hash_equals(cron_key(), (string) ($_GET['key'] ?? ''))) {
                http_response_code(403);
                exit('Forbidden');
            }
            header('Content-Type: text/plain; charset=utf-8');
        }
        @set_time_limit(300);

        // Only one run at a time.
        $lock = fopen(STORAGE_ROOT . '/cron.lock', 'c');
        if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) {
            exit("Another run is still going.\n");
        }

        $forceDaily = $cli ? in_array('--daily', $_SERVER['argv'] ?? [], true) : (($_GET['daily'] ?? '') === '1');
        echo '[' . now() . "] Counter Booking scheduled tasks\n";
        foreach (run_scheduled_jobs($forceDaily) as $line) {
            echo ' - ' . $line . "\n";
        }
        if ($lock) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
