<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url($back)) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back"><i class="bi bi-arrow-left fs-5"></i></a>
    <h1 class="page-title"><?= e($title) ?></h1>
</div>

<div class="card">
    <div class="card-body">
        <?= error_box($errors) ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="full_name">Full name</label>
                    <input class="form-control" id="full_name" name="full_name" autocomplete="off" value="<?= e($cust['full_name']) ?>" required>
                </div>
                <div class="col-5 col-sm-4">
                    <label class="form-label" for="id_type">ID type</label>
                    <select class="form-select" id="id_type" name="id_type">
                        <option value="ic" <?= $cust['id_type'] === 'ic' ? 'selected' : '' ?>>IC</option>
                        <option value="passport" <?= $cust['id_type'] === 'passport' ? 'selected' : '' ?>>Passport</option>
                    </select>
                </div>
                <div class="col-7 col-sm-8">
                    <label class="form-label" for="id_number">IC / passport no.</label>
                    <input class="form-control text-uppercase" id="id_number" name="id_number" autocomplete="off" value="<?= e($cust['id_number']) ?>" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="phone">Phone</label>
                    <input class="form-control" type="tel" id="phone" name="phone" autocomplete="off" value="<?= e($cust['phone']) ?>" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="license_expiry">Driving licence expiry</label>
                    <input class="form-control" type="date" id="license_expiry" name="license_expiry" value="<?= e($cust['license_expiry']) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="email">Email <span class="text-body-secondary">(optional, for automatic reminders and receipts)</span></label>
                    <input class="form-control" type="email" id="email" name="email" autocomplete="off" value="<?= e((string) $cust['email']) ?>">
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="ic_upload">IC / passport copy <span class="text-body-secondary">(optional)</span></label>
                    <input class="form-control" type="file" id="ic_upload" name="ic_upload" accept="image/jpeg,image/png,image/webp,application/pdf" capture="environment">
                    <?php if (!empty($cust['ic_file'])): ?><div class="form-text"><a href="<?= e(upload_url($cust['ic_file'])) ?>" target="_blank" rel="noopener">Current copy</a>; choose a file to replace it.</div><?php endif; ?>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="license_upload">Driving licence copy <span class="text-body-secondary">(optional)</span></label>
                    <input class="form-control" type="file" id="license_upload" name="license_upload" accept="image/jpeg,image/png,image/webp,application/pdf" capture="environment">
                    <?php if (!empty($cust['license_file'])): ?><div class="form-text"><a href="<?= e(upload_url($cust['license_file'])) ?>" target="_blank" rel="noopener">Current copy</a>; choose a file to replace it.</div><?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="form-label" for="faculty">Faculty <span class="text-body-secondary">(optional)</span></label>
                    <input class="form-control" id="faculty" name="faculty" value="<?= e($cust['faculty']) ?>">
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="emergency_name">Emergency contact name <span class="text-body-secondary">(optional)</span></label>
                    <input class="form-control" id="emergency_name" name="emergency_name" autocomplete="off" value="<?= e($cust['emergency_name']) ?>">
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="emergency_phone">Emergency contact phone <span class="text-body-secondary">(optional)</span></label>
                    <input class="form-control" type="tel" id="emergency_phone" name="emergency_phone" autocomplete="off" value="<?= e($cust['emergency_phone']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="notes">Notes <span class="text-body-secondary">(optional, seen by all staff)</span></label>
                    <textarea class="form-control" id="notes" name="notes" rows="3" maxlength="1000" placeholder="e.g. Prefers the Myvi. Call before pickup."><?= e((string) $cust['notes']) ?></textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary w-100"><?= $isEdit ? 'Save changes' : ($next ? 'Add and continue booking' : 'Add customer') ?></button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
