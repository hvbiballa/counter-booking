<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). How long backups are kept.
?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Keep backups for</h2>
        <div class="row g-3"><?= $num('backup_keep_days', '', 'days') ?></div>
        <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" id="backup_files" name="backup_files" <?= $chk('backup_files') ?>>
            <label class="form-check-label" for="backup_files">Also back up uploaded files <small class="d-block text-body-secondary">IC and licence copies, receipts, car photos. Saved when something changed; the newest <?= FILE_BACKUPS_KEPT ?> are kept.</small></label>
        </div>
    </div></div>
