<?php
// Counter Booking - configuration.
// Do not put passwords here. Settings come from the .env file in the app folder
// (copy .env.example to .env and fill it in). Values below are only fallbacks.

// (Setup loads this file twice.)
if (!function_exists('load_env_file')) {
/** Read KEY=VALUE lines from a .env file into an array. Lines starting with # are comments. */
function load_env_file(string $path): array
{
    $vars = [];
    if (!is_file($path)) {
        return $vars;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
            $value = substr($value, 1, -1);
        }
        $vars[$key] = $value;
    }
    return $vars;
}
}

// Tests point APP_ENV_FILE at their own settings, so they never touch the real database.
$env = load_env_file(getenv('APP_ENV_FILE') ?: dirname(__DIR__) . '/.env');
$get = fn(string $key, string $default = '') => $env[$key] ?? $default;
$bool = fn(string $key, bool $default) => isset($env[$key]) ? in_array(strtolower($env[$key]), ['1', 'true', 'yes', 'on'], true) : $default;

return [
    'app_name'    => $get('APP_NAME', 'Counter Booking'),

    // Business name shown to customers until one is set in Settings > Brand.
    'business_name' => $get('BUSINESS_NAME', 'Car Rental'),

    'db' => [
        'host'     => $get('DB_HOST', 'localhost'),
        'name'     => $get('DB_NAME', 'counter_booking'),
        'user'     => $get('DB_USER', 'root'),
        'password' => $get('DB_PASS', ''),
    ],

    // Full web address of the app, e.g. https://booking.example.com (used in links sent by email/Telegram).
    'app_url'     => rtrim($get('APP_URL', ''), '/'),

    // URL path where the app lives, without trailing slash: '' for the domain root, or e.g. '/booking'.
    'base_path'   => rtrim($get('APP_BASE_PATH', ''), '/'),

    // Folder for uploaded files and backups. Empty = storage/ in the app. A folder outside the website is even safer.
    'storage'     => rtrim($get('STORAGE_PATH', ''), '/\\') ?: dirname(__DIR__) . '/storage',

    'timezone'    => $get('APP_TIMEZONE', 'Asia/Kuala_Lumpur'),

    // true shows PHP errors on screen. Must be false on the live server.
    'debug'       => $bool('APP_DEBUG', false),

    // true only on test copies: replaces customer data with made-up data and adds test logins (app/TestCopy).
    'test_copy'   => $bool('TEST_COPY', false),

    // true redirects http:// to https://. Turn on once the site has an SSL certificate.
    'force_https' => $bool('FORCE_HTTPS', false),
];
