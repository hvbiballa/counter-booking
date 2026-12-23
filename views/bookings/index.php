<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="page-title">Bookings</h1>
    <a href="<?= e(url('bookings/form.php')) ?>" class="btn btn-primary d-none d-sm-inline-flex"><i class="bi bi-plus-lg" aria-hidden="true"></i>New booking</a>
</div>

<div class="chips chips-wrap mb-2">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="?<?= e(http_build_query(['tab' => $key, 'q' => $search, 'date' => $date])) ?>"
           class="chip <?= $tab === $key ? 'active' : '' ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<form class="row g-2 mb-3">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="col-7 col-sm-8">
        <input class="form-control" type="search" name="q" value="<?= e($search) ?>" placeholder="Customer, plate, #id or ref" aria-label="Search bookings">
    </div>
    <div class="col-5 col-sm-3">
        <input class="form-control" type="date" name="date" value="<?= e($date) ?>" aria-label="Date" onchange="this.form.submit()">
    </div>
    <div class="col-sm-1 d-none d-sm-block">
        <button class="btn btn-outline-secondary w-100" aria-label="Search"><i class="bi bi-search"></i></button>
    </div>
</form>

<?php if ($date !== ''): ?>
    <p class="small text-body-secondary mb-2">Showing bookings active on <?= e(format_date($date)) ?>. <a href="?<?= e(http_build_query(['tab' => $tab, 'q' => $search])) ?>">Clear date</a></p>
<?php endif; ?>
<?php if (!$bookings): ?>
    <?= $search !== '' || $date !== ''
        ? empty_state('bi-search', 'No bookings match. Try another name, plate or date.')
        : empty_state('bi-journal-text', ['active' => 'No active bookings today.', 'upcoming' => 'No upcoming bookings.', 'cancelled' => 'No cancelled or no-show bookings.'][$tab] ?? 'Nothing here yet.', 'New booking', 'bookings/form.php') ?>
<?php else: ?>
    <div class="list-group">
        <?php foreach ($bookings as $b) echo booking_item($b); ?>
    </div>
    <?php if ($short && $total > count($bookings)): ?>
        <a class="btn btn-outline-secondary w-100 mt-3" href="?<?= e(http_build_query(['tab' => $tab, 'full' => 1])) ?>">
            Load all <?= $tab === 'all' ? 'bookings' : e(mb_strtolower($tabs[$tab])) ?> (<?= number_format($total) ?>)
        </a>
        <p class="small text-body-secondary text-center mt-1 mb-0">Showing <?= count($bookings) ?> of <?= number_format($total) ?></p>
    <?php endif; ?>
<?php endif; ?>
<?= pagination($p) ?>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
