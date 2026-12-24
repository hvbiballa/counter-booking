<?php

namespace App\Controllers;

use App\Repositories\CarRepository;

/**
 * Home page of the rental business. Everything on it comes from Settings, Cars and Pricing.
 */
final class HomeController
{
    public function __invoke(): void
    {
        $publicPage = true;
        $cars   = CarRepository::forHomePage();
        $differ = prices_differ();
        $groups = $differ ? price_groups_in_use() : [price_groups_in_use()[0]]; // price lists to show
        $tiers  = price_tiers($groups[0]);
        $open   = online_enabled() && $tiers;
        $photo  = setting('home_photo_file');
        $wa     = setting('business_whatsapp');
        $tel    = setting('business_phone');
        $addr   = setting('business_address');
        $hoursT = setting('opening_hours');
        $maps   = safe_link(setting('maps_url'));
        $min    = min_rental_hours();
        $sliderMax = max($min + 1, min(72, max($min, setting_int('online_max_hours'))));
        $instant   = setting('online_mode') !== 'approval';
        $qrReady   = setting('duitnow_qr_file') !== '';
        $from      = $tiers ? min(array_map(fn($t) => (float) $t['price'], $tiers)) : null;

        $heroTitle = setting('home_title') ?: 'Rent a car by the hour';
        $heroText  = setting('home_text') ?: 'Choose a time, choose a car, and pay when you bring it back.';

        $title = '';
        $description = business_name() . ': ' . $heroTitle . '. ' . $heroText;
        $indexable = '/';
        $bodyClass = 'is-home';
        view('home', get_defined_vars());
    }
}
