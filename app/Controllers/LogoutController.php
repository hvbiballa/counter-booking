<?php

namespace App\Controllers;

final class LogoutController
{
    public function __invoke(): void
    {
        // Logout only by POST (with CSRF token, checked in bootstrap).
        if (is_post()) {
            if (current_user()) {
                log_activity('auth.logout', 'Logged out');
            }
            logout();
        }
        redirect('login.php');
    }
}
