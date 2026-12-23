<?php
// Login, logout and access control.

/** The logged-in user (re-checked against the DB on every request), or null. */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    // Staff are logged out after 12 hours without activity (a forgotten shared phone or PC).
    if (!empty($_SESSION['user_id']) && ($_SESSION['user_seen'] ?? time()) < time() - 12 * 3600) {
        unset($_SESSION['user_id'], $_SESSION['user_seen']);
    }
    if (!empty($_SESSION['user_id'])) {
        $_SESSION['user_seen'] = time();
        $row = q('SELECT id, name, username, role, is_active, totp_enabled, session_version FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch();
        // A password change raises session_version, which ends the logins made before it (on other phones and PCs).
        if ($row && (int) $row['is_active'] === 1 && (int) $row['session_version'] === (int) ($_SESSION['user_ver'] ?? 1)) {
            $user = $row;
        } else {
            // Account removed or deactivated, or logged out from another device: end the session.
            unset($_SESSION['user_id'], $_SESSION['user_ver']);
        }
    }
    return $user;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

/** Must this person use 2-step login? The admin decides in Settings > Login security. */
function two_step_required(array $user): bool
{
    return match (setting('two_step_policy')) {
        'everyone' => true,
        'admins'   => $user['role'] === 'admin',
        default    => false,
    };
}

/** Password was right (and the code, if used): this browser is now logged in. */
function staff_start_session(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']   = $id;
    $_SESSION['user_seen'] = time();
    $_SESSION['user_ver']  = (int) q('SELECT session_version FROM users WHERE id = ?', [$id])->fetchColumn();
}

/** End this person's logins on every device. The browser making the change stays logged in if it is their own. */
function staff_end_sessions(int $id): void
{
    q('UPDATE users SET session_version = session_version + 1 WHERE id = ?', [$id]);
    if ((int) ($_SESSION['user_id'] ?? 0) === $id) {
        staff_start_session($id);
    }
}

/** New staff password. Logs the person out everywhere else. */
function staff_set_password(int $id, string $password): void
{
    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    staff_end_sessions($id);
}

function require_login(): array
{
    $u = current_user();
    if ($u === null) {
        // Come back to this page after logging in (staff and admin pages only).
        $here = ltrim(substr($_SERVER['REQUEST_URI'] ?? '', strlen((string) config('base_path'))), '/');
        if (!is_post() && preg_match('#^(staff|admin)/(?!api/|log)[a-z0-9/-]+(\?[A-Za-z0-9=&%._:+-]*)?$#', $here)) {
            $_SESSION['staff_next'] = $here;
        }
        redirect('login.php');
    }
    // 2-step login is required but not set up yet: only My account (where it is set up) opens until it is.
    if (!(int) $u['totp_enabled'] && two_step_required($u) && !str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', '/account.php')) {
        redirect('account.php#twostep');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        abort(404, 'This page doesn\'t exist.'); // staff aren't told which admin pages exist
    }
    return $u;
}

/** Page to open after a staff login: the one asked for before, or the dashboard. */
function staff_next(): string
{
    $next = (string) ($_SESSION['staff_next'] ?? '');
    unset($_SESSION['staff_next']);
    $role = !empty($_SESSION['user_id']) ? q('SELECT role FROM users WHERE id = ?', [$_SESSION['user_id']])->fetchColumn() : '';
    return $next === '' || (str_starts_with($next, 'admin/') && $role !== 'admin') ? 'index.php' : $next;
}

/** Too many failed staff logins from this IP (10) or for this username (5) in the last 15 minutes? */
function staff_login_blocked(string $username): bool
{
    $since = date('Y-m-d H:i:s', strtotime('-15 minutes'));
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $byIp = (int) q("SELECT COUNT(*) FROM activity_log WHERE action = 'auth.login_failed' AND ip = ? AND created_at > ?", [$ip, $since])->fetchColumn();
    $byUser = (int) q("SELECT COUNT(*) FROM activity_log WHERE action = 'auth.login_failed' AND username = ? AND created_at > ?", [mb_substr($username, 0, 50), $since])->fetchColumn();
    return $byIp >= 10 || $byUser >= 5;
}

/** Returns true on success. */
function attempt_login(string $username, string $password): bool
{
    $row = q('SELECT id, password_hash, is_active FROM users WHERE username = ?', [$username])->fetch();

    if (!$row || (int) $row['is_active'] !== 1 || !password_verify($password, $row['password_hash'])) {
        $reason = !$row ? 'unknown username' : ((int) $row['is_active'] !== 1 ? 'account inactive' : 'wrong password');
        log_activity('auth.login_failed', 'Failed login as "' . $username . '" (' . $reason . ')', $row ? 'user' : null,
            $row ? (int) $row['id'] : null, $row ? (int) $row['id'] : null, $username);
        sleep(1); // slow down password guessing
        return false;
    }

    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }

    session_regenerate_id(true);
    // Optional 2-step login: the password is right, now ask for the authenticator code (login.php).
    $twoStep = (int) q('SELECT totp_enabled FROM users WHERE id = ?', [$row['id']])->fetchColumn();
    if ($twoStep) {
        $_SESSION['pending_2fa'] = ['id' => (int) $row['id'], 'at' => time(), 'tries' => 0, 'username' => $username];
        return true;
    }
    staff_start_session((int) $row['id']);
    log_activity('auth.login', 'Logged in', 'user', (int) $row['id'], (int) $row['id'], $username);
    return true;
}

/** Second step of login. Returns null on success, or an error message. */
function complete_2fa(string $code): ?string
{
    $p = $_SESSION['pending_2fa'] ?? null;
    if (!$p || $p['at'] < time() - 600) {
        unset($_SESSION['pending_2fa']);
        return 'This login has expired. Enter your username and password again.';
    }
    $secret = q('SELECT totp_secret FROM users WHERE id = ? AND is_active = 1 AND totp_enabled = 1', [$p['id']])->fetchColumn();
    if (!$secret) {
        unset($_SESSION['pending_2fa']);
        return 'Please log in again.';
    }
    if (!totp_verify((string) $secret, $code)) {
        $_SESSION['pending_2fa']['tries'] = ++$p['tries'];
        log_activity('auth.login_failed', 'Wrong 2-step code for "' . $p['username'] . '"', 'user', $p['id'], $p['id'], $p['username']);
        sleep(1);
        if ($p['tries'] >= 5) {
            unset($_SESSION['pending_2fa']);
            return 'Too many wrong codes. Enter your username and password again.';
        }
        return 'Wrong code. Check the 6 digits in your authenticator app and try again.';
    }
    unset($_SESSION['pending_2fa']);
    staff_start_session((int) $p['id']);
    log_activity('auth.login', 'Logged in (with 2-step code)', 'user', $p['id'], $p['id'], $p['username']);
    return null;
}

function logout(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Shared username rule. Returns an error message or null. */
function username_error(string $username): ?string
{
    if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
        return 'Username must be 3–50 characters: lowercase letters, numbers, dot, dash or underscore.';
    }
    return null;
}

/** Shared password rule. Returns an error message or null. */
function password_error(string $password, string $confirm): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        return 'Passwords do not match.';
    }
    return null;
}
