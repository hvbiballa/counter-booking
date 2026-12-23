<?php
// Customer online accounts: log in with phone number + password (email optional).
// Kept apart from staff logins: a customer session never gives access to staff pages.

const CUSTOMER_RESET_HOURS_EMAIL = 1;   // reset link the customer asks for by email
const CUSTOMER_RESET_HOURS_STAFF = 48;  // set-password link staff send on WhatsApp

/** The logged-in customer (fresh from the DB), or null. */
function current_customer(): ?array
{
    static $c = false;
    if ($c !== false) {
        return $c;
    }
    $c = null;
    if (PHP_SAPI === 'cli' || empty($_SESSION['customer_id'])) {
        return $c;
    }
    $row = q('SELECT * FROM customers WHERE id = ? AND password_hash IS NOT NULL', [$_SESSION['customer_id']])->fetch();
    // A password change (or reset) ends other sessions.
    if ($row && (!$row['password_changed_at'] || strtotime($row['password_changed_at']) <= (int) ($_SESSION['customer_login_at'] ?? 0))) {
        $c = $row;
    } else {
        unset($_SESSION['customer_id'], $_SESSION['customer_login_at']);
    }
    return $c;
}

function require_customer(): array
{
    $c = current_customer();
    if ($c === null) {
        $next = ltrim(substr($_SERVER['REQUEST_URI'] ?? '', strlen((string) config('base_path'))), '/');
        redirect('my/login.php' . ($next !== '' ? '?next=' . rawurlencode($next) : ''));
    }
    return $c;
}

/** Only allow redirects to pages of this app after login. */
function safe_next(string $next, string $default = 'my/index.php'): string
{
    // Clean addresses (my, my/bookings/REF, book?...) or old-style ones; never another site.
    return preg_match('#^(account(/[A-Za-z0-9-]+)*|book|my/[a-z]+\.php|book\.php)(\?[A-Za-z0-9=&%._:-]*)?$#', $next) ? $next : $default;
}

/** Too many failed logins from this IP (or for this phone) in the last 15 minutes? */
function customer_login_blocked(string $phoneKey): bool
{
    $since = date('Y-m-d H:i:s', strtotime('-15 minutes'));
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $byIp = (int) q("SELECT COUNT(*) FROM activity_log WHERE action = 'customer.login_failed' AND ip = ? AND created_at > ?", [$ip, $since])->fetchColumn();
    $byPhone = (int) q("SELECT COUNT(*) FROM activity_log WHERE action = 'customer.login_failed' AND username = ? AND created_at > ?", [$phoneKey, $since])->fetchColumn();
    return $byIp >= 10 || $byPhone >= 5;
}

/** Returns null on success, or an error message. */
function customer_login(string $phone, string $password): ?string
{
    $key = phone_key($phone);
    if ($key === '' || $password === '') {
        return 'Enter your phone number and password.';
    }
    if (customer_login_blocked($key)) {
        return 'Too many attempts. Please wait 15 minutes, or use "Forgot password".';
    }
    $row = q('SELECT id, full_name, password_hash FROM customers WHERE account_phone = ?', [$key])->fetch();
    if (!$row || !$row['password_hash'] || !password_verify($password, $row['password_hash'])) {
        log_activity('customer.login_failed', 'Failed customer login for ' . $key, $row ? 'customer' : null, $row ? (int) $row['id'] : null, null, $key);
        sleep(1);
        return 'Wrong phone number or password.';
    }
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE customers SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    customer_start_session((int) $row['id']);
    return null;
}

function customer_start_session(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['customer_id'] = $id;
    $_SESSION['customer_login_at'] = time();
    q('UPDATE customers SET last_login_at = ? WHERE id = ?', [now(), $id]);
}

function customer_logout(): void
{
    unset($_SESSION['customer_id'], $_SESSION['customer_login_at']);
    session_regenerate_id(true);
}

/** Another customer's account already uses this phone number? */
function account_phone_taken(string $phone, int $exceptCustomerId = 0): bool
{
    return (bool) q('SELECT 1 FROM customers WHERE account_phone = ? AND id <> ?', [phone_key($phone), $exceptCustomerId])->fetchColumn();
}

/** Sets the password (creating the account if needed). Ends other sessions. */
function customer_set_password(int $id, string $password): void
{
    $c = q('SELECT phone, account_created_at FROM customers WHERE id = ?', [$id])->fetch();
    q('UPDATE customers SET password_hash = ?, account_phone = ?, account_created_at = COALESCE(account_created_at, ?),
                            password_changed_at = ?, reset_token_hash = NULL, reset_expires_at = NULL WHERE id = ?',
        [password_hash($password, PASSWORD_DEFAULT), phone_key($c['phone']), now(), date('Y-m-d H:i:s', time() - 1), $id]);
}

/** New one-time link to set a password. Returns the full link. */
function customer_reset_link(int $id, int $hours): string
{
    $token = bin2hex(random_bytes(24));
    q('UPDATE customers SET reset_token_hash = ?, reset_expires_at = ? WHERE id = ?',
        [hash('sha256', $token), date('Y-m-d H:i:s', strtotime('+' . $hours . ' hours')), $id]);
    return app_link('my/reset.php?token=' . $token);
}

/** Customer for a valid (unexpired) reset token, or null. */
function customer_by_reset_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
        return null;
    }
    $c = q('SELECT * FROM customers WHERE reset_token_hash = ? AND reset_expires_at > ?', [hash('sha256', $token), now()])->fetch();
    return $c ?: null;
}

/** Strong-enough password for a customer account. */
function customer_password_error(string $password, string $confirm, array $personal = []): ?string
{
    if ($err = password_error($password, $confirm)) {
        return $err;
    }
    $plain = strtolower($password);
    $common = ['12345678', '123456789', '1234567890', 'password', 'password1', 'qwerty123', '11111111', '00000000', 'abcd1234', 'iloveyou', 'abc12345'];
    if (in_array($plain, $common, true) || preg_match('/^(.)\1+$/', $password)) {
        return 'That password is too easy to guess. Use a longer mix of words, numbers or symbols.';
    }
    foreach ($personal as $p) {
        $p = strtolower(preg_replace('/[\s-]+/', '', (string) $p));
        if (strlen($p) >= 4 && str_contains(preg_replace('/[\s-]+/', '', $plain), $p)) {
            return 'Don\'t use your phone number or IC number in your password.';
        }
    }
    return null;
}

/** Links at the top of public pages: account menu or log in / sign up. */
function customer_bar(): string
{
    $c = current_customer();
    if (!$c) {
        return '';
    }
    $here = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $dir  = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $tab = function (string $path, string $icon, string $label, bool $active): string {
        return '<a class="pub-tab' . ($active ? ' active' : '') . '" href="' . e(url($path)) . '"' . ($active ? ' aria-current="page"' : '') . '>'
            . '<i class="bi ' . $icon . '" aria-hidden="true"></i><span>' . e($label) . '</span></a>';
    };
    return '<nav class="pub-tabs" aria-label="My account">'
        . $tab('my/index.php', 'bi-journal-text', 'My bookings', $dir === 'my' && in_array($here, ['index.php', 'booking.php'], true))
        . $tab('book.php', 'bi-plus-circle', 'Book a car', $here === 'book.php' && $dir !== 'my')
        . $tab('my/profile.php', 'bi-person', 'Profile', $here === 'profile.php')
        . '<form method="post" action="' . e(url('my/logout.php')) . '" class="pub-tab-form">' . csrf_field()
        . '<button class="pub-tab"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Log out</span></button></form>'
        . '</nav>';
}
