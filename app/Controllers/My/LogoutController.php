<?php

namespace App\Controllers\My;

/**
 * Customer log out (POST only, with the form's CSRF token).
 */
final class LogoutController
{
    public function __invoke(): void
    {
        if (is_post()) {
            customer_logout();
            flash('success', 'You are logged out.');
        }
        redirect('book.php');
    }
}
