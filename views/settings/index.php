<?php
require APP_ROOT . '/views/layout/header.php';

if ($tab === ''):
?>
<h1 class="page-title mb-3">Settings</h1>
<?php if ($left): ?>
<div class="card mb-4"><div class="card-body">
    <h2 class="section-title mb-1">Get your site ready</h2>
    <p class="small text-body-secondary mb-2"><?= count($todo) - count($left) ?> of <?= count($todo) ?> done. Still to do:</p>
    <div class="todo-chips"><?php foreach ($left as [, $l, $to]): ?><a href="<?= e(url($to === '' ? 'cars/index.php' : 'settings/index.php?tab=' . $to)) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
</div></div>
<?php endif; ?>
<div class="set-groups">
<?php foreach ($menu as $group => $keys): ?>
    <section><h2 class="section-title"><?= e($group) ?></h2>
        <div class="list-group">
        <?php foreach ($keys as $k): [, $l, $icon, $about] = $pages[$k]; [$st, $tone] = $state[$k] ?? ['', '']; ?>
            <a class="list-group-item list-group-item-action set-item" href="<?= e(url('settings/index.php?tab=' . $k)) ?>">
                <i class="bi <?= $icon ?> set-icon" aria-hidden="true"></i>
                <span class="flex-grow-1 min-w-0"><strong><?= e($l) ?></strong><small><?= e($about) ?></small></span>
                <?php if ($st !== ''): ?><span class="set-state <?= $tone ?>"><?= e($st) ?></span><?php endif; ?>
                <i class="bi bi-chevron-right text-body-secondary" aria-hidden="true"></i></a>
        <?php endforeach; ?>
        </div></section>
<?php endforeach; ?>
</div>
<?php else: $preview = in_array($tab, ['brand', 'home'], true); ?>
<div class="set-cols <?= $preview ? 'has-preview' : '' ?>">
<nav class="set-nav" aria-label="Settings pages">
    <?php foreach ($menu as $group => $keys): ?>
        <span class="set-group"><?= e($group) ?></span>
        <?php foreach ($keys as $k): ?><a href="<?= e(url('settings/index.php?tab=' . $k)) ?>" <?= $k === $tab ? 'class="active" aria-current="page"' : '' ?>><i class="bi <?= $pages[$k][2] ?>" aria-hidden="true"></i><?= e($pages[$k][1]) ?></a><?php endforeach; ?>
    <?php endforeach; ?>
</nav>
<div class="set-body">
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= e(url('settings/index.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back to all settings"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></a>
        <h1 class="page-title"><?= e($pages[$tab][1]) ?></h1>
    </div>
    <?= error_box($errors) ?>
    <?php foreach ($info as $i): ?><div class="alert alert-info"><?= e($i) ?></div><?php endforeach; ?>
    <form method="post" enctype="multipart/form-data" data-guard>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <div class="set-form"><div class="min-w-0"><?php require APP_ROOT . '/views/settings/pages/' . $tab . '.php'; ?></div>
        <?php if ($preview): ?><div class="set-side"><?php require APP_ROOT . '/views/settings/pages/preview.php'; ?></div><?php endif; ?></div>
        <div class="save-bar"><div class="unsaved" role="status">You have changes that aren't saved.</div><button class="btn btn-primary btn-lg">Save</button></div>
    </form>
    <?php if (is_file(APP_ROOT . '/views/settings/pages/' . $tab . '-more.php')) {
        require APP_ROOT . '/views/settings/pages/' . $tab . '-more.php';
    } ?>
</div>
</div>
<?php endif; ?>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
