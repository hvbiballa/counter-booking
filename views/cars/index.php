<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="page-title">Cars</h1>
    <?php if ($admin): ?>
        <a href="<?= e(url('cars/edit.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Add car</a>
    <?php endif; ?>
</div>

<div class="chips mb-3">
    <?php foreach (['' => 'In use'] + array_map(fn($s) => $s[0], car_statuses()) as $key => $label): ?>
        <a href="?status=<?= e($key) ?>" class="chip <?= $status === $key ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$cars): ?>
    <?= $status === '' ? empty_state('bi-car-front', $admin ? 'No cars yet. Add your first car to start taking bookings.' : 'No cars yet. The admin adds cars.', $admin ? 'Add car' : null, $admin ? 'cars/edit.php' : null) : empty_state('bi-car-front', 'No cars with this status.') ?>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($cars as $c): ?>
        <div class="col-sm-6 col-lg-4">
            <a href="<?= e(url('cars/view.php?id=' . $c['id'])) ?>" class="card h-100 text-decoration-none text-body">
                <?php if ($c['photo']): ?>
                    <img src="<?= e(upload_url($c['photo'])) ?>" class="card-img-top car-photo" alt="">
                <?php else: ?>
                    <div class="car-photo car-photo-empty d-flex align-items-center justify-content-center"><?= car_art() ?></div>
                <?php endif; ?>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-semibold"><?= e($c['nickname']) ?></div>
                            <small class="text-body-secondary"><?= e($c['model']) ?>, <?= e($c['year']) ?></small>
                        </div>
                        <?= car_status_badge($c['status']) ?>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <span class="plate"><?= e($c['plate_no']) ?></span>
                        <small class="text-body-secondary"><?= number_format((int) $c['current_mileage']) ?> km</small>
                    </div>
                    <?php if (locations_on() && $c['status'] !== 'retired'): ?><div class="small text-body-secondary mt-1"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= e(car_place_now($c)) ?></div><?php endif; ?>
                    <?php if ($c['status'] !== 'retired'): foreach (maintenance_alerts($maint[(int) $c['id']] ?? []) as $a): ?>
                        <div class="mt-2"><?= maintenance_badge($a) ?></div>
                    <?php endforeach; endif; ?>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
