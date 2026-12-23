<?php

namespace App\Controllers;

/**
 * Any address that isn't a page of this app.
 */
final class NotfoundController
{
    public function __invoke(): void
    {
        $publicPage = !current_user();
        abort(404, 'This page doesn\'t exist. Check the address, or go back to the start.');
    }
}
