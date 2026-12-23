<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). Name, logo, colours and style.
?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Name and logo</h2>
        <div class="row g-3">
            <div class="col-sm-7"><label class="form-label" for="brand_name">Business name</label>
                <input class="form-control" id="brand_name" name="brand_name" value="<?= $val('brand_name') ?>" placeholder="<?= e((string) config('business_name')) ?>" maxlength="80" autocomplete="off" data-look></div>
            <div class="col-sm-5"><label class="form-label" for="brand_name_show">Name next to the logo</label>
                <select class="form-select" id="brand_name_show" name="brand_name_show" data-look>
                    <?php foreach (['auto' => 'Automatic (square logos only)', 'yes' => 'Always', 'no' => 'Never, the logo says it'] as $k => $l): ?><option value="<?= $k ?>" <?= $s['brand_name_show'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
                </select></div>
            <?php foreach ([['brand_logo', 'brand_logo_file', 'Logo', 'A PNG with a see-through background looks best.'],
                            ['brand_icon', 'brand_icon_file', 'App icon', 'Square. Made from your logo or colour if you leave it empty.']] as [$f, $k, $label, $help]): ?>
            <div class="col-sm-6"><label class="form-label" for="<?= $f ?>"><?= $label ?> <span class="optional">(image, max 5 MB)</span></label>
                <div class="d-flex align-items-center gap-3 mb-2">
                    <?php if ($k === 'brand_icon_file'): ?><img src="<?= e(app_icon_url(180)) ?>" alt="Current app icon" width="52" height="52" class="rounded-3 border">
                    <?php elseif ($s[$k]): ?><span class="doc-brand mb-0"><?= logo_img('site-logo') ?></span><?php endif; ?>
                    <?php if ($s[$k]): ?><div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="remove_<?= $f ?>" name="remove_<?= $f ?>"><label class="form-check-label" for="remove_<?= $f ?>">Remove</label></div><?php endif; ?>
                </div>
                <input class="form-control" type="file" id="<?= $f ?>" name="<?= $f ?>" accept="image/jpeg,image/png,image/webp">
                <div class="form-text"><?= $help ?></div></div>
            <?php endforeach; ?>
        </div>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Colours</h2>
        <div class="row g-3">
            <div class="col-sm-6"><label class="form-label" for="brand_color">Brand colour</label>
                <div class="color-field"><input class="form-control" type="color" value="<?= e(brand_color()) ?>" data-pick="brand_color" aria-label="Pick the brand colour">
                    <input class="form-control" type="text" id="brand_color" name="brand_color" value="<?= e($s['brand_color'] ?: BRAND_DEFAULT_COLOR) ?>" maxlength="7" autocomplete="off" spellcheck="false" data-look></div>
                <div class="preset-row" role="group" aria-label="Ready colours">
                    <?php foreach (['#0b6e4f' => 'Green', '#1d4ed8' => 'Blue', '#b3261e' => 'Red', '#d9480f' => 'Orange', '#ffc400' => 'Yellow', '#6d28d9' => 'Purple', '#15191d' => 'Black'] as $c => $l): ?><button type="button" class="preset" style="background:<?= $c ?>" data-preset="<?= $c ?>" aria-label="<?= $l ?>" title="<?= $l ?>"></button><?php endforeach; ?>
                </div></div>
            <div class="col-sm-6"><label class="form-label" for="brand_color2">Second colour <span class="optional">(optional)</span></label>
                <div class="color-field"><input class="form-control" type="color" value="<?= e($s['brand_color2'] ?: '#23282d') ?>" data-pick="brand_color2" aria-label="Pick the second colour">
                    <input class="form-control" type="text" id="brand_color2" name="brand_color2" value="<?= $val('brand_color2') ?>" maxlength="7" placeholder="dark grey" autocomplete="off" spellcheck="false" data-look></div>
                <div class="form-text">For the contact section on the home page.</div></div>
        </div>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <h2 class="section-title">Style</h2>
        <div class="row g-3">
            <?php foreach ([['brand_font', 'Typeface', array_map(fn($f) => $f[0], brand_fonts())], ['brand_shape', 'Corners and buttons', array_map(fn($f) => $f[0], brand_shapes())],
                            ['brand_header', 'Top of customer pages', brand_headers()]] as [$k, $label, $opts]): ?>
            <fieldset class="col-12"><legend class="form-label"><?= $label ?></legend>
                <div class="opt-cards">
                    <?php foreach ($opts as $o => $l): $fam = $k === 'brand_font' ? brand_fonts()[$o][1] : ''; ?>
                    <label class="opt-card"><input class="form-check-input" type="radio" name="<?= $k ?>" value="<?= $o ?>" <?= (isset($opts[$s[$k]]) ? $s[$k] : array_key_first($opts)) === $o ? 'checked' : '' ?> data-look>
                        <span><?php if ($fam): preg_match('/^(.+) \((.+)\)$/', $l, $m); ?><b style="font-family:<?= e($fam) ?>"><?= e($m[1]) ?></b><small><?= e($m[2]) ?></small><?php else: ?><?= e($l) ?><?php endif; ?></span></label>
                    <?php endforeach; ?>
                </div></fieldset>
            <?php endforeach; ?>
        </div>
    </div></div>
