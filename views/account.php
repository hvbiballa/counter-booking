<?php
require APP_ROOT . '/views/layout/header.php';
?>
<h1 class="page-title mb-3">My account</h1>

<div class="card mb-3">
    <div class="card-body">
        <div class="row g-2">
            <div class="col-6"><small class="text-body-secondary d-block">Name</small><?= e($user['name']) ?></div>
            <div class="col-6"><small class="text-body-secondary d-block">Username</small><?= e($user['username']) ?></div>
            <div class="col-6"><small class="text-body-secondary d-block">Role</small><span class="text-capitalize"><?= e($user['role']) ?></span></div>
        </div>
    </div>
</div>

<div class="card mb-3" id="twostep">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h6 mb-0">2-step login <span class="text-body-secondary fw-normal">(<?= $required ? 'required' : 'optional' ?>)</span></h2>
            <span class="status <?= $twoStep ? 'st-completed' : 'st-cancelled' ?>"><?= $twoStep ? 'On' : 'Off' ?></span>
        </div>
        <?= error_box($tfErrors) ?>
        <?php if ($required && !$twoStep): ?><div class="alert alert-warning py-2">Your account must use 2-step login. Set it up now to go on; it takes a minute.</div><?php endif; ?>
        <?php if ($twoStep): ?>
            <p class="small text-body-secondary">After your password, you also enter a 6-digit code from your authenticator app. If you lose your phone, ask the admin to turn it off for you.</p>
            <?php if (!$required): ?>
            <form method="post" class="input-group">
                <?= csrf_field() ?><input type="hidden" name="action" value="2fa_off">
                <input class="form-control" type="password" name="password" placeholder="Your password" autocomplete="current-password" aria-label="Your password">
                <button class="btn btn-outline-danger">Turn off</button>
            </form>
            <?php endif; ?>
        <?php elseif (!empty($_SESSION['totp_setup'])): $secret = $_SESSION['totp_setup']; ?>
            <ol class="small ps-3">
                <li>Install a free authenticator app on your phone (Google Authenticator or Microsoft Authenticator).</li>
                <li>In the app, add an account and scan this code. Or type the key below.</li>
                <li>Enter the 6-digit code the app shows.</li>
            </ol>
            <div class="d-flex flex-column flex-sm-row gap-3 align-items-sm-center mb-3">
                <div id="totpQr" class="bg-white p-2 border rounded" style="width:184px;height:184px" data-uri="<?= e(totp_uri($secret, $user['username'])) ?>"></div>
                <div class="small">Key: <code class="user-select-all"><?= e(trim(chunk_split($secret, 4, ' '))) ?></code></div>
            </div>
            <form method="post" class="input-group mb-2">
                <?= csrf_field() ?><input type="hidden" name="action" value="2fa_confirm">
                <input class="form-control" name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="6-digit code" maxlength="7" aria-label="6-digit code" required>
                <button class="btn btn-primary">Turn on</button>
            </form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="2fa_cancel"><button class="btn btn-link btn-sm px-0">Cancel</button></form>
            <script src="<?= e(url('assets/vendor/qrcode.js')) ?>"></script>
            <script>
            (function () {
                const el = document.getElementById('totpQr');
                const qr = qrcode(0, 'M');
                qr.addData(el.dataset.uri);
                qr.make();
                el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0 });
                const svg = el.querySelector('svg');
                if (svg) { svg.setAttribute('width', '100%'); svg.setAttribute('height', '100%'); }
            })();
            </script>
        <?php else: ?>
            <p class="small text-body-secondary">Extra protection for your account: even if someone learns your password, they also need your phone.</p>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="2fa_start"><button class="btn btn-outline-primary">Set up 2-step login</button></form>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h6 mb-3">Change password</h2>
        <?php if ($errors): ?>
            <div class="alert alert-danger py-2"><?= implode('<br>', array_map('e', $errors)) ?></div>
        <?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="current_password">Current password</label>
                <input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="new_password">New password</label>
                <input class="form-control" type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>
                <div class="form-text">At least 8 characters.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="confirm_password">Confirm new password</label>
                <input class="form-control" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="8" required>
            </div>
            <button class="btn btn-primary w-100">Save password</button>
            <div class="form-text">This logs you out on all other phones and computers.</div>
        </form>
        <form method="post" class="border-top pt-3 mt-3">
            <?= csrf_field() ?><input type="hidden" name="action" value="logout_others">
            <button class="btn btn-outline-secondary w-100">Log out all other devices</button>
        </form>
    </div>
</div>
<?php require APP_ROOT . '/views/layout/footer.php'; ?>
