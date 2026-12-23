<?php

namespace App\Controllers;

/**
 * Public terms of use (no login needed). The text is managed by admin (terms/edit.php);
 * the price and distance table always shows the current prices.
 */
final class TermsController
{
    public function __invoke(): void
    {
        $terms  = terms_current();
        $prices = terms_price_snapshot();             // live prices; identical to the latest version's snapshot
        $view   = terms_render($terms['sections'], $prices);
        $admin  = is_admin();

        $title = 'Terms of use';
        $publicPage = !current_user();
        $description = 'Terms of use for renting a car from ' . business_name() . '.';
        $indexable = '/terms';
        view('terms', get_defined_vars());
    }
}
