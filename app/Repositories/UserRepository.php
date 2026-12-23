<?php

namespace App\Repositories;

/** SQL for user data used by the controllers. */
final class UserRepository
{
    public static function twoStepEnabled($id): mixed
    {
        return q('SELECT totp_enabled FROM users WHERE id = ?', [$id])->fetchColumn();
    }

    public static function enableTwoStep($totpSecret, $id): void
    {
        q('UPDATE users SET totp_secret = ?, totp_enabled = 1 WHERE id = ?', [$totpSecret, $id]);
    }

    public static function passwordHash($id): mixed
    {
        return q('SELECT password_hash FROM users WHERE id = ?', [$id])->fetchColumn();
    }

    public static function disableTwoStep($id): void
    {
        q('UPDATE users SET totp_secret = NULL, totp_enabled = 0 WHERE id = ?', [$id]);
    }

    /** Active accounts and how many of them use 2-step login: ['admins' => [n, on], 'everyone' => [n, on]]. */
    public static function twoStepCounts(): array
    {
        $r = q("SELECT COUNT(*) AS n, COALESCE(SUM(totp_enabled), 0) AS n_on, COALESCE(SUM(role = 'admin'), 0) AS a, COALESCE(SUM(role = 'admin' AND totp_enabled), 0) AS a_on
                  FROM users WHERE is_active = 1")->fetch();
        return ['admins' => [(int) $r['a'], (int) $r['a_on']], 'everyone' => [(int) $r['n'], (int) $r['n_on']]];
    }

    public static function allForFilter(): array
    {
        return q('SELECT id, name, role, is_active FROM users ORDER BY is_active DESC, name')->fetchAll();
    }

    public static function name($id): mixed
    {
        return q('SELECT name FROM users WHERE id = ?', [$id])->fetchColumn();
    }

    public static function find($id): mixed
    {
        return q('SELECT id, name, username, role, is_active, totp_enabled FROM users WHERE id = ?', [$id])->fetch();
    }

    public static function usernameTaken($username, $idExcept): mixed
    {
        return q('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$username, $idExcept])->fetchColumn();
    }

    public static function update($name, $username, $role, $isActive, $id): void
    {
        q('UPDATE users SET name = ?, username = ?, role = ?, is_active = ? WHERE id = ?', [$name, $username, $role, $isActive, $id]);
    }

    public static function insert($name, $username, $passwordHash, $role): void
    {
        q('INSERT INTO users (name, username, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)', [$name, $username, $passwordHash, $role]);
    }

    public static function listWithLastLogin(): array
    {
        return q(
            'SELECT u.id, u.name, u.username, u.role, u.is_active, u.totp_enabled,
                 (SELECT MAX(a.created_at) FROM activity_log a WHERE a.user_id = u.id AND a.action <> \'auth.login_failed\') AS last_active
            FROM users u ORDER BY u.is_active DESC, u.role, u.name'
        )->fetchAll();
    }
}
