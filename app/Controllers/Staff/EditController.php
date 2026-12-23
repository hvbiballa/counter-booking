<?php

namespace App\Controllers\Staff;

use App\Repositories\UserRepository;

/**
 * Admin: create or edit a staff account.
 * Accounts are never deleted (bookings and payments reference them) - deactivate instead.
 */
final class EditController
{
    public function __invoke(): void
    {
        $me = require_admin();

        $id     = (int) get('id');
        $isEdit = $id > 0;
        $isSelf = $isEdit && $id === (int) $me['id'];

        $staff = ['name' => '', 'username' => '', 'role' => 'staff', 'is_active' => 1];
        if ($isEdit) {
            $staff = UserRepository::find($id);
            if (!$staff) {
                abort(404, 'Staff account not found.');
            }
        }

        $errors = [];

        if (is_post()) {
            $before = $staff;
            $staff['name']     = post('name');
            $staff['username'] = strtolower(post('username'));
            $role              = post('role');
            $staff['role']     = in_array($role, ['admin', 'staff'], true) ? $role : 'staff';
            $staff['is_active'] = isset($_POST['is_active']) ? 1 : 0;
            $pw      = (string) ($_POST['password'] ?? '');
            $confirm = (string) ($_POST['confirm_password'] ?? '');

            // You can't lock yourself out.
            if ($isSelf) {
                $staff['role']      = 'admin';
                $staff['is_active'] = 1;
            }
            if (!$isEdit) {
                $staff['is_active'] = 1;
            }

            if ($staff['name'] === '') {
                $errors[] = 'Name is required.';
            }
            if ($err = username_error($staff['username'])) {
                $errors[] = $err;
            } elseif (UserRepository::usernameTaken($staff['username'], $id)) {
                $errors[] = 'This username is already taken.';
            }
            // Password: required for new accounts, optional (reset) when editing.
            if (!$isEdit || $pw !== '') {
                if ($err = password_error($pw, $confirm)) {
                    $errors[] = $err;
                }
            }

            if (!$errors) {
                if ($isEdit) {
                    UserRepository::update($staff['name'], $staff['username'], $staff['role'], $staff['is_active'], $id);
                    if ($pw !== '') {
                        staff_set_password($id, $pw);
                    }
                    $changes = [];
                    if (isset($_POST['reset_2fa']) && (int) ($before['totp_enabled'] ?? 0)) {
                        UserRepository::disableTwoStep($id);
                        $changes[] = '2-step login turned off';
                    }
                    if ($before['name'] !== $staff['name']) { $changes[] = 'name'; }
                    if ($before['username'] !== $staff['username']) { $changes[] = 'username'; }
                    if ($before['role'] !== $staff['role']) { $changes[] = 'role ' . $before['role'] . ' → ' . $staff['role']; }
                    if ((int) $before['is_active'] !== (int) $staff['is_active']) { $changes[] = $staff['is_active'] ? 'reactivated' : 'deactivated'; }
                    if ($pw !== '') { $changes[] = 'password reset'; }
                    log_activity('staff.edit', 'Edited account of ' . $staff['name'] . ($changes ? ': ' . implode(', ', $changes) : ''), 'user', $id);
                    flash('success', 'Staff account updated.');
                } else {
                    UserRepository::insert($staff['name'], $staff['username'], password_hash($pw, PASSWORD_DEFAULT), $staff['role']);
                    log_activity('staff.create', 'Created ' . $staff['role'] . ' account for ' . $staff['name'] . ' (@' . $staff['username'] . ')', 'user', (int) db()->lastInsertId());
                    flash('success', 'Staff account created.');
                }
                redirect('staff/index.php');
            }
        }

        $title = $isEdit ? 'Edit staff' : 'Add staff';
        view('staff/edit', get_defined_vars());
    }
}
