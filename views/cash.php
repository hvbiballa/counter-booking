<?php
require APP_ROOT . '/views/layout/header.php';
?>
<h1 class="page-title mb-1">Cash close</h1>
<p class="text-body-secondary small mb-3">At the end of the day, count the cash in the drawer and enter it here.</p>

<form class="d-flex gap-2 mb-3" style="max-width: 320px">
    <input class="form-control" type="date" name="date" value="<?= e($date) ?>" max="<?= e(today()) ?>" aria-label="Day" onchange="this.form.submit()">
</form>

<div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between align-items-baseline">
        <h2 class="section-title mb-0">Cash recorded <?= $date === today() ? 'today' : 'on ' . e(format_date($date)) ?></h2>
        <span class="fs-4 fw-bold"><?= money($expected) ?></span>
    </div>
    <?php if (!$items): ?>
        <p class="small text-body-secondary mb-0 mt-2">No cash payments recorded.</p>
    <?php else: ?>
        <div class="list-group list-group-flush mt-2">
            <?php foreach ($items as $it): ?>
                <a class="list-group-item list-group-item-action d-flex justify-content-between px-0" href="<?= e(url('bookings/view.php?id=' . $it['booking_id'])) ?>">
                    <span class="small"><?= e(date('g:i A', strtotime($it['at']))) ?> · #<?= (int) $it['booking_id'] ?> <?= e($it['full_name']) ?> · <?= e(payment_kinds()[$it['what']] ?? charge_types()[$it['what']] ?? $it['what']) ?><?= $it['by_name'] ? ' · ' . e($it['by_name']) : '' ?></span>
                    <span class="fw-semibold"><?= money($it['amount']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div></div>

<?php foreach ($closes as $cc): $diff = (float) $cc['counted'] - (float) $cc['expected']; ?>
    <div class="alert <?= abs($diff) < 0.01 ? 'alert-success' : 'alert-warning' ?> py-2">
        Closed by <?= e($cc['by_name']) ?> at <?= e(date('g:i A', strtotime($cc['created_at']))) ?>: counted <?= money($cc['counted']) ?>,
        system <?= money($cc['expected']) ?><?= abs($diff) < 0.01 ? ' – matched.' : ' – difference ' . money_diff($diff) . '.' ?>
        <?= $cc['note'] ? '<div class="small">' . e($cc['note']) . '</div>' : '' ?>
    </div>
<?php endforeach; ?>

<div class="card mb-4"><div class="card-body">
    <h2 class="section-title"><?= $closes ? 'Count again' : 'Close the cash' ?></h2>
    <?= error_box($errors) ?>
    <form method="post" class="row g-2">
        <?= csrf_field() ?>
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <div class="col-sm-4"><label class="form-label" for="counted">Cash counted (RM)</label>
            <input class="form-control form-control-lg" id="counted" name="counted" value="<?= e($counted) ?>" inputmode="decimal" required></div>
        <div class="col-sm-8"><label class="form-label" for="note">Note <span class="optional">(needed if it doesn't match)</span></label>
            <input class="form-control form-control-lg" id="note" name="note" value="<?= e($note) ?>" maxlength="255" placeholder="e.g. RM10 change given from own pocket"></div>
        <div class="col-12"><button class="btn btn-primary btn-lg w-100">Save count</button></div>
    </form>
</div></div>

<?php if ($history): ?>
    <h2 class="section-title">Recent closes <small class="text-body-secondary fw-normal">admin</small></h2>
    <div class="list-group mb-4">
        <?php foreach ($history as $h): $diff = (float) $h['counted'] - (float) $h['expected']; ?>
            <a class="list-group-item list-group-item-action d-flex justify-content-between" href="?date=<?= e($h['close_date']) ?>">
                <span><?= e(format_date($h['close_date'])) ?> <small class="text-body-secondary"><?= e($h['by_name']) ?></small></span>
                <span class="<?= abs($diff) < 0.01 ? 'text-success' : 'text-danger fw-semibold' ?>"><?= abs($diff) < 0.01 ? 'Matched' : money_diff($diff) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
