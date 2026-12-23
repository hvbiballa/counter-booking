<?php
// Header of every customer-facing page. Expects optional $title, $description, $indexable, $bodyClass.
// Strict Content Security Policy: no inline scripts, nothing from other sites.
if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; "
        . "font-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors " . (brand_preview() ? "'self'" : "'none'") . "; base-uri 'self'; object-src 'none'");
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
}
$title     = $title ?? '';
$pageTitle = $title !== '' ? $title . ' – ' . business_name() : business_name();
$siteMe    = current_customer();
$siteHere  = ltrim(substr($_SERVER['SCRIPT_NAME'] ?? '', strlen((string) config('base_path'))), '/');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($pageTitle) ?></title>
    <?php if (!empty($description)): ?><meta name="description" content="<?= e($description) ?>"><?php endif; ?>
    <?php if (empty($indexable)): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php else: ?>
    <link rel="canonical" href="<?= e(app_link($indexable)) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= e(app_link($indexable)) ?>">
    <?php if (!empty($description)): ?><meta property="og:description" content="<?= e($description) ?>"><?php endif; ?>
    <meta property="og:site_name" content="<?= e(business_name()) ?>">
    <meta property="og:image" content="<?= e(app_link(setting('home_photo_file') !== '' ? 'file.php?f=' . rawurlencode(setting('home_photo_file')) . '&w=1280' : 'icon.php?size=512')) ?>">
    <?php endif; ?>
    <meta name="theme-color" content="<?= e(brand_header_colors()[0]) ?>">
    <link rel="icon" href="<?= e(app_icon_url(32)) ?>" type="image/png">
    <link rel="apple-touch-icon" href="<?= e(app_icon_url(180)) ?>">
    <?= brand_font_preload() ?>

    <link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap-icons/bootstrap-icons-public.css?v=' . APP_VERSION)) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/site.css?v=' . APP_VERSION)) ?>">
    <style><?= brand_css() ?></style>
</head>
<body class="site head-<?= e(brand_choice('brand_header', brand_headers())) ?> <?= brand_preview() ? 'is-preview' : '' ?> <?= $siteMe ? 'has-account' : '' ?> <?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-head no-print">
    <div class="site-in">
        <a class="site-brand" href="<?= e(url('')) ?>"><?= brand_logo() ?></a>
        <?php if ($siteMe): ?>
            <?= customer_bar() ?>
        <?php else: ?>
            <nav class="site-nav" aria-label="Main">
                <?php foreach (['cars' => 'Cars', 'prices' => 'Prices', 'how' => 'How it works'] as $k => $l): if (setting_on('home_show_' . $k)): ?><a href="<?= e(url('')) ?>#<?= $k ?>"><?= $l ?></a><?php endif; endforeach; ?>
                <a href="<?= e(url('')) ?>#contact">Contact</a>
            </nav>
            <div class="site-actions">
                <?php if (online_enabled()): ?>
                    <?php if ($siteHere !== 'my/login.php'): ?><a class="btn btn-quiet" href="<?= e(url('my/login.php')) ?>">Log in</a><?php endif; ?>
                    <?php if ($siteHere !== 'book.php'): ?><a class="btn btn-primary" href="<?= e(url('book.php')) ?>">Book a car</a><?php endif; ?>
                <?php elseif (setting('business_whatsapp') !== ''): ?>
                    <a class="btn btn-primary" href="<?= e(wa_link(setting('business_whatsapp'))) ?>" target="_blank" rel="noopener">WhatsApp us</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</header>
<main id="main">
