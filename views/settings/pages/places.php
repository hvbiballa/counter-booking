<?php
// Part of settings/index.php. The list itself is in places-more.php.
?>
    <div class="card mb-3"><div class="card-body">
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" role="switch" id="locations_on" name="locations_on" <?= $chk('locations_on') ?>>
            <label class="form-check-label" for="locations_on">Use pickup and drop-off locations</label>
        </div>
        <p class="small text-body-secondary mb-0">Each booking gets a pickup and a drop-off place, and each car stays where it was last dropped off. Online customers collect the car where it is and choose the drop-off place from your list. Staff can also type another address. All places are free of charge.</p>
        <?php if (!locations()): ?><p class="small text-danger mt-2 mb-0">Add at least one location below, or this stays off.</p>
        <?php elseif (!locations_on()): ?><p class="small mt-2 mb-0">After switching on, check where each car is under <a href="<?= e(url('cars/index.php')) ?>">Cars</a>. Cars without a place count as at <?= e(place_default()) ?>.</p><?php endif; ?>
    </div></div>
