<?php
require APP_ROOT . '/views/layout/header.php';
?>
<style>
    .act-row { display: flex; gap: .75rem; align-items: flex-start; padding: .7rem 1rem; }
    .act-row .ic { width: 32px; height: 32px; border-radius: 50%; background: var(--paper); display: flex; align-items: center; justify-content: center; flex: 0 0 auto; color: var(--muted); }
    .act-row.failed .ic { background: var(--brick-tint); color: var(--brick); }
    .act-row .time { font-family: inherit; font-weight: 600; white-space: nowrap; }
    .act-row .meta { font-size: .8rem; color: var(--muted); }
    .act-day { font-weight: 600; font-size: .9rem; color: var(--muted); padding: .9rem 0 .35rem; }
</style>

<div class="d-flex align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="page-title">Activity</h1>
        <div class="text-body-secondary small"><?= e(format_date($from)) ?><?= $from !== $to ? ' – ' . e(format_date($to)) : '' ?></div>
    </div>
</div>

<form class="card mb-3"><div class="card-body">
    <div class="row g-2">
        <div class="col-6 col-md-3">
            <label class="form-label small mb-1" for="user">Person</label>
            <select class="form-select" id="user" name="user">
                <option value="">Everyone</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $userId === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?><?= $u['is_active'] ? '' : ' (inactive)' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small mb-1" for="group">Type</label>
            <select class="form-select" id="group" name="group">
                <option value="">All actions</option>
                <?php foreach (activity_groups() as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $group === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1" for="from">From</label>
            <input class="form-control" type="date" id="from" name="from" value="<?= e($from) ?>">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1" for="to">To</label>
            <input class="form-control" type="date" id="to" name="to" value="<?= e($to) ?>">
        </div>
        <div class="col-12 col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Show</button>
        </div>
        <div class="col-12">
            <input class="form-control" type="search" name="q" value="<?= e($search) ?>" placeholder="Search, e.g. a customer name, plate or booking #12" aria-label="Search activity">
        </div>
    </div>
</div></form>

<?php if ($summary || $failedUnknown): ?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">By person</h2>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr class="small text-body-secondary"><th class="fw-normal">Person</th><th class="fw-normal text-end">Actions</th><th class="fw-normal text-end">Bookings</th><th class="fw-normal text-end">Payments</th><th class="fw-normal text-end">Failed logins</th><th class="fw-normal text-end">Last active</th></tr></thead>
                <tbody>
                <?php foreach ($summary as $s): ?>
                    <tr>
                        <td><a href="?<?= e(http_build_query(['user' => $s['id'], 'group' => $group, 'from' => $from, 'to' => $to])) ?>"><?= e($s['name']) ?></a></td>
                        <td class="text-end"><?= (int) $s['n'] ?></td>
                        <td class="text-end"><?= (int) $s['bookings'] ?></td>
                        <td class="text-end"><?= (int) $s['payments'] ?></td>
                        <td class="text-end <?= (int) $s['failed'] ? 'text-danger fw-semibold' : '' ?>"><?= (int) $s['failed'] ?></td>
                        <td class="text-end text-nowrap"><?= e(format_dt_short($s['last_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($failedUnknown): ?>
            <p class="small text-danger mb-0 mt-2"><i class="bi bi-shield-exclamation" aria-hidden="true"></i>
                <?= $failedUnknown ?> failed login<?= $failedUnknown === 1 ? '' : 's' ?> with an unknown username in this period.</p>
        <?php endif; ?>
    </div></div>
<?php endif; ?>

<?php if (!$rows): ?>
    <?= empty_state('bi-clock-history', 'No activity matches these filters.') ?>
<?php else: ?>
    <?php $day = null; ?>
    <?php foreach ($rows as $r):
        $d = substr($r['created_at'], 0, 10);
        if ($d !== $day):
            if ($day !== null) echo '</div>';
            $day = $d; ?>
            <div class="act-day"><?= e($d === today() ? 'Today' : ($d === date('Y-m-d', strtotime('-1 day')) ? 'Yesterday' : date('l, j F Y', strtotime($d)))) ?></div>
            <div class="list-group">
        <?php endif;
        [$label, $icon] = $actionsMeta[$r['action']] ?? [$r['action'], 'bi-dot'];
        $link = activity_entity_url($r['entity_type'], $r['entity_id'] !== null ? (int) $r['entity_id'] : null);
        $who  = $r['user_name'] ?? (['system' => 'System (automatic)', 'customer' => 'Customer (online)'][$r['user_id'] === null ? (string) $r['username'] : ''] ?? ($r['username'] ? '"' . $r['username'] . '"' : 'Unknown'));
        ?>
        <div class="list-group-item act-row <?= $r['action'] === 'auth.login_failed' ? 'failed' : '' ?>">
            <span class="ic"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></span>
            <div class="flex-grow-1 min-w-0">
                <div><strong><?= e($who) ?></strong> <span class="text-body-secondary"><?= e(strtolower($label)) ?></span></div>
                <?php if (strcasecmp(trim($r['summary']), $label) !== 0): ?>
                    <div class="small text-break">
                        <?= $link ? '<a href="' . e($link) . '">' . e($r['summary']) . '</a>' : e($r['summary']) ?>
                    </div>
                <?php endif; ?>
                <div class="meta"><?= $r['ip'] ? 'IP ' . e($r['ip']) : '' ?></div>
            </div>
            <span class="time"><?= e(date('g:i A', strtotime($r['created_at']))) ?></span>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= pagination($p) ?>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
