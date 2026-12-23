<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). Automatic emails to customers.
?>
    <div class="card mb-3"><div class="card-body">
        <div class="form-check form-switch mb-1">
            <input class="form-check-input" type="checkbox" role="switch" id="email_enabled" name="email_enabled" <?= $chk('email_enabled') ?>>
            <label class="form-check-label fw-semibold" for="email_enabled">Send automatic emails to customers</label>
        </div>
        <p class="small text-body-secondary mb-0">Booking confirmed, reminders, overdue, receipt and licence expiry. Only customers who gave an email get them.</p>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Sender</h2>
        <div class="row g-3">
            <div class="col-sm-6"><label class="form-label" for="email_from">Sender email</label>
                <input class="form-control" type="email" id="email_from" name="email_from" autocomplete="off" value="<?= $val('email_from') ?>" placeholder="booking@yourdomain.com">
                <div class="form-text">An email account on the same domain as this site.</div></div>
            <div class="col-sm-6"><label class="form-label" for="email_from_name">Sender name</label>
                <input class="form-control" id="email_from_name" name="email_from_name" autocomplete="off" value="<?= $val('email_from_name') ?>" placeholder="<?= e(business_name()) ?>"></div>
            <div class="col-12"><details class="small"><summary>How to set it up in cPanel</summary>
                <ol class="mt-2 mb-0"><li>Open <strong>Email Accounts</strong> and create the address.</li><li>Open <strong>Email Deliverability</strong> and fix any SPF or DKIM problem, so emails don't go to spam.</li><li>Save it here, then send a test.</li></ol></details></div>
        </div>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">When to send</h2>
        <div class="row g-3">
            <?= $num('remind_pickup_hours', 'Pickup reminder', 'hours before') ?>
            <?= $num('remind_return_minutes', 'Return reminder', 'minutes before') ?>
            <?= $num('overdue_after_minutes', 'Overdue notice', 'minutes after') ?>
            <?= $num('license_reminder_days', 'Licence expiry reminder', 'days before') ?>
        </div>
    </div></div>
