<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). Alerts for the owner and staff.
?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Connect your bot</h2>
        <p class="small text-body-secondary">Get alerts for new online bookings, payment proofs, overdue cars, missed pickups and cash differences.</p>
        <div class="row g-3">
            <div class="col-12"><label class="form-label" for="telegram_token">Bot token</label>
                <input class="form-control" id="telegram_token" name="telegram_token" value="<?= $val('telegram_token') ?>" autocomplete="off" placeholder="123456789:AA..."></div>
            <div class="col-12"><label class="form-label" for="telegram_chats">Chat IDs</label>
                <input class="form-control" id="telegram_chats" name="telegram_chats" value="<?= $val('telegram_chats') ?>" placeholder="e.g. 123456789, -1001234567890"></div>
            <div class="col-12"><details class="small"><summary>How to set up (5 minutes, free)</summary>
            <ol class="mt-2 mb-0">
                <li>In Telegram, open <strong>@BotFather</strong>, send <code>/newbot</code>, choose a name. Copy the <strong>token</strong> it gives you into "Bot token" below and save.</li>
                <li>Open your new bot and press <strong>Start</strong>. For a staff group, add the bot to the group and send any message there.</li>
                <li>Press <strong>Find chat IDs</strong> below, copy the IDs into "Chat IDs", save, then press <strong>Send test</strong>.</li>
            </ol>
            </details></div>
        </div>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">What to send</h2>
        <div class="row g-3">
            <div class="col-sm-6"><label class="form-label" for="daily_summary_hour">Morning summary at</label>
                <select class="form-select" id="daily_summary_hour" name="daily_summary_hour">
                    <option value="" <?= $s['daily_summary_hour'] === '' ? 'selected' : '' ?>>Off</option>
                    <?php for ($h = 5; $h <= 12; $h++): ?>
                        <option value="<?= $h ?>" <?= $s['daily_summary_hour'] === (string) $h ? 'selected' : '' ?>><?= $h ?>:00 AM</option>
                    <?php endfor; ?>
                </select></div>
            <div class="col-12"><div class="form-check">
                <input class="form-check-input" type="checkbox" id="telegram_backup" name="telegram_backup" <?= $chk('telegram_backup') ?>>
                <label class="form-check-label" for="telegram_backup">Send the daily database backup too</label></div>
                <div class="form-text">It contains customer details. Use a private chat only.</div></div>
        </div>
    </div></div>
