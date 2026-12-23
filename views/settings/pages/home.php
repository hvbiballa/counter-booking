<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). What the public home page says and shows.
?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Top of the page</h2>
        <div class="row g-3">
            <div class="col-12"><label class="form-label" for="home_title">Headline</label>
                <input class="form-control" id="home_title" name="home_title" value="<?= $val('home_title') ?>" placeholder="Rent a car by the hour" maxlength="80" data-look></div>
            <div class="col-12"><label class="form-label" for="home_text">Text under the headline</label>
                <input class="form-control" id="home_text" name="home_text" value="<?= $val('home_text') ?>" placeholder="Choose a time, choose a car, and pay when you bring it back." maxlength="200" data-look></div>
            <div class="col-12"><label class="form-label" for="home_photo">Photo <span class="optional">(image, max 5 MB)</span></label>
                <?php if ($s['home_photo_file']): ?>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <img src="<?= e(upload_url($s['home_photo_file'], 320)) ?>" alt="Current home page photo" style="width:120px;height:68px;object-fit:cover;border-radius:6px">
                        <div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="remove_home_photo" name="remove_home_photo"><label class="form-check-label" for="remove_home_photo">Remove</label></div>
                    </div>
                <?php endif; ?>
                <input class="form-control" type="file" id="home_photo" name="home_photo" accept="image/jpeg,image/png,image/webp">
                <div class="form-text">A wide photo of one of your cars. Without one, a drawing in your colours is shown.</div></div>
        </div>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Sections to show</h2>
        <div class="row g-3">
            <fieldset class="col-12"><legend class="visually-hidden">Sections to show</legend>
                <?php foreach (['cars' => 'Our cars', 'prices' => 'Prices and price calculator', 'how' => 'How it works', 'faq' => 'Common questions'] as $k => $l): ?>
                <div class="form-check"><input class="form-check-input" type="checkbox" id="home_show_<?= $k ?>" name="home_show_<?= $k ?>" <?= $chk('home_show_' . $k) ?>><label class="form-check-label" for="home_show_<?= $k ?>"><?= $l ?></label></div>
                <?php endforeach; ?></fieldset>
        </div>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Your own text</h2>
        <div class="row g-3">
            <div class="col-12"><label class="form-label" for="home_faq">Your own questions <span class="optional">(optional)</span></label>
                <textarea class="form-control" id="home_faq" name="home_faq" rows="5" maxlength="4000" placeholder="<?= e("Do you deliver the car?\nYes, within 5 km of our counter.\n\nIs fuel included?\nNo. Bring it back with the same level.") ?>"><?= $val('home_faq') ?></textarea>
                <div class="form-text">Question on one line, answer on the next. Leave an empty line before the next question.</div></div>
            <div class="col-12"><label class="form-label" for="home_about">About us <span class="optional">(optional)</span></label>
                <textarea class="form-control" id="home_about" name="home_about" rows="3" maxlength="1000"><?= $val('home_about') ?></textarea></div>
        </div>
    </div></div>
