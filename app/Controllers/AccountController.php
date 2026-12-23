<?php

namespace App\Controllers;

use App\Repositories\UserRepository;

/**
 * My account: change own password, and turn the optional 2-step login on or off.
 */
final class AccountController
{
    public function __invoke(): void
    {
        $user = require_login();

        $errors = [];
        $twoStep = (int) UserRepository::twoStepEnabled($user['id']) === 1;
        $tfErrors = [];
        $required = two_step_required($user);

        if (is_post() && post('action') === 'logout_others') {
            staff_end_sessions((int) $user['id']);
            log_activity('auth.logout_others', 'Logged out other devices', 'user', (int) $user['id']);
            flash('success', 'Logged out everywhere except here.');
            redirect('account.php');
        }

        if (is_post() && in_array(post('action'), ['2fa_start', '2fa_confirm', '2fa_off', '2fa_cancel'], true)) {
            $action = post('action');
            if ($action === '2fa_start' && !$twoStep) {
                $_SESSION['totp_setup'] = totp_new_secret();
                redirect('account.php#twostep');
            } elseif ($action === '2fa_cancel') {
                unset($_SESSION['totp_setup']);
                redirect('account.php#twostep');
            } elseif ($action === '2fa_confirm' && !empty($_SESSION['totp_setup'])) {
                if (totp_verify($_SESSION['totp_setup'], post('code'))) {
                    UserRepository::enableTwoStep($_SESSION['totp_setup'], $user['id']);
                    unset($_SESSION['totp_setup']);
                    log_activity('auth.2fa_on', 'Turned on 2-step login', 'user', (int) $user['id']);
                    flash('success', '2-step login is on. Next time you log in, you will be asked for a code from the app.');
                    redirect($required ? staff_next() : 'account.php');
                }
                $tfErrors[] = 'That code is not right. Check the time on your phone is automatic, then enter the current 6-digit code.';
            } elseif ($action === '2fa_off' && $twoStep && $required) {
                $tfErrors[] = 'Your account must use 2-step login (Settings > Login security).';
            } elseif ($action === '2fa_off' && $twoStep) {
                $hash = UserRepository::passwordHash($user['id']);
                if (!password_verify((string) ($_POST['password'] ?? ''), (string) $hash)) {
                    $tfErrors[] = 'Enter your password to turn off 2-step login.';
                } else {
                    UserRepository::disableTwoStep($user['id']);
                    log_activity('auth.2fa_off', 'Turned off 2-step login', 'user', (int) $user['id']);
                    flash('success', '2-step login is off.');
                    redirect('account.php');
                }
            }
        } elseif (is_post()) {
            $currentPw = (string) ($_POST['current_password'] ?? '');
            $newPw     = (string) ($_POST['new_password'] ?? '');
            $confirmPw = (string) ($_POST['confirm_password'] ?? '');

            $hash = UserRepository::passwordHash($user['id']);

            if (!password_verify($currentPw, (string) $hash)) {
                $errors[] = 'Current password is wrong.';
            }
            if ($err = password_error($newPw, $confirmPw)) {
                $errors[] = $err;
            }

            if (!$errors) {
                staff_set_password((int) $user['id'], $newPw);
                log_activity('auth.password', 'Changed own password', 'user', (int) $user['id']);
                flash('success', 'Password changed. Other devices were logged out.');
                redirect('account.php');
            }
        }

        $title = 'My account';
        view('account', get_defined_vars());
    }
}
