<?php

namespace App\Controllers\My;

/**
 * One-time link to set a password: from "Forgot password" (email) or sent by staff on WhatsApp.
 * For a customer without an account yet, this creates it (login = their phone number).
 */
final class ResetController
{
    public function __invoke(): void
    {
        $publicPage = true;
        // The token is moved out of the address bar (history, screenshots, shared screens) into the session.
        if (get('token') !== '') {
            $_SESSION['reset_token'] = get('token');
            redirect('my/reset.php');
        }
        $token = (string) ($_SESSION['reset_token'] ?? '');
        $c = customer_by_reset_token($token);
        $errors = [];
        if ($c && is_post()) {
            if ($perr = customer_password_error(post('password'), post('password2'), [phone_key($c['phone']), $c['id_number']])) {
                $errors[] = $perr;
            } elseif (account_phone_taken($c['phone'], (int) $c['id'])) {
                $errors[] = 'Another account already uses the phone number ' . $c['phone'] . '. Please contact us.';
            } else {
                $isNew = !$c['password_hash'];
                customer_set_password((int) $c['id'], post('password'));
                unset($_SESSION['reset_token']);
                customer_start_session((int) $c['id']);
                log_activity('customer.password', $isNew ? 'Customer set up their online account' : 'Customer set a new password (link)', 'customer', (int) $c['id'], null, 'customer');
                flash('success', $isNew ? 'Your account is ready. You log in with your phone number ' . $c['phone'] . '.' : 'Password changed. You are logged in.');
                redirect('my/index.php');
            }
        }
        $title = 'Set your password';
        view('my/reset', get_defined_vars());
    }
}
