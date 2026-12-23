<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url('staff/index.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back"><i class="bi bi-arrow-left fs-5"></i></a>
    <h1 class="page-title flex-grow-1"><?= e($title) ?></h1>
    <?php if ($isEdit): ?>
        <a href="<?= e(url('activity.php?user=' . $id . '&from=' . date('Y-m-d', strtotime('-30 days')))) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history" aria-hidden="true"></i>Activity</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger py-2"><?= implode('<br>', array_map('e', $errors)) ?></div>
        <?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="name">Full name</label>
                    <input class="form-control" id="name" name="name" autocomplete="off" value="<?= e($staff['name']) ?>" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="username">Username</label>
                    <input class="form-control" id="username" name="username" autocomplete="off" value="<?= e($staff['username']) ?>" autocapitalize="none" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="role">Role</label>
                    <select class="form-select" id="role" name="role" <?= $isSelf ? 'disabled' : '' ?>>
                        <option value="staff" <?= $staff['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                        <option value="admin" <?= $staff['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                    <?php if ($isSelf): ?><div class="form-text">You can't change your own role.</div><?php endif; ?>
                </div>
                <?php if ($isEdit): ?>
                    <div class="col-sm-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
                                   <?= $staff['is_active'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>>
                            <label class="form-check-label" for="is_active">Active (can log in)</label>
                        </div>
                    </div>
                    <?php if (!empty($staff['totp_enabled'])): ?>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="reset_2fa" name="reset_2fa">
                                <label class="form-check-label" for="reset_2fa">Turn off 2-step login <span class="text-body-secondary">(on now; use this if they lost their phone<?= two_step_required($staff) ? '. They set it up again at the next login' : '' ?>)</span></label>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="col-12"><hr class="my-1"></div>
                <div class="col-12">
                    <h2 class="h6 mb-0"><?= $isEdit ? 'Reset password' : 'Password' ?></h2>
                    <?php if ($isEdit): ?><small class="text-body-secondary">Leave empty to keep the current password. A new one logs them out everywhere.</small><?php endif; ?>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="password">New password</label>
                    <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" minlength="8" <?= $isEdit ? '' : 'required' ?>>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="confirm_password">Confirm password</label>
                    <input class="form-control" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="8" <?= $isEdit ? '' : 'required' ?>>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary w-100"><?= $isEdit ? 'Save changes' : 'Create account' ?></button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
