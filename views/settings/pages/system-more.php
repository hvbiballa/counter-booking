<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). Backups and automatic tasks, outside the main form.
?>
<?php
$backups = backup_list();
$cronUrl = app_link('cron.php?key=' . cron_key());
$lastRun = $s['cron_last_run'];
?>
<div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="section-title mb-0">Backups</h2>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="backup_now"><button class="btn btn-outline-primary btn-sm">Back up now</button></form>
    </div>
    <p class="small text-body-secondary">Made daily by the automatic tasks. Download one to your PC now and then. To restore: import the database file in phpMyAdmin; unpack the files backup in the app's folder. They contain customers' IC copies, so keep them private.</p>
    <?php if (!$backups): ?>
        <p class="small text-body-secondary mb-0">No backups yet.</p>
    <?php else: ?>
        <div class="list-group">
            <?php foreach (array_slice($backups, 0, 8) as $b): ?>
                <a class="list-group-item list-group-item-action d-flex justify-content-between" href="<?= e(url('settings/index.php?tab=system')) ?>?download=<?= e(rawurlencode($b['name'])) ?>">
                    <span><i class="bi bi-download" aria-hidden="true"></i> <?= e(date('D j M Y, g:i A', $b['time'])) ?> <small class="text-body-secondary"><?= $b['kind'] === 'files' ? 'uploaded files' : 'database' ?></small></span>
                    <span class="text-body-secondary small"><?= $b['size'] >= 1048576 ? number_format($b['size'] / 1048576, 1) . ' MB' : number_format($b['size'] / 1024) . ' KB' ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div></div>

<div class="card mb-3 <?= $cronOk ? '' : 'border-warning' ?>">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
                <h2 class="section-title mb-1">Automatic tasks</h2>
                <div class="small <?= $cronOk ? 'text-success' : 'text-warning-emphasis' ?>">
                    <?= $lastRun ? 'Last run ' . e(format_dt_short($lastRun)) : 'Never run yet' ?><?= $cronOk ? '' : '. Reminders, alerts, backups and auto-cancel only work when this runs every 15 minutes.' ?>
                </div>
            </div>
            <form method="post" class="d-flex gap-1">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="run_jobs">
                <button class="btn btn-outline-secondary btn-sm">Run now</button>
            </form>
        </div>
        <details class="mt-2 small">
            <summary>How to set it up in cPanel</summary>
            <ol class="mt-2 mb-1">
                <li>cPanel → <strong>Cron Jobs</strong> → Common settings: <strong>Once Per Fifteen Minutes</strong>.</li>
                <li>Command: <code>php <?= e(APP_ROOT) ?>/cron.php &gt;/dev/null 2&gt;&amp;1</code></li>
                <li>Or, if the host only allows web addresses: <code class="text-break"><?= e($cronUrl) ?></code> (keep this link secret).</li>
            </ol>
        </details>
    </div>
</div>
