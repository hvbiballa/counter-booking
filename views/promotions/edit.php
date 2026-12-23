<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url('promotions/index.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back"><i class="bi bi-arrow-left fs-5"></i></a>
    <h1 class="page-title"><?= e($title) ?></h1>
</div>

<div class="card">
    <div class="card-body">
        <?= error_box($errors) ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="code">Promo code</label>
                    <input class="form-control text-uppercase" id="code" name="code" value="<?= e($promo['code']) ?>" autocapitalize="characters" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="name">Name</label>
                    <input class="form-control" id="name" name="name" autocomplete="off" value="<?= e($promo['name']) ?>" placeholder="e.g. Merdeka promo" required>
                </div>
                <div class="col-6">
                    <label class="form-label" for="type">Discount type</label>
                    <select class="form-select" id="type" name="type">
                        <option value="percent" <?= $promo['type'] === 'percent' ? 'selected' : '' ?>>Percent (%)</option>
                        <option value="fixed" <?= $promo['type'] === 'fixed' ? 'selected' : '' ?>>Fixed amount (RM)</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label" for="value">Value</label>
                    <input class="form-control" id="value" name="value" value="<?= e($promo['value']) ?>" inputmode="decimal" required>
                </div>
                <div class="col-6">
                    <label class="form-label" for="start_date">Valid from</label>
                    <input class="form-control" type="date" id="start_date" name="start_date" value="<?= e($promo['start_date']) ?>" required>
                </div>
                <div class="col-6">
                    <label class="form-label" for="end_date">Valid until</label>
                    <input class="form-control" type="date" id="end_date" name="end_date" value="<?= e($promo['end_date']) ?>" required>
                </div>
                <div class="col-12"><div class="form-text mt-0">Checked against the booking's pickup date.</div></div>
                <div class="col-6">
                    <label class="form-label" for="max_uses">Max total uses</label>
                    <input class="form-control" id="max_uses" name="max_uses" value="<?= e($promo['max_uses']) ?>" inputmode="numeric" placeholder="Unlimited">
                </div>
                <div class="col-6">
                    <label class="form-label" for="max_uses_per_customer">Max uses per customer</label>
                    <input class="form-control" id="max_uses_per_customer" name="max_uses_per_customer" value="<?= e($promo['max_uses_per_customer']) ?>" inputmode="numeric" placeholder="Unlimited">
                </div>
                <div class="col-12"><div class="form-text mt-0">Leave empty for unlimited. Cancelled bookings don't count as uses.</div></div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" <?= $promo['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary w-100"><?= $isEdit ? 'Save changes' : 'Add promo' ?></button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
