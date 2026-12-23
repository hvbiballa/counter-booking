<?php
// For the case where the only admin lost their phone. Run it on the server:  php tools/turn-off-2-step.php USERNAME
// (No command line? In phpMyAdmin: UPDATE users SET totp_secret = NULL, totp_enabled = 0 WHERE username = 'USERNAME';)
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
$id = q('SELECT id FROM users WHERE username = ?', [$argv[1] ?? ''])->fetchColumn();
if (!$id) {
    fwrite(STDERR, "Usage: php tools/turn-off-2-step.php USERNAME (no such user)\n");
    exit(1);
}
App\Repositories\UserRepository::disableTwoStep($id);
log_activity('auth.2fa_off', 'Turned off 2-step login on the server', 'user', (int) $id, (int) $id, $argv[1]);
echo "2-step login is off for {$argv[1]}. Log in with the password and set it up again.\n";
