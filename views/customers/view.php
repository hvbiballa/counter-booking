<?php
require APP_ROOT . '/views/layout/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= e(url('customers/index.php')) ?>" class="btn btn-link px-0 text-decoration-none" aria-label="Back to customers"><i class="bi bi-arrow-left fs-5" aria-hidden="true"></i></a>
    <span class="text-body-secondary flex-grow-1">Customers</span>
    <a href="<?= e(url('customers/edit.php?id=' . $id)) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil" aria-hidden="true"></i>Edit</a>
</div>

<?php if ($claimWaiting): ?>
<div class="card mb-3 border-warning"><div class="card-body">
    <h2 class="section-title"><i class="bi bi-person-lock" aria-hidden="true"></i> Asks for an online account</h2>
    <p class="small mb-2">Someone who knows this phone number and the last 4 of the IC asked on <?= e(format_dt_short($claimWaiting['created_at'])) ?>. Send the link only to the number below; whoever opens it can set the password. If the customer didn't ask, decline.</p>
    <form method="post" class="d-flex gap-2">
        <?= csrf_field() ?>
        <button class="btn btn-primary flex-fill" name="action" value="account_link">Approve: make a link for <?= e($cust['phone']) ?></button>
        <button class="btn btn-outline-danger" name="action" value="claim_decline">Decline</button>
    </form>
</div></div>
<?php endif; ?>
<!-- Who, and the verdict -->
<div class="card mb-3 cust-head v-<?= e($verdict[0]) ?>">
    <div class="card-body">
        <div class="d-flex gap-3 align-items-center">
            <div class="avatar" aria-hidden="true"><?= e($initials) ?></div>
            <div class="min-w-0 flex-grow-1">
                <h1 class="page-title text-break"><?= e($cust['full_name']) ?></h1>
                <div class="small text-body-secondary">Customer since <?= e(date('M Y', strtotime($cust['created_at']))) ?></div>
            </div>
        </div>
        <div class="verdict mt-3">
            <i class="bi <?= e($verdict[1]) ?>" aria-hidden="true"></i>
            <div><strong><?= e($verdict[2]) ?></strong><div class="small"><?= e($verdict[3]) ?></div></div>
        </div>
        <div class="d-flex align-items-center gap-2 mt-3">
            <span class="big-rating"><?= $avg !== null ? e(rtrim(rtrim(number_format($avg, 1), '0'), '.')) : '–' ?></span>
            <div>
                <?= $avg !== null ? stars((int) round($avg)) : '<span class="text-body-secondary">Not rated yet</span>' ?>
                <div class="small text-body-secondary">Average rating<?= $avg !== null ? ' from returns' : '' ?></div>
            </div>
        </div>
        <div class="mt-3"><?= contact_buttons($cust['phone']) ?></div>
        <a href="<?= e(url('bookings/form.php?customer_id=' . $id)) ?>" class="btn btn-primary w-100 mt-2"><i class="bi bi-plus-lg" aria-hidden="true"></i>New booking</a>
    </div>
</div>

<!-- Needs attention now -->
<?php if ($attention): ?>
    <h2 class="section-title">Needs attention</h2>
    <div class="list-group mb-3 attn">
        <?php foreach ($attention as [$tone, $icon, $text, $link]): ?>
            <a class="list-group-item list-group-item-action attn-<?= e($tone) ?>" href="<?= e(url($link)) ?>">
                <i class="bi <?= e($icon) ?>" aria-hidden="true"></i><span><?= $text ?></span><i class="bi bi-chevron-right ms-auto text-body-secondary" aria-hidden="true"></i>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Notes -->
<div class="card mb-3 cust-notes">
    <div class="card-body py-2">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="section-title mb-0"><i class="bi bi-sticky" aria-hidden="true"></i> Notes</h2>
            <a class="small" href="<?= e(url('customers/edit.php?id=' . $id)) ?>#notes"><?= $cust['notes'] ? 'Edit' : 'Add a note' ?></a>
        </div>
        <?php if ($cust['notes']): ?>
            <p class="mb-1 mt-1" style="white-space: pre-line"><?= e($cust['notes']) ?></p>
        <?php else: ?>
            <p class="small text-body-secondary mb-1 mt-1">Nothing yet, e.g. preferred car or "call before pickup". All staff can see notes.</p>
        <?php endif; ?>
    </div>
</div>

<!-- At a glance -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><div class="card tile"><div class="v"><?= $rentals ?></div><div class="l">Rentals</div><div class="s"><?= number_format((int) ($s['hours'] ?? 0)) ?> hours in total</div></div></div>
    <div class="col-6 col-md-3"><div class="card tile"><div class="v"><?= !empty($s['last_visit']) ? e(ucfirst(ago($s['last_visit']))) : '–' ?></div><div class="l">Last visit</div><div class="s"><?= !empty($s['last_visit']) ? e(format_date($s['last_visit'])) : 'Never' ?></div></div></div>
    <div class="col-6 col-md-3"><a class="card tile text-decoration-none text-body" <?= $next ? 'href="' . e(url('bookings/view.php?id=' . $next['id'])) . '"' : '' ?>><div class="v"><?= $next ? e(date('j M', strtotime($next['pickup_at']))) : '–' ?></div><div class="l">Next booking</div><div class="s"><?= $next ? e(date('D g:i A', strtotime($next['pickup_at'])) . ', ' . $next['nickname']) : 'None booked' ?></div></a></div>
    <div class="col-6 col-md-3"><div class="card tile"><div class="v text-truncate"><?= $favourite ? e($favourite['nickname']) : '–' ?></div><div class="l">Favourite car</div><div class="s"><?= $favourite ? 'Rented ' . (int) $favourite['n'] . ' time' . ((int) $favourite['n'] === 1 ? '' : 's') : 'No rentals yet' ?></div></div></div>
</div>

<?php if ($money): ?>
    <div class="card mb-3 admin-box">
        <div class="card-body">
            <div class="small text-body-secondary mb-2"><i class="bi bi-lock" aria-hidden="true"></i> Admin only</div>
            <div class="row g-3">
                <?= detail('Total paid', '<span class="fs-5 fw-semibold">' . money($money['paid']) . '</span>', 'col-6 col-md-3') ?>
                <?= detail('Average rental', $money['avg'] > 0 ? money($money['avg']) : $dash, 'col-6 col-md-3') ?>
                <?= detail('Discounts received', money($s['discounts'] ?? 0), 'col-6 col-md-3') ?>
                <?= detail('Promo codes', $money['promos']
                    ? implode(', ', array_map(fn($p) => '<span class="text-nowrap">' . e($p['code']) . ($p['n'] > 1 ? ' ×' . (int) $p['n'] : '') . '</span>', $money['promos']))
                    : $dash, 'col-6 col-md-3') ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Track record -->
<h2 class="section-title">Track record</h2>
<div class="card mb-3">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="track-title good"><i class="bi bi-hand-thumbs-up" aria-hidden="true"></i> Went well</div>
                <?php if ($good): ?>
                    <ul class="track">
                        <?php foreach ($good as [$icon, $label, $n]): ?>
                            <li><i class="bi <?= e($icon) ?>" aria-hidden="true"></i><span><?= e($label) ?></span><b><?= $n ?>×</b></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="small text-body-secondary mb-0">Nothing marked yet.</p>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <div class="track-title bad"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Problems</div>
                <?php if ($bad): ?>
                    <ul class="track">
                        <?php foreach ($bad as [$icon, $label, $n]): ?>
                            <li><i class="bi <?= e($icon) ?>" aria-hidden="true"></i><span><?= e($label) ?></span><b class="<?= $n >= FLAG_COUNT && $label !== 'Cancelled' ? 'text-danger' : '' ?>"><?= $n ?>×</b></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="small text-body-secondary mb-0">None.</p>
                <?php endif; ?>
            </div>
        </div>
        <p class="small text-body-secondary mt-3 mb-0">
            Flagged at <?= FLAG_COUNT ?>+ no-shows, late returns or trips over the km allowance, or an average of <?= FLAG_RATING ?>★ or lower.
        </p>
    </div>
</div>

<!-- Personal details -->
<h2 class="section-title">Details</h2>
<div class="card mb-3">
    <div class="card-body">
        <div class="row g-3">
            <?= detail($cust['id_type'] === 'ic' ? 'IC number' : 'Passport number', e($cust['id_number'])) ?>
            <?= detail('Phone', '<a href="' . e(tel_link($cust['phone'])) . '">' . e($cust['phone']) . '</a>') ?>
            <?= detail('Licence expiry', '<span class="' . ($lic === 'expired' ? 'text-danger fw-semibold' : ($lic === 'soon' ? 'text-warning-emphasis fw-semibold' : '')) . '">' . e(format_date($cust['license_expiry'])) . '</span>') ?>
            <?= detail('Email', valid_email($cust['email'] ?? null) ? '<a href="mailto:' . e($cust['email']) . '">' . e($cust['email']) . '</a>' : $dash) ?>
            <?= detail('Faculty', $cust['faculty'] ? e($cust['faculty']) : $dash) ?>
            <?= detail('Documents', implode(' · ', array_filter([
                !empty($cust['ic_file']) ? '<a href="' . e(upload_url($cust['ic_file'])) . '" target="_blank" rel="noopener"><i class="bi bi-person-vcard" aria-hidden="true"></i> IC/passport</a>' : null,
                !empty($cust['license_file']) ? '<a href="' . e(upload_url($cust['license_file'])) . '" target="_blank" rel="noopener"><i class="bi bi-card-heading" aria-hidden="true"></i> Licence</a>' : null,
            ])) ?: '<span class="text-body-secondary">None on file</span>') ?>
            <div class="col-12">
                <small class="text-body-secondary d-block">IC and licence check</small>
                <form method="post" class="d-flex flex-wrap align-items-center gap-2">
                    <?= csrf_field() ?>
                    <?php if ($cust['docs_verified_at']): ?>
                        <span class="text-success"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified <?= e(format_dt_short($cust['docs_verified_at'])) ?><?= $verifiedBy ? ' by ' . e($verifiedBy) : '' ?></span>
                        <button class="btn btn-link btn-sm p-0 text-danger" name="action" value="unverify">Remove</button>
                    <?php else: ?>
                        <span class="text-warning-emphasis">Not verified</span>
                        <button class="btn btn-outline-primary btn-sm" name="action" value="verify" onclick="return confirm('Did you see the original IC/passport and driving licence, and do they match this customer?')"><i class="bi bi-patch-check" aria-hidden="true"></i>Mark as verified</button>
                    <?php endif; ?>
                </form>
                <div class="form-text">When they book from their account, verified customers are confirmed instantly, unless they have another booking, owe money or are flagged. Verify after seeing the originals.</div>
            </div>
            <div class="col-12" id="account">
                <small class="text-body-secondary d-block">Online account</small>
                <?php if ($cust['password_hash']): ?>
                    <span><i class="bi bi-person-check text-success" aria-hidden="true"></i> Logs in with <?= e($cust['phone']) ?></span>
                    <span class="small text-body-secondary">· created <?= e(format_date(substr($cust['account_created_at'], 0, 10))) ?><?= $cust['last_login_at'] ? ', last login ' . e(format_dt_short($cust['last_login_at'])) : '' ?></span>
                <?php else: ?>
                    <span class="text-body-secondary">No account yet</span>
                <?php endif; ?>
                <?php if ($accountLink):
                    $msg = 'Hi ' . first_name($cust['full_name']) . ', here is your link to ' . ($cust['password_hash'] ? 'set a new password for' : 'set up') . ' your ' . business_name()
                         . ' account (valid ' . CUSTOMER_RESET_HOURS_STAFF . ' hours). You log in with your phone number ' . $cust['phone'] . ".
" . $accountLink; ?>
                    <div class="alert alert-success py-2 small mt-2 mb-0">
                        Link ready (valid <?= CUSTOMER_RESET_HOURS_STAFF ?> hours, works once). Send it only to this customer's own WhatsApp.
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <a class="btn btn-whatsapp btn-sm" href="<?= e(whatsapp_message_link($cust['phone'], $msg)) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i>Send on WhatsApp</a>
                        </div>
                        <div class="link-box text-body-secondary mt-2"><?= e($accountLink) ?></div>
                    </div>
                <?php else: ?>
                    <form method="post" class="d-inline ms-1">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-secondary btn-sm" name="action" value="account_link"><i class="bi bi-link-45deg" aria-hidden="true"></i><?= $cust['password_hash'] ? 'Send password reset link' : 'Send account set-up link' ?></button>
                    </form>
                <?php endif; ?>
            </div>
            <?= detail('Emergency contact', $cust['emergency_name'] || $cust['emergency_phone']
                ? e((string) $cust['emergency_name']) . ($cust['emergency_phone'] ? ' <a class="text-nowrap" href="' . e(tel_link($cust['emergency_phone'])) . '">' . e($cust['emergency_phone']) . '</a>' : '')
                : $dash, 'col-12') ?>
        </div>
    </div>
</div>

<!-- Feedback from returns -->
<?php if ($notesFromStaff): ?>
    <h2 class="section-title">Feedback from staff <span class="text-body-secondary fw-normal"><?= count($notesFromStaff) ?></span></h2>
    <div class="list-group mb-2 feedback">
        <?php foreach ($notesFromStaff as $i => $n): ?>
            <a class="list-group-item list-group-item-action py-2 <?= $i >= $feedbackShown ? 'd-none more-feedback' : '' ?>" href="<?= e(url('bookings/view.php?id=' . $n['id'])) ?>">
                <div class="d-flex justify-content-between gap-2">
                    <span class="small"><strong><?= e(format_date($n['pickup_at'])) ?></strong><span class="text-body-secondary">, <?= e($n['nickname']) ?>, #<?= (int) $n['id'] ?></span></span>
                    <span class="text-nowrap"><?= $n['rating'] !== null ? stars((int) $n['rating']) : '' ?></span>
                </div>
                <?php if (!empty($staffTags[(int) $n['id']])): ?><div class="d-flex flex-wrap gap-1 mt-1"><?= tag_badges($staffTags[(int) $n['id']]) ?></div><?php endif; ?>
                <?php if ($n['comments']): ?><div class="mt-1 fst-italic">“<?= e($n['comments']) ?>”</div><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if (count($notesFromStaff) > $feedbackShown): ?>
        <button type="button" class="btn btn-outline-secondary w-100 mb-3" onclick="document.querySelectorAll('.more-feedback').forEach(el => el.classList.remove('d-none')); this.remove();">
            Show all feedback (<?= count($notesFromStaff) ?>)
        </button>
    <?php else: ?>
        <div class="mb-3"></div>
    <?php endif; ?>
<?php endif; ?>

<h2 class="section-title">Bookings <span class="text-body-secondary fw-normal"><?= $bookingCount ?></span></h2>
<?php if (!$bookings): ?>
    <p class="text-body-secondary small">No bookings yet.</p>
<?php else: ?>
    <div class="list-group mb-2">
        <?php foreach ($bookings as $b) echo booking_item($b); ?>
    </div>
    <?php if (!$showAll && $bookingCount > count($bookings)): ?>
        <a class="btn btn-outline-secondary w-100 mb-4" href="<?= e('?' . http_build_query(['id' => $id, 'all' => 1])) ?>">Load all bookings (<?= $bookingCount ?>)</a>
    <?php else: ?>
        <div class="mb-4"></div>
    <?php endif; ?>
<?php endif; ?>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
