<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="page-title">Customers</h1>
    <a href="<?= e(url('customers/edit.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>New customer</a>
</div>

<form class="row g-2 mb-2">
    <input type="hidden" name="f" value="<?= e($filter) ?>">
    <div class="col-12 col-sm-8">
        <div class="input-group">
            <input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Name, IC/passport or phone" type="search" aria-label="Search customers">
            <button class="btn btn-outline-secondary" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <select class="form-select" name="sort" aria-label="Sort by" onchange="this.form.submit()">
            <?php foreach ($sorts as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $sort === $k ? 'selected' : '' ?>>Sort: <?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<div class="chips chips-wrap mb-3">
    <?php foreach ($filters as $k => $label): $n = (int) ($counts[$k] ?? 0); ?>
        <a href="<?= e($query(['f' => $k, 'page' => null])) ?>" class="chip <?= $filter === $k ? 'active' : '' ?> <?= in_array($k, ['owes', 'flagged', 'license'], true) && $n ? 'chip-warn' : '' ?>">
            <?= e($label) ?><span class="chip-n"><?= $n ?></span>
        </a>
    <?php endforeach; ?>
</div>

<?php if (!$customers): ?>
    <?= $search !== ''
        ? empty_state('bi-search', 'No customer matches "' . $search . '".', 'Add as new customer', 'customers/edit.php')
        : ($filter !== 'all'
            ? empty_state('bi-check2-circle', 'No customers in "' . $filters[$filter] . '".')
            : empty_state('bi-person-vcard', 'No customers yet.', 'New customer', 'customers/edit.php')) ?>
<?php endif; ?>

<div class="list-group">
    <?php foreach ($customers as $c):
        [$lic, $licDays] = license_state($c['license_expiry']);
        $flags = customer_flags($c);
        $bookingsN = (int) $c['bookings']; ?>
        <a href="<?= e(url('customers/view.php?id=' . $c['id'])) ?>" class="list-group-item list-group-item-action py-3 cust-row">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="min-w-0">
                    <div class="fw-semibold text-truncate"><?= e($c['full_name']) ?><?= $c['notes'] ? ' <i class="bi bi-sticky text-body-secondary" title="Has notes" aria-label="Has notes"></i>' : '' ?></div>
                    <small class="text-body-secondary"><?= strtoupper(e($c['id_type'])) ?> <?= e($c['id_number']) ?>, <?= e($c['phone']) ?></small>
                </div>
                <div class="d-flex flex-wrap justify-content-end gap-1">
                    <?php if ((int) $c['out_overdue']): ?>
                        <span class="status st-overdue">Overdue</span>
                    <?php elseif ((int) $c['out_now']): ?>
                        <span class="status st-ongoing">Out now</span>
                    <?php endif; ?>
                    <?php if ((int) $c['today_n']): ?>
                        <span class="status st-confirmed">Pickup today</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="cust-meta">
                <?php if ($bookingsN):
                    $meta = [$bookingsN . ' booking' . ($bookingsN === 1 ? '' : 's')];
                    if ($c['last_visit']) {
                        $meta[] = 'last visit ' . ago($c['last_visit']);
                    }
                    if ($c['avg_rating'] !== null) {
                        $meta[] = rtrim(rtrim((string) $c['avg_rating'], '0'), '.') . '★';
                    }
                    if ($admin && (float) $c['total_value'] > 0) {
                        $meta[] = money($c['total_value']);
                    } ?>
                    <?= e(implode(', ', $meta)) ?>
                <?php else: ?>
                    No bookings yet, added <?= e(ago($c['created_at'])) ?>
                <?php endif; ?>
            </div>
            <?php if ((float) $c['owed'] > 0 || $lic !== 'ok' || $flags): ?>
                <div class="d-flex flex-wrap gap-1 mt-1">
                    <?php if ((float) $c['owed'] > 0): ?>
                        <span class="status st-no_show">Owes <?= money($c['owed']) ?></span>
                    <?php endif; ?>
                    <?php if ($lic === 'expired'): ?>
                        <span class="status st-no_show">Licence expired</span>
                    <?php elseif ($lic === 'soon'): ?>
                        <span class="status st-ongoing">Licence expires <?= $licDays === 0 ? 'today' : 'in ' . $licDays . ' day' . ($licDays === 1 ? '' : 's') ?></span>
                    <?php endif; ?>
                    <?php if ($flags): ?>
                        <span class="status st-flag"><i class="bi bi-flag-fill" aria-hidden="true"></i><?= e(implode(', ', $flags)) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
<?= pagination($p) ?>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
