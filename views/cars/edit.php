<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url($isEdit ? 'cars/view.php?id=' . $id : 'cars/index.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></a>
    <h1 class="page-title"><?= e($title) ?></h1>
</div>

<div class="card mb-3">
    <div class="card-body">
        <?= error_box($errors) ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="nickname">Nickname</label>
                    <input class="form-control" id="nickname" name="nickname" autocomplete="off" value="<?= e($car['nickname']) ?>" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="plate_no">Number plate</label>
                    <input class="form-control text-uppercase" id="plate_no" name="plate_no" value="<?= e($car['plate_no']) ?>" required>
                </div>
                <div class="col-8 col-sm-6">
                    <label class="form-label" for="model">Model</label>
                    <input class="form-control" id="model" name="model" value="<?= e($car['model']) ?>" placeholder="e.g. Perodua Axia" required>
                </div>
                <div class="col-4 col-sm-6">
                    <label class="form-label" for="year">Year</label>
                    <input class="form-control" id="year" name="year" value="<?= e($car['year']) ?>" inputmode="numeric" required>
                </div>
                <div class="col-6">
                    <label class="form-label" for="starting_mileage">Starting mileage (km)</label>
                    <input class="form-control" id="starting_mileage" name="starting_mileage" value="<?= e($car['starting_mileage']) ?>" inputmode="numeric" required>
                </div>
                <div class="col-6">
                    <label class="form-label" for="current_mileage">Current mileage (km)</label>
                    <?php if ($isEdit): ?>
                        <input class="form-control" id="current_mileage" name="current_mileage" value="<?= e($car['current_mileage']) ?>" inputmode="numeric" required>
                        <div class="form-text">Updated automatically at handover, return and maintenance.</div>
                    <?php else: ?>
                        <input class="form-control" id="current_mileage" value="Same as starting" disabled>
                    <?php endif; ?>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <?php foreach (car_statuses() as $key => [$label]): ?>
                            <option value="<?= e($key) ?>" <?= $car['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Maintenance and retired cars cannot be booked.</div>
                </div>
                <?php if (count($groups) > 1): ?>
                <div class="col-sm-6">
                    <label class="form-label" for="price_group_id">Price group</label>
                    <select class="form-select" id="price_group_id" name="price_group_id">
                        <?php foreach ($groups as $g): ?><option value="<?= (int) $g['id'] ?>" <?= (int) $car['price_group_id'] === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option><?php endforeach; ?>
                    </select>
                    <div class="form-text">Counts for new bookings. Set the prices under <a href="<?= e(url('pricing/index.php')) ?>">Pricing</a>.</div>
                </div>
                <?php endif; ?>
                <?php if (locations_on()): ?>
                <div class="col-sm-6">
                    <?= place_field('place', 'Car is at', $car['place'] ?: place_default()) ?>
                    <div class="form-text">Follows each return by itself. Change it when you move the car.</div>
                </div>
                <?php endif; ?>
                <div class="col-6">
                    <label class="form-label" for="road_tax_expiry">Road tax expiry <span class="text-body-secondary">(optional)</span></label>
                    <input class="form-control" type="date" id="road_tax_expiry" name="road_tax_expiry" value="<?= e((string) $car['road_tax_expiry']) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label" for="insurance_expiry">Insurance expiry <span class="text-body-secondary">(optional)</span></label>
                    <input class="form-control" type="date" id="insurance_expiry" name="insurance_expiry" value="<?= e((string) $car['insurance_expiry']) ?>">
                </div>
                <div class="col-12"><div class="form-text mt-0">Reminders start <?= CAR_DOC_WARN_DAYS ?> days before expiry (car page, handover and the morning summary).</div></div>
                <div class="col-sm-6">
                    <label class="form-label" for="photo">Photo</label>
                    <input class="form-control" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">JPG, PNG or WEBP, max 5 MB.</div>
                </div>
                <?php if ($isEdit && $car['photo']): ?>
                    <div class="col-12 d-flex align-items-center gap-3">
                        <img src="<?= e(upload_url($car['photo'])) ?>" alt="" class="car-thumb" style="width:96px;height:64px">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo">
                            <label class="form-check-label" for="remove_photo">Remove photo</label>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="col-12">
                    <button class="btn btn-primary w-100"><?= $isEdit ? 'Save changes' : 'Add car' ?></button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require APP_ROOT . '/views/layout/footer.php'; ?>
