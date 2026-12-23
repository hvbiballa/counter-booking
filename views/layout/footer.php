<?php if (!empty($publicPage)) {
    require __DIR__ . '/public_footer.php';
    return;
} ?>
</main>
</div><!-- /.page-wrap -->

<?php if ($user = current_user()):
    // Bottom tab bar (phones and tablets). Everything else lives under "More".
    $tabs = [
        ['index.php', 'Home', 'bi-house'],
        ['availability.php', 'Availability', 'bi-calendar-check'],
        ['bookings/index.php', 'Bookings', 'bi-journal-bookmark'],
        ['customers/index.php', 'Customers', 'bi-person-vcard'],
    ];
    $tabPaths = array_column($tabs, 0);
    $tabActive = null;
    foreach ($tabPaths as $p) {
        if ($isActive($p)) {
            $tabActive = $p;
        }
    }
    ?>
<nav class="tabbar d-lg-none" aria-label="Main menu">
    <?php foreach ($tabs as [$path, $label, $icon]): ?>
        <a href="<?= e(url($path)) ?>" class="<?= $tabActive === $path ? 'active' : '' ?>" <?= $tabActive === $path ? 'aria-current="page"' : '' ?>>
            <i class="bi <?= e($icon) ?><?= $tabActive === $path ? '-fill' : '' ?>" aria-hidden="true"></i><?= e($label) ?>
        </a>
    <?php endforeach; ?>
    <button type="button" class="<?= $tabActive === null ? 'active' : '' ?>" data-bs-toggle="offcanvas" data-bs-target="#moreMenu" aria-controls="moreMenu">
        <i class="bi bi-grid<?= $tabActive === null ? '-fill' : '' ?>" aria-hidden="true"></i>More
    </button>
</nav>

<div class="offcanvas offcanvas-bottom more-sheet rounded-top-4" tabindex="-1" id="moreMenu" aria-labelledby="moreMenuLabel">
    <div class="offcanvas-header pb-2">
        <div>
            <h2 class="h5 mb-0" id="moreMenuLabel"><?= e($user['name']) ?></h2>
            <small class="text-body-secondary text-capitalize"><?= e($user['role']) ?></small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body pt-0 pb-4">
        <nav class="more-grid gap-1">
            <?php foreach ($mainNav as $item) {
                if (!in_array($item[0], $tabPaths, true)) {
                    echo $navLink($item);
                }
            } ?>
            <?php if ($adminNav): ?>
                <div class="nav-group">Admin</div>
                <?php foreach ($adminNav as $item) echo $navLink($item); ?>
            <?php endif; ?>
            <div class="nav-sep"></div>
            <?php foreach ($accountNav as $item) echo $navLink($item); ?>
        </nav>
        <form method="post" action="<?= e(url('logout.php')) ?>" class="mt-3">
            <?= csrf_field() ?>
            <button class="btn btn-outline-danger w-100"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Log out</button>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="<?= e(url('assets/vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('assets/app.js?v=' . APP_VERSION)) ?>"></script>
</body>
</html>
