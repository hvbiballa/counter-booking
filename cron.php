<?php
// Scheduled tasks from the command line (cPanel > Cron Jobs, every 15 minutes):
//   */15 * * * * php /home/YOURUSER/public_html/cron.php >/dev/null 2>&1
// Over the web, /cron?key=... goes through router.php like any other page.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/app/bootstrap.php';
(new App\Controllers\CronController())();
