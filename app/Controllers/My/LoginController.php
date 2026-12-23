<?php

namespace App\Controllers\My;

/**
 * Customer log in: phone number + password.
 */
final class LoginController
{
    public function __invoke(): void
    {
        $publicPage = true;
        $next = safe_next(get('next', post('next')));
        if (current_customer()) {
            redirect($next);
        }
        $errors = [];
        $phone  = '';
        if (is_post()) {
            $phone = trim(post('phone'));
            $err = customer_login($phone, post('password'));
            if ($err === null) {
                log_activity('customer.login', 'Customer logged in', 'customer', (int) $_SESSION['customer_id'], null, 'customer');
                redirect($next);
            }
            $errors[] = $err;
        }
        $title = 'Log in';
        view('my/login', get_defined_vars());
    }
}
