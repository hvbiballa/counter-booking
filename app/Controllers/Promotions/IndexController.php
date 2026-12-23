<?php

namespace App\Controllers\Promotions;

use App\Repositories\PromotionRepository;

/**
 * Admin: promo codes.
 */
final class IndexController
{
    public function __invoke(): void
    {
        require_admin();

        $promos = PromotionRepository::listWithUses();

        $today = today();

        $title = 'Promotions';
        view('promotions/index', get_defined_vars());
    }
}
