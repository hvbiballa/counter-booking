<?php
// Page header + navigation. Expects optional $title before include.
if (!empty($publicPage)) {
    require __DIR__ . '/public_header.php'; // customer pages have their own look
    return;
}
$user  = current_user();

$title = $title ?? '';

// [path, label, icon, adminOnly]. Used by the desktop sidebar and the phone "More" menu.
$nav = [
    ['index.php', 'Dashboard', 'bi-house', false],
    ['availability.php', 'Availability', 'bi-calendar-check', false],
    ['bookings/index.php', 'Bookings', 'bi-journal-bookmark', false],
    ['bookings/requests.php', 'Online bookings', 'bi-globe2', false],
    ['customers/index.php', 'Customers', 'bi-person-vcard', false],
    ['payments/index.php', 'Payments', 'bi-cash-coin', false],
    ['cash.php', 'Cash close', 'bi-safe', false],
    ['cars/index.php', 'Cars', 'bi-car-front', false],
    ['terms.php', 'Terms of use', 'bi-file-earmark-text', false],
    ['reports.php', 'Reports', 'bi-bar-chart-line', true],
    ['activity.php', 'Activity', 'bi-clock-history', true],
    ['pricing/index.php', 'Pricing', 'bi-tags', true],
    ['promotions/index.php', 'Promotions', 'bi-ticket-perforated', true],
    ['staff/index.php', 'Staff', 'bi-people', true],
    ['settings/index.php', 'Settings', 'bi-gear', true],
];
if (($user['role'] ?? '') !== 'admin') {
    $nav[] = ['settings/staff.php', 'Settings', 'bi-gear', false]; // staff: only the gap between rentals
}
// Links shown under the user's name in both menus.
$accountNav = [
    ['account.php', 'My account', 'bi-person-gear'],
];

$current  = ltrim(substr($_SERVER['SCRIPT_NAME'] ?? '', strlen((string) config('base_path'))), '/');
$isActive = function (string $path) use ($current): bool {
    if ($current === $path) {
        return true;
    }
    $dir = dirname($path);
    if ($dir === '.') {
        // A root page also covers its folder, e.g. terms.php covers terms/edit.php.
        return dirname($current) === basename($path, '.php');
    }
    return dirname($current) === $dir;
};
$waitingOnline = $user ? online_waiting_count() : 0;
$navLink = function (array $item) use ($isActive, $waitingOnline): string {
    [$path, $label, $icon] = $item;
    $active = $isActive($path);
    // bookings/requests.php shares the bookings/ folder: only mark it active on its own pages.
    if ($path === 'bookings/index.php') {
        $active = $active && !in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['requests.php', 'request.php'], true);
    } elseif ($path === 'bookings/requests.php') {
        $active = in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['requests.php', 'request.php'], true);
    }
    $badge = $path === 'bookings/requests.php' && $waitingOnline ? '<span class="nav-badge">' . $waitingOnline . '</span>' : '';
    return '<a href="' . e(url($path)) . '" class="nav-link-app' . ($active ? ' active' : '') . '"' . ($active ? ' aria-current="page"' : '') . '>'
        . '<i class="bi ' . e($icon) . '" aria-hidden="true"></i>' . e($label) . $badge . '</a>';
};
$isAdminUser = $user && $user['role'] === 'admin';
$mainNav     = array_values(array_filter($nav, fn($n) => !$n[3]));
$adminNav    = $isAdminUser ? array_values(array_filter($nav, fn($n) => $n[3])) : [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#ffffff">
    <title><?= e(($title ? $title . ' – ' : '') . business_name()) ?></title>
    <link rel="icon" href="<?= e(app_icon_url(32)) ?>" type="image/png">
    <link rel="apple-touch-icon" href="<?= e(app_icon_url(180)) ?>">
    <?= brand_font_preload() ?>

    <link rel="manifest" href="<?= e(url('manifest.php')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/app.css?v=' . APP_VERSION)) ?>">
    <style><?= brand_css() ?></style>
</head>
<body class="<?= $user ? 'has-tabbar has-sidebar' : 'is-login' ?><?= !empty($wide) ? ' is-wide' : '' ?>">
<?php if ($user): ?>
<aside class="sidebar d-none d-lg-flex" aria-label="Main menu">
    <a class="brand" href="<?= e(url('index.php')) ?>">
        <?= staff_brand() ?>
    </a>
    <a href="<?= e(url('bookings/form.php')) ?>" class="btn btn-primary mb-3"><i class="bi bi-plus-lg" aria-hidden="true"></i>New booking</a>
    <nav class="d-flex flex-column gap-1" aria-label="Pages">
        <?php foreach ($mainNav as $item) echo $navLink($item); ?>
        <?php if ($adminNav): ?>
            <div class="nav-group">Admin</div>
            <?php foreach ($adminNav as $item) echo $navLink($item); ?>
        <?php endif; ?>
    </nav>
    <div class="me">
        <a href="<?= e(url('account.php')) ?>" title="My account"><strong class="d-block text-truncate"><?= e($user['name']) ?></strong><small><?= e(ucfirst($user['role'])) ?>, my account</small></a>
        <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button aria-label="Log out" title="Log out"><i class="bi bi-box-arrow-right" aria-hidden="true"></i></button></form>
    </div>
</aside>
<?php endif; ?>

<div class="page-wrap">
<?php if ($user): ?>
<header class="topbar d-lg-none">
    <div class="container app-container inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <?= staff_brand() ?>
        </a>
        <a href="<?= e(url('bookings/form.php')) ?>" class="btn btn-primary btn-sm px-3"><i class="bi bi-plus-lg" aria-hidden="true"></i>Booking</a>
    </div>
</header>
<?php endif; ?>

<main class="container app-container <?= $user ? 'py-3' : 'p-0' ?>">
    <?php if ($user): ?>
        <?php foreach (take_flashes() as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="<?= $f['type'] === 'danger' ? 'alert' : 'status' ?>" <?= $f['type'] === 'success' ? 'data-autohide' : '' ?>>
                <?= e($f['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
