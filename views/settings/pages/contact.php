<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). Shown to customers on the site, in emails and on the agreement.
?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">How customers reach you</h2>
        <div class="row g-3">
            <div class="col-sm-6"><label class="form-label" for="business_phone">Phone</label>
                <input class="form-control" id="business_phone" name="business_phone" autocomplete="off" value="<?= $val('business_phone') ?>" placeholder="e.g. 011-2345 6789"></div>
            <div class="col-sm-6"><label class="form-label" for="business_whatsapp">WhatsApp number</label>
                <input class="form-control" id="business_whatsapp" name="business_whatsapp" autocomplete="off" value="<?= $val('business_whatsapp') ?>" placeholder="e.g. 0112345 6789"></div>
            <div class="col-sm-6"><label class="form-label" for="business_email">Contact email</label>
                <input class="form-control" type="email" id="business_email" name="business_email" autocomplete="off" value="<?= $val('business_email') ?>"></div>
        </div>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Where and when</h2>
        <div class="row g-3">
            <div class="col-12"><label class="form-label" for="business_address">Pickup location</label>
                <input class="form-control" id="business_address" name="business_address" autocomplete="off" value="<?= $val('business_address') ?>" placeholder="e.g. 12 Jalan Besar, next to the main gate"></div>
            <div class="col-12"><label class="form-label" for="opening_hours">Opening hours</label>
                <textarea class="form-control" id="opening_hours" name="opening_hours" rows="2" placeholder="e.g. Every day, 8 AM to 10 PM"><?= $val('opening_hours') ?></textarea></div>
            <div class="col-12"><label class="form-label" for="maps_url">Google Maps link</label>
                <input class="form-control" type="url" id="maps_url" name="maps_url" value="<?= $val('maps_url') ?>" placeholder="https://maps.app.goo.gl/..."></div>
        </div>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Social media</h2>
        <div class="row g-3">
            <div class="col-12"><label class="form-label" for="instagram_url">Instagram link</label>
                <input class="form-control" type="url" id="instagram_url" name="instagram_url" value="<?= $val('instagram_url') ?>" placeholder="https://instagram.com/..."></div>
            <div class="col-12"><label class="form-label" for="facebook_url">Facebook link</label>
                <input class="form-control" type="url" id="facebook_url" name="facebook_url" value="<?= $val('facebook_url') ?>" placeholder="https://facebook.com/..."></div>
            <div class="col-12"><label class="form-label" for="tiktok_url">TikTok link</label>
                <input class="form-control" type="url" id="tiktok_url" name="tiktok_url" value="<?= $val('tiktok_url') ?>" placeholder="https://tiktok.com/@..."></div>
        </div>
    </div></div>
