<?php

namespace App\Controllers\Staff;

use App\Repositories\UserRepository;

/**
 * Admin: list staff accounts.
 */
final class IndexController
{
    public function __invoke(): void
    {
        $me = require_admin();

        $users = UserRepository::listWithLastLogin();

        $title = 'Staff';
        view('staff/index', get_defined_vars());
    }
}
