<?php
require APP_ROOT . '/views/layout/header.php';
?>
<style>
    .mt-card { height: 100%; }
    .mt-card .ttl { font-weight: 600; }
    .mt-card .line { font-size: .88rem; color: var(--muted); }
    .mt-card .line strong { color: var(--ink); font-weight: 600; }
    .mt-bar { height: 6px; border-radius: 3px; background: #e6eaec; overflow: hidden; margin: .55rem 0 .35rem; }
    .mt-bar > div { height: 100%; border-radius: 3px; background: var(--brand-text); }
    .mt-bar.soon > div { background: var(--amber); }
    .mt-bar.overdue > div { background: var(--brick); }
    .mt-hist .cost { font-weight: 600; white-space: nowrap; }
    .mt-hist .meta { font-size: .85rem; color: var(--muted); }
    .mt-hist .extra { font-size: .85rem; white-space: pre-line; margin-top: .25rem; }
</style>

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url('cars/index.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back to cars"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></a>
    <h1 class="page-title flex-grow-1 text-truncate"><?= e($car['nickname']) ?> <span class="plate plate-lg ms-1 align-middle"><?= e($car['plate_no']) ?></span></h1>
    <?= car_status_badge($car['status']) ?>
</div>

<?php foreach ($alerts as $a): ?>
    <div class="alert <?= $a['state'] === 'overdue' ? 'alert-danger' : 'alert-warning' ?> py-2">
        <i class="bi bi-wrench-adjustable" aria-hidden="true"></i>
        <strong><?= e($a['label']) ?>:</strong> <?= e(maintenance_due_text($a)) ?>.
        Once it's done, record it below.
    </div>
<?php endforeach; ?>
<?php foreach ($docAlerts as $d): ?>
    <div class="alert alert-<?= str_contains($d, 'expired') ? 'danger' : 'warning' ?> py-2"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> <?= e($d) ?>.<?= $admin ? ' Renew it, then update the date in <a href="' . e(url('cars/edit.php?id=' . $id)) . '">Edit car</a>.' : ' Please tell the admin.' ?></div>
<?php endforeach; ?>

<!-- Basic info -->
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex gap-3 align-items-start">
            <?php if ($car['photo']): ?>
                <img src="<?= e(upload_url($car['photo'])) ?>" alt="" class="car-thumb" style="width:120px;height:80px">
            <?php else: ?>
                <div class="car-thumb car-thumb-empty" style="width:120px;height:80px"><?= car_art() ?></div>
            <?php endif; ?>
            <div class="row g-2 flex-grow-1">
                <?= detail('Model', e($car['model']) . ', ' . e($car['year']), 'col-12 col-sm-6') ?>
                <?= detail('Current mileage', number_format((int) $car['current_mileage']) . ' km', 'col-12 col-sm-6') ?>
                <?php if (count(price_groups()) > 1): ?><?= detail('Prices', e(price_groups()[$car['price_group_id']]['name']), 'col-12 col-sm-6') ?><?php endif; ?>
                <?php if (locations_on()): ?><?= detail('Location now', e(car_place_now($car)), 'col-12 col-sm-6') ?><?php endif; ?>
                <?= detail('Road tax until', $car['road_tax_expiry'] ? e(format_date($car['road_tax_expiry'])) : '<span class="text-body-secondary">Not set</span>', 'col-6') ?>
                <?= detail('Insurance until', $car['insurance_expiry'] ? e(format_date($car['insurance_expiry'])) : '<span class="text-body-secondary">Not set</span>', 'col-6') ?>
            </div>
        </div>
        <?php if ($admin): ?>
            <a href="<?= e(url('cars/edit.php?id=' . $id)) ?>" class="btn btn-outline-secondary w-100 mt-3"><i class="bi bi-pencil" aria-hidden="true"></i>Edit car</a>
        <?php endif; ?>
    </div>
</div>

<!-- Reminders -->
<h2 class="section-title">Maintenance</h2>
<div class="row g-2 mb-3">
    <?php foreach ($items as $i):
        $r = $i['record'];
        $pct = ($r && $r['interval_km']) ? max(0, min(100, ((int) $car['current_mileage'] - (int) $r['mileage']) / (int) $r['interval_km'] * 100)) : null;
        ?>
        <div class="col-sm-6 col-lg-4">
            <div class="card mt-card"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <span class="ttl"><?= e($i['label']) ?></span>
                    <?= maintenance_badge($i, false) ?>
                </div>
                <?php if (!$r): ?>
                    <p class="line mt-2 mb-2">No change recorded yet, so there's no reminder.</p>
                <?php else: ?>
                    <?php if ($pct !== null): ?>
                        <div class="mt-bar <?= e($i['state']) ?>" role="img" aria-label="<?= round($pct) ?>% of the interval used"><div style="width:<?= round($pct) ?>%"></div></div>
                    <?php endif; ?>
                    <div class="line">Last: <strong><?= e(format_date($r['service_date'])) ?></strong> at <?= number_format((int) $r['mileage']) ?> km</div>
                    <div class="line">Next:
                        <?php if ($i['next_km'] !== null): ?><strong><?= number_format($i['next_km']) ?> km</strong><?php endif; ?>
                        <?php if ($i['next_km'] !== null && $i['due_date']): ?> or <?php endif; ?>
                        <?php if ($i['due_date']): ?><strong><?= e(format_date($i['due_date'])) ?></strong><?php endif; ?>
                    </div>
                    <?php if ($i['state'] === 'ok'): ?><div class="line"><?= e(maintenance_due_text($i)) ?></div><?php endif; ?>
                <?php endif; ?>
                <a href="<?= e($recordLink($i)) ?>" class="btn btn-sm btn-outline-primary w-100 mt-2">Record <?= $r ? 'new ' : '' ?>change</a>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="d-grid gap-2 d-sm-flex mb-4">
        <a href="<?= e(url('cars/maintenance.php?car_id=' . $id . '&type=oil')) ?>" class="btn btn-primary flex-fill"><i class="bi bi-droplet" aria-hidden="true"></i>Record oil change</a>
        <a href="<?= e(url('cars/maintenance.php?car_id=' . $id . '&type=tyre')) ?>" class="btn btn-outline-primary flex-fill"><i class="bi bi-circle" aria-hidden="true"></i>Record tyre change</a>
        <a href="<?= e(url('cars/maintenance.php?car_id=' . $id . '&type=custom')) ?>" class="btn btn-outline-primary flex-fill"><i class="bi bi-tools" aria-hidden="true"></i>Add other work</a>
</div>

<?php if (!$admin && ($own = maintenance_own_recent($id))): ?>
    <h2 class="section-title">Your recent entries</h2>
    <p class="small text-body-secondary mb-2">You can fix these for <?= MAINT_STAFF_EDIT_HOURS ?> hours after saving. After that, ask the admin.</p>
    <div class="list-group mt-hist mb-4">
        <?php foreach ($own as $m): ?>
            <a href="<?= e(url('cars/maintenance.php?id=' . $m['id'])) ?>" class="list-group-item list-group-item-action py-2">
                <div class="d-flex justify-content-between gap-2">
                    <span class="fw-semibold"><?= e(maintenance_record_label($m)) ?></span>
                    <span class="small text-body-secondary">Edit <i class="bi bi-chevron-right" aria-hidden="true"></i></span>
                </div>
                <div class="meta"><?= e(format_date($m['service_date'])) ?>, <?= number_format((int) $m['mileage']) ?> km</div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($admin): ?>

    <!-- History -->
    <div class="d-flex justify-content-between align-items-baseline">
        <h2 class="section-title">Maintenance history</h2>
        <small class="text-body-secondary"><?= $totals['count'] ?> record<?= $totals['count'] === 1 ? '' : 's' ?>, <?= money($totals['all']) ?> total</small>
    </div>
    <div class="chips mb-2">
        <a href="?id=<?= $id ?>" class="chip <?= $filter === '' ? 'active' : '' ?>">All</a>
        <?php foreach (maintenance_types() as $key => $label): ?>
            <a href="?id=<?= $id ?>&amp;type=<?= e($key) ?>" class="chip <?= $filter === $key ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <?php if (!$history): ?>
        <p class="text-body-secondary small mb-4"><?= $filter ? 'No records of this type.' : 'No maintenance recorded yet.' ?></p>
    <?php else: ?>
        <div class="list-group mt-hist mb-4">
            <?php foreach ($history as $m): ?>
                <a href="<?= e(url('cars/maintenance.php?id=' . $m['id'])) ?>" class="list-group-item list-group-item-action py-3">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="fw-semibold"><?= e(maintenance_record_label($m)) ?></span>
                        <span class="cost"><?= money($m['cost']) ?></span>
                    </div>
                    <div class="meta">
                        <?= e(format_date($m['service_date'])) ?>, <?= number_format((int) $m['mileage']) ?> km<?= $m['workshop'] ? ', ' . e($m['workshop']) : '' ?>
                        <?php if ($m['interval_km'] || $m['interval_months']): ?>
                            <br>Every <?= $m['interval_km'] ? number_format((int) $m['interval_km']) . ' km' : '' ?><?= $m['interval_km'] && $m['interval_months'] ? ' or ' : '' ?><?= $m['interval_months'] ? (int) $m['interval_months'] . ' months' : '' ?>
                        <?php endif; ?>
                        <?= $m['receipt_file'] ? ' <i class="bi bi-paperclip" aria-label="Has receipt"></i>' : '' ?>
                    </div>
                    <?php if ($m['parts']): ?><div class="extra"><span class="text-body-secondary">Parts:</span> <?= e($m['parts']) ?></div><?php endif; ?>
                    <?php if ($m['notes']): ?><div class="extra text-body-secondary"><?= e($m['notes']) ?></div><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php if ($admin): ?>
    <!-- Running costs and profit (admin) -->
    <div class="d-flex justify-content-between align-items-baseline" id="expenses">
        <h2 class="section-title">Running costs</h2>
        <small class="text-body-secondary">insurance, road tax, loan, parking …</small>
    </div>
    <div class="card mb-3"><div class="card-body">
        <div class="row g-2 mb-3 text-center">
            <div class="col-6 col-md-3"><div class="small text-body-secondary">Earned</div><div class="fw-semibold"><?= money($income) ?></div></div>
            <div class="col-6 col-md-3"><div class="small text-body-secondary">Maintenance</div><div class="fw-semibold">− <?= money($totals['all']) ?></div></div>
            <div class="col-6 col-md-3"><div class="small text-body-secondary">Other costs</div><div class="fw-semibold">− <?= money($expenseTotal) ?></div></div>
            <div class="col-6 col-md-3"><div class="small text-body-secondary">Profit so far</div><div class="fw-bold <?= $income - $totals['all'] - $expenseTotal < 0 ? 'text-danger' : 'text-success' ?>"><?= money($income - $totals['all'] - $expenseTotal) ?></div></div>
        </div>
        <form method="post" action="<?= e(url('cars/expenses.php')) ?>" enctype="multipart/form-data" class="row g-2 mb-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add"><input type="hidden" name="car_id" value="<?= $id ?>">
            <div class="col-6 col-md-3"><select class="form-select" name="category" aria-label="Category"><?php foreach (expense_categories() as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="col-6 col-md-2"><input class="form-control" name="amount" placeholder="RM" inputmode="decimal" required aria-label="Amount"></div>
            <div class="col-6 col-md-2"><input class="form-control" type="date" name="expense_date" value="<?= e(today()) ?>" max="<?= e(today()) ?>" required aria-label="Date"></div>
            <div class="col-6 col-md-5"><input class="form-control" name="note" placeholder="Note (optional)" maxlength="255" aria-label="Note"></div>
            <div class="col-8 col-md-9"><input class="form-control" type="file" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf" aria-label="Receipt (optional)"></div>
            <div class="col-4 col-md-3"><button class="btn btn-outline-primary w-100">Add cost</button></div>
        </form>
        <?php if (!$expenses): ?>
            <p class="small text-body-secondary mb-0">No costs recorded yet. Record insurance and road tax payments here to see profit per car in Reports.</p>
        <?php else: ?>
            <div class="list-group">
                <?php foreach ($expenses as $ex): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                        <div class="min-w-0">
                            <div class="fw-semibold"><?= e(expense_categories()[$ex['category']] ?? $ex['category']) ?> <small class="text-body-secondary fw-normal"><?= e(format_date($ex['expense_date'])) ?></small></div>
                            <div class="small text-body-secondary"><?= e((string) $ex['note']) ?><?= $ex['receipt_file'] ? ' <a href="' . e(upload_url($ex['receipt_file'])) . '" target="_blank" rel="noopener"><i class="bi bi-paperclip" aria-hidden="true"></i>receipt</a>' : '' ?></div>
                        </div>
                        <div class="text-end">
                            <div class="fw-semibold text-nowrap"><?= money($ex['amount']) ?></div>
                            <form method="post" action="<?= e(url('cars/expenses.php')) ?>" onsubmit="return confirm('Delete this cost?')">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $ex['id'] ?>">
                                <button class="btn btn-link btn-sm p-0 text-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div></div>
<?php endif; ?>

<h2 class="section-title">Upcoming and ongoing bookings</h2>
<?php if (!$upcoming): ?>
    <p class="text-body-secondary small">None.</p>
<?php else: ?>
    <div class="list-group mb-4">
        <?php foreach ($upcoming as $b): ?>
            <a href="<?= e(url('bookings/view.php?id=' . $b['id'])) ?>" class="list-group-item list-group-item-action booking-row bs-<?= e($b['status']) ?>">
                <div class="d-flex justify-content-between gap-2"><span class="when"><?= e(format_range($b['pickup_at'], $b['return_at'])) ?></span><?= status_badge($b['status'], $b['return_at']) ?></div>
                <small class="text-body-secondary">#<?= $b['id'] ?>, <?= e($b['full_name']) ?></small>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
