<?php

namespace App\Controllers;

/**
 * Web app manifest, so staff can "Add to Home Screen" on their phone.
 */
final class ManifestController
{
    public function __invoke(): void
    {
        header('Content-Type: application/manifest+json; charset=utf-8');
        echo json_encode([
            'name'             => business_name(),
            'short_name'       => mb_strlen(business_name()) > 14 ? (mb_strstr(mb_substr(business_name(), 0, 14), ' ', true) ?: mb_substr(business_name(), 0, 12)) : business_name(), // phones cut longer names
            'start_url'        => url('index.php'),
            'scope'            => url(''),
            'display'          => 'standalone',
            'background_color' => '#f3f5f6',
            'theme_color'      => '#ffffff',
            'icons'            => [
                ['src' => app_icon_url(192), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => app_icon_url(512), 'sizes' => '512x512', 'type' => 'image/png'],
            ],
        ], JSON_UNESCAPED_SLASHES);
    }
}
