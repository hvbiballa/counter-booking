<?php
require APP_ROOT . '/views/layout/header.php';
?>
<h1 class="page-title mb-1">Pricing</h1>
<p class="text-body-secondary small mb-3">
    Every car is in a price group, and each group has its own packages and fees. Changes apply to new bookings only, and update the <a href="<?= e(url('terms.php')) ?>">terms of use</a> straight away.
</p>
<nav class="todo-chips mb-3" aria-label="Price groups">
    <?php foreach ($groups as $g): ?><a href="<?= e(url('pricing/index.php?group=' . $g['id'])) ?>" <?= (int) $g['id'] === $gid ? 'class="active" aria-current="page"' : '' ?>><?= e($g['name']) ?></a><?php endforeach; ?>
</nav>
<?php if ($outdated): ?><div class="alert alert-warning">Your terms of use still say: <?= e(implode('; ', $outdated)) ?>. <a href="<?= e(url('terms/edit.php')) ?>">Change the text</a></div><?php endif; ?>
<?= error_box($errors) ?>
<?php if ($kmWarnings): ?><div class="alert alert-warning"><?= implode('<br>', array_map('e', $kmWarnings)) ?></div><?php endif; ?>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="section-title">Packages<?= count($groups) > 1 ? ' for ' . e($group['name']) : '' ?></h2>
        <p class="small text-body-secondary">The cheapest mix of packages that covers the hours is charged. Km between two packages go up in proportion. The shortest package is the shortest rental (now <?= e(format_hours(min_rental_hours($tiers))) ?>).</p>
        <div class="row g-2 small text-body-secondary mb-1">
            <div class="col-4 col-sm-2">Hours</div>
            <div class="col-4 col-sm-3">Price (RM)</div>
            <div class="col-4 col-sm-3">Km included</div>
        </div>
        <?php foreach ($tiers as $t): ?>
            <form method="post" class="row g-2 align-items-center mb-3 mb-sm-2 pb-3 pb-sm-0 border-bottom border-sm-0 tier-row">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <div class="col-4 col-sm-2">
                    <input class="form-control" name="hours" value="<?= e($t['hours']) ?>" inputmode="numeric" aria-label="Hours">
                </div>
                <div class="col-4 col-sm-3">
                    <input class="form-control" name="price" value="<?= e($t['price']) ?>" inputmode="decimal" aria-label="Price in RM">
                </div>
                <div class="col-4 col-sm-3">
                    <input class="form-control" name="km_included" value="<?= e($t['km_included']) ?>" inputmode="numeric" aria-label="Km included">
                </div>
                <div class="col-12 col-sm-4 d-flex gap-2 align-items-center">
                    <span class="small text-body-secondary flex-grow-1 text-nowrap"><?= number_format((int) $t['km_included'] / max(1, (int) $t['hours']), 1) ?> km/h avg</span>
                    <button class="btn btn-outline-primary" name="action" value="save">Save</button>
                    <button class="btn btn-outline-danger" name="action" value="delete">Delete</button>
                </div>
            </form>
        <?php endforeach; ?>

        <h2 class="h6 mt-3">Add tier</h2>
        <form method="post" class="row g-2">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <div class="col-4 col-sm-2"><input class="form-control" name="hours" placeholder="Hours" inputmode="numeric" required aria-label="Hours"></div>
            <div class="col-4 col-sm-3"><input class="form-control" name="price" placeholder="RM" inputmode="decimal" required aria-label="Price in RM"></div>
            <div class="col-4 col-sm-3"><input class="form-control" name="km_included" placeholder="km" inputmode="numeric" required aria-label="Km included"></div>
            <div class="col-12 col-sm-4"><button class="btn btn-primary w-100">Add tier</button></div>
        </form>
    </div>
</div>

<?php $gv = fn(string $k) => e((string) ($typed[$k] ?? $group[$k]));
$rm = fn(string $k, string $label, string $unit) => '<div class="col-sm-6"><label class="form-label" for="' . $k . '">' . e($label) . '</label><div class="input-group"><span class="input-group-text">RM</span><input class="form-control" id="' . $k . '" name="' . $k . '" value="' . $gv($k) . '" inputmode="decimal" required><span class="input-group-text">' . e($unit) . '</span></div></div>'; ?>
<div class="card mb-3">
    <div class="card-body">
        <h2 class="section-title">Name and fees</h2>
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="group_save">
            <div class="col-12"><label class="form-label" for="g_name">Group name</label>
                <input class="form-control" id="g_name" name="name" value="<?= $gv('name') ?>" maxlength="60" required>
                <div class="form-text">Customers see this name.</div></div>
            <?= $rm('late_fee', 'Late return', 'per full hour') ?>
            <?= $rm('extension_rate', 'Extra time (extending a rental)', 'per hour') ?>
            <?= $rm('extra_km_rate1', 'Extra distance, first part', 'per km') ?>
            <div class="col-sm-6"><label class="form-label" for="extra_km_first">The first part is</label>
                <div class="input-group"><input class="form-control" id="extra_km_first" name="extra_km_first" value="<?= $gv('extra_km_first') ?>" inputmode="numeric" required><span class="input-group-text">km</span></div></div>
            <?= $rm('extra_km_rate2', 'Extra distance after that', 'per km') ?>
            <div class="col-12"><button class="btn btn-primary">Save name and fees</button></div>
        </form>
    </div>
</div>

<?php if (count($groups) > 1): ?>
<div class="card mb-3">
    <div class="card-body">
        <h2 class="section-title">Cars in <?= e($group['name']) ?></h2>
        <p><?= $mine ? e(implode(', ', array_map(fn($c) => $c['nickname'] . ' (' . $c['plate_no'] . ')', $mine))) : 'No cars yet.' ?></p>
        <?php if ($others): ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="group_cars">
            <fieldset class="mb-3"><legend class="form-label fs-6">Move here from other groups</legend>
            <?php foreach ($others as $c): ?>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="cars[]" value="<?= (int) $c['id'] ?>" id="car<?= (int) $c['id'] ?>">
                    <label class="form-check-label" for="car<?= (int) $c['id'] ?>"><?= e($c['nickname']) ?> (<?= e($c['plate_no']) ?>) <span class="text-body-secondary small">now <?= e($groups[$c['price_group_id']]['name']) ?></span></label></div>
            <?php endforeach; ?></fieldset>
            <button class="btn btn-outline-primary">Move to <?= e($group['name']) ?></button>
        </form>
        <?php endif; ?>
        <?php if ($gid !== PRICE_GROUP_STANDARD && !$mine): ?>
        <form method="post" class="mt-3"><?= csrf_field() ?><button class="btn btn-outline-danger" name="action" value="group_delete">Delete this group</button></form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="section-title">Add a price group</h2>
        <form method="post" class="row g-2">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="group_add">
            <div class="col-8"><input class="form-control" name="name" maxlength="60" placeholder="e.g. SUV" required aria-label="Name of the new group"></div>
            <div class="col-4"><button class="btn btn-outline-primary w-100">Add</button></div>
        </form>
        <div class="form-text">Starts as a copy of <?= e($group['name']) ?>.</div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h6">Price calculator</h2>
        <form class="row g-2 mb-2">
            <input type="hidden" name="group" value="<?= $gid ?>">
            <div class="col-8"><input class="form-control" name="calc" value="<?= e(get('calc')) ?>" placeholder="Duration in hours" inputmode="numeric" aria-label="Duration in hours"></div>
            <div class="col-4"><button class="btn btn-outline-secondary w-100">Calculate</button></div>
        </form>
        <?php if ($calcErr): ?><div class="text-danger small"><?= e($calcErr) ?></div><?php endif; ?>
        <?php if ($calc): ?>
            <div class="fs-5 fw-semibold"><?= money($calc['price']) ?> <span class="fs-6 fw-normal text-body-secondary">with <?= number_format($calc['km_allowance']) ?> km allowance</span></div>
            <div class="text-body-secondary small">
                <?= e($calc['breakdown']) ?>
                <?php if ($calc['covered_hours'] > $calcHours): ?>
                    (covers <?= $calc['covered_hours'] ?>h, cheaper than exact <?= $calcHours ?>h)
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
