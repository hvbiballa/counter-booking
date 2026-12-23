<?php
// Starts the app: settings, session, security headers, and the code every request needs.

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '2.0.0');

$GLOBALS['config'] = $config = require APP_ROOT . '/config/config.php';
define('STORAGE_ROOT', $config['storage']); // uploads and backups

error_reporting(E_ALL);
ini_set('display_errors', $config['debug'] ? '1' : '0');
ini_set('log_errors', '1');

date_default_timezone_set($config['timezone']);

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

// Send plain-http visitors to https when enabled in .env.
if ($config['force_https'] && !$https && PHP_SAPI !== 'cli') {
    header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}
if ($https) {
    header('Strict-Transport-Security: max-age=15552000');
}

// Session (secure cookie settings)

// (Not for scheduled tasks run from the command line.)
if (PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');   // never accept a session id the server didn't create
    ini_set('session.use_only_cookies', '1');  // never take a session id from the address
    ini_set('session.use_trans_sid', '0');
    session_name('cbsess');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => ($config['base_path'] === '' ? '/' : $config['base_path'] . '/'),
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Basic security headers (customer pages send a stricter Content-Security-Policy, see header.php).
header_remove('X-Powered-By');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cross-Origin-Opener-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; "
    . "font-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");

// Controllers and repositories load on demand: App\Controllers\Bookings\ViewController -> app/Controllers/Bookings/ViewController.php
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require_once APP_ROOT . '/app/routes.php';
foreach (['Support', 'Services', 'View'] as $layer) {
    foreach (glob(APP_ROOT . '/app/' . $layer . '/*.php') as $file) {
        require_once $file;
    }
}

// Test copies only (TEST_COPY=true in .env): made-up customer data and test logins. Never set this on the live site.
if ($config['test_copy']) {
    foreach (glob(APP_ROOT . '/app/TestCopy/*.php') as $file) {
        require $file;
    }
}

// Every POST request must carry a valid CSRF token.
if (is_post()) {
    csrf_verify();
}

brand_preview(); // Settings > Brand shows customer pages with a look that isn't saved yet (admin only)
