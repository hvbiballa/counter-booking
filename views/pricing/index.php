<?php
require APP_ROOT . '/views/layout/header.php';
?>
<h1 class="page-title mb-1">Pricing</h1>
<p class="text-body-secondary small mb-3">
    Same prices for all cars. The system charges the cheapest combination of tiers that covers the booked hours.
    Km included follow the hours booked: between two tiers they go up in proportion, and longer rentals get the longest tier's km for each full block, plus the hours left over. The shortest tier is also the shortest rental (now <?= e(format_hours(min_rental_hours($tiers))) ?>). Changes apply to new bookings only, and update the
    <a href="<?= e(url('terms.php')) ?>">terms of use</a> straight away.
</p>

<?= error_box($errors) ?>
<?php if ($kmWarnings): ?><div class="alert alert-warning"><?= implode('<br>', array_map('e', $kmWarnings)) ?></div><?php endif; ?>

<div class="card mb-3">
    <div class="card-body">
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

<div class="card">
    <div class="card-body">
        <h2 class="h6">Price calculator</h2>
        <form class="row g-2 mb-2">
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
