<?php

namespace App\Controllers;

final class LoginController
{
    public function __invoke(): void
    {
        if (current_user()) {
            redirect('index.php');
        }

        $error    = '';
        $username = '';
        $step2    = !empty($_SESSION['pending_2fa']) && get('cancel') !== '1';
        if (get('cancel') === '1') {
            unset($_SESSION['pending_2fa']);
        }

        if (is_post() && post('step') === '2fa') {
            $error = complete_2fa(post('code')) ?? '';
            if ($error === '') {
                redirect(staff_next());
            }
            $step2 = !empty($_SESSION['pending_2fa']);
        } elseif (is_post()) {
            $username = post('username');
            $password = (string) ($_POST['password'] ?? '');

            if ($username === '' || $password === '') {
                $error = 'Enter your username and password.';
            } elseif (staff_login_blocked($username)) {
                $error = 'Too many failed attempts. Wait 15 minutes and try again, or ask the admin.';
            } elseif (attempt_login($username, $password)) {
                redirect(!empty($_SESSION['pending_2fa']) ? 'login.php' : staff_next());
            } else {
                $error = 'Wrong username or password. If they are correct, ask the admin whether your account is active.';
            }
        }

        $title = 'Log in';
        view('login', get_defined_vars());
    }
}
