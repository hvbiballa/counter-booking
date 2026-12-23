<?php
// Part of settings/index.php (uses its $s and $twoStepCounts). Who must use 2-step login.
[[$admins, $adminsOn], [$everyone, $everyoneOn]] = array_values($twoStepCounts);
?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">2-step login</h2>
        <p class="small text-body-secondary">After the password, a 6-digit code from an app on the phone. A stolen password alone is then not enough.</p>
        <?php foreach (['optional' => ['Optional', 'Each person decides in My account.'],
                        'admins'   => ['Required for admins', $adminsOn . ' of ' . $admins . ' admins have it on.'],
                        'everyone' => ['Required for admins and staff', $everyoneOn . ' of ' . $everyone . ' accounts have it on.']] as $k => [$l, $about]): ?>
            <div class="form-check mb-2">
                <input class="form-check-input" type="radio" name="two_step_policy" id="tsp_<?= $k ?>" value="<?= $k ?>" <?= $s['two_step_policy'] === $k ? 'checked' : '' ?>>
                <label class="form-check-label" for="tsp_<?= $k ?>"><?= e($l) ?><small class="d-block text-body-secondary"><?= e($about) ?></small></label>
            </div>
        <?php endforeach; ?>
        <p class="form-text mb-0">People who don't have it yet set it up the next time they open the app; nobody is locked out. If someone loses their phone, turn it off for them in <a href="<?= e(url('staff/index.php')) ?>">Staff</a>.</p>
    </div></div>
