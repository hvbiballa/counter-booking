<?php

namespace App\Controllers\Terms;

use App\Repositories\TermsRepository;

/**
 * Admin: every version of the terms of use.
 */
final class HistoryController
{
    public function __invoke(): void
    {
        require_admin();

        terms_current(); // makes sure the first version exists
        $p = paginate((int) TermsRepository::count(), 30);
        $versions = TermsRepository::history($p);
        $latestId = (int) TermsRepository::latestId();

        $title = 'Terms history';
        view('terms/history', get_defined_vars());
    }
}
