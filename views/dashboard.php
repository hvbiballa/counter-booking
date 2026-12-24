<?php
require APP_ROOT . '/views/layout/header.php';

$section = function (string $heading, array $rows, string $emptyText, string $action = 'step') {
    echo '<h2 class="section-title mt-4">' . e($heading) . ($rows ? ' <span class="text-body-secondary fw-normal">' . count($rows) . '</span>' : '') . '</h2>';
    if (!$rows) {
        echo '<p class="text-body-secondary small mb-0">' . e($emptyText) . '</p>';
        return;
    }
    echo '<div class="list-group">';
    foreach ($rows as $b) {
        echo booking_item($b, $action);
    }
    echo '</div>';
};
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div><h1 class="page-title"><?= e($greeting) ?>, <?= e(strtok($user['name'], ' ')) ?></h1>
        <div class="text-body-secondary"><?= e(date('l, j F Y')) ?></div></div>
    <a href="<?= e(url('availability.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-calendar-check" aria-hidden="true"></i>Check if a car is free</a>
</div>

<?php if (!$activeCars): ?>
    <div class="alert alert-info">
        No cars yet. <?= is_admin() ? 'Add your cars first, then you can take bookings.' : 'The admin needs to add cars before bookings can be made.' ?>
        <?php if (is_admin()): ?><a href="<?= e(url('cars/edit.php')) ?>" class="alert-link">Add a car</a><?php endif; ?>
    </div>
<?php endif; ?>

<div class="stats">
        <a href="<?= e(url('bookings/index.php?tab=active')) ?>" class="stat">
            <div class="display-num"><?= $outNow ?> <small>of <?= $activeCars ?></small></div>
            <div class="lbl">Cars out now</div>
        </a>
        <a href="<?= e(url('bookings/index.php?tab=active')) ?>" class="stat <?= $overdue ? 'alert-stat' : '' ?>">
            <div class="display-num"><?= count($overdue) ?></div>
            <div class="lbl">Overdue returns</div>
        </a>
        <a href="<?= e(url('bookings/index.php?tab=upcoming')) ?>" class="stat">
            <div class="display-num"><?= count($pickups) ?></div>
            <div class="lbl">Pickups today</div>
        </a>
        <a href="<?= e(url('bookings/index.php?tab=unpaid')) ?>" class="stat <?= $unpaidCount ? 'alert-stat' : '' ?>">
            <div class="display-num"><?= $unpaidCount ?></div>
            <div class="lbl">Unpaid bookings</div>
        </a>
</div>

<div class="cols mt-4">
<div class="c-side">
<?php if ($onlineWaiting || $toMove || (int) $chargesDue['n'] || $cashUnclosed || $cronLate): ?>
    <div class="list-group mb-4">
        <?php if ($onlineWaiting): ?>
            <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="<?= e(url('bookings/requests.php')) ?>">
                <i class="bi bi-globe2 text-primary" aria-hidden="true"></i><span class="flex-grow-1"><strong><?= $onlineWaiting ?> online booking<?= $onlineWaiting === 1 ? '' : 's' ?></strong> waiting for you (to approve, a payment screenshot to check, or more time asked)</span><i class="bi bi-chevron-right text-body-secondary" aria-hidden="true"></i>
            </a>
        <?php endif; ?>
        <?php foreach ($toMove as $m): ?>
            <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="<?= e(url('bookings/view.php?id=' . $m['id'])) ?>">
                <i class="bi bi-geo-alt text-warning" aria-hidden="true"></i><span class="flex-grow-1">Move <strong><?= e($m['nickname']) ?></strong> from <?= e($m['from']) ?> to <?= e($m['pickup_place']) ?> before <?= e(format_dt_short($m['pickup_at'])) ?></span><i class="bi bi-chevron-right text-body-secondary" aria-hidden="true"></i>
            </a>
        <?php endforeach; ?>
        <?php if ((int) $chargesDue['n']): ?>
            <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="<?= e(url('bookings/index.php?tab=unpaid')) ?>">
                <i class="bi bi-receipt text-danger" aria-hidden="true"></i><span class="flex-grow-1"><strong><?= money($chargesDue['t']) ?></strong> in extra charges not collected yet (<?= (int) $chargesDue['n'] ?>)</span><i class="bi bi-chevron-right text-body-secondary" aria-hidden="true"></i>
            </a>
        <?php endif; ?>
        <?php if ($cashUnclosed): ?>
            <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="<?= e(url('cash.php?date=' . $yesterday)) ?>">
                <i class="bi bi-safe text-warning" aria-hidden="true"></i><span class="flex-grow-1">Yesterday's cash was not closed. Count it now.</span><i class="bi bi-chevron-right text-body-secondary" aria-hidden="true"></i>
            </a>
        <?php endif; ?>
        <?php if ($cronLate): ?>
            <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="<?= e(url('settings/index.php?tab=system')) ?>">
                <i class="bi bi-exclamation-triangle text-warning" aria-hidden="true"></i><span class="flex-grow-1">Scheduled tasks are not running, so reminders, alerts and backups are off. Set up the cron job.</span><i class="bi bi-chevron-right text-body-secondary" aria-hidden="true"></i>
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

</div>
<div class="c-main">
<?php
if ($overdue) {
    $section('Overdue returns', $overdue, '');
}
$section('Pickups today', $pickups, 'No pickups left today.');
$section('Returns due today', $returns, 'No returns due later today.');
$section('Picked up but not paid', $unpaid, 'Every car handed over has been paid for.', 'pay');
?>
<?php if ($maintDue): ?>
    <h2 class="section-title mt-4">Maintenance due <span class="text-body-secondary fw-normal"><?= count($maintDue) ?></span></h2>
    <div class="list-group">
        <?php foreach ($maintDue as $m): ?>
            <a href="<?= e(url('cars/view.php?id=' . $m['car']['id'])) ?>" class="list-group-item list-group-item-action py-3 d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0">
                    <div class="fw-semibold text-truncate"><?= e($m['car']['nickname']) ?> <span class="plate ms-1"><?= e($m['car']['plate_no']) ?></span></div>
                    <small class="text-body-secondary"><?= e($m['label']) ?></small>
                </div>
                <?= maintenance_badge($m, false) ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($docDue): ?>
    <h2 class="section-title mt-4">Car documents <span class="text-body-secondary fw-normal"><?= count($docDue) ?></span></h2>
    <div class="list-group">
        <?php foreach ($docDue as $d): ?>
            <a href="<?= e(url('cars/view.php?id=' . $d['car']['id'])) ?>" class="list-group-item list-group-item-action py-3">
                <div class="fw-semibold"><?= e($d['car']['nickname']) ?> <span class="plate ms-1"><?= e($d['car']['plate_no']) ?></span></div>
                <small class="<?= str_contains($d['text'], 'expired') ? 'text-danger' : 'text-warning-emphasis' ?>"><?= e($d['text']) ?></small>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

</div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
