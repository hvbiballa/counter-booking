<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). Rules at the counter.
?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Gap between rentals</h2>
        <?= gap_fields($s) ?>
        <p class="form-text mb-0">Staff can change this too.</p>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Car photos staff must take</h2>
        <div class="row g-3">
            <?= $num('photos_min_pickup', 'At handover', 'photos') ?>
            <?= $num('photos_min_return', 'At return', 'photos') ?>
        </div>
        <div class="form-text">0 = optional. 4 covers the front, back and both sides.</div>
    </div></div>
