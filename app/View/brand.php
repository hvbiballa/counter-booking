<?php
// The business's brand on customer pages: name, logo, colour and photo, all set in Settings > Brand.
// Typeface, corners and header style are chosen from tested sets. One colour is chosen; the shades needed for text, hover and backgrounds are worked out here so
// text stays readable (WCAG AA, 4.5:1) whatever colour the owner picks.

const BRAND_DEFAULT_COLOR = '#0b6e4f';
const BRAND_INK = '#15191d';

function brand_color(): string
{
    $c = strtolower(setting('brand_color'));
    return preg_match('/^#[0-9a-f]{6}$/', $c) ? $c : BRAND_DEFAULT_COLOR;
}

/** @return array{0:int,1:int,2:int} */
function hex_rgb(string $hex): array
{
    return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
}

/** Mix two colours; $part = how much of $b (0–1). */
function color_mix(string $a, string $b, float $part): string
{
    $x = hex_rgb($a);
    $y = hex_rgb($b);
    return sprintf('#%02x%02x%02x', ...array_map(fn($i) => (int) round($x[$i] * (1 - $part) + $y[$i] * $part), [0, 1, 2]));
}

/** Contrast ratio between two colours (1–21). */
function color_contrast(string $a, string $b): float
{
    $lum = function (string $hex): float {
        [$r, $g, $b] = array_map(function (int $v): float {
            $v /= 255;
            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, hex_rgb($hex));
        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    };
    $x = $lum($a);
    $y = $lum($b);
    return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
}

/** The colour, mixed towards ink until it reads as text on $on. */
function color_readable(string $color, string $on, float $min = 4.5): string
{
    for ($p = 0.0; $p < 1; $p += 0.05) {
        $c = color_mix($color, BRAND_INK, $p);
        if (color_contrast($c, $on) >= $min) {
            return $c;
        }
    }
    return BRAND_INK;
}

/** Typefaces the owner can choose: [label, headings, text, files to load first]. All are self-hosted. */
function brand_fonts(): array
{
    return [
        'archivo' => ['Wide and bold (Archivo)', '"Archivo Expanded", "Archivo"', '"Archivo"', ['archivo-latin-var', 'archivo-expanded-latin-750']],
        'jakarta' => ['Clean and modern (Plus Jakarta Sans)', '"Plus Jakarta Sans"', '"Plus Jakarta Sans"', ['jakarta-latin-var']],
        'nunito'  => ['Round and friendly (Nunito)', '"Nunito"', '"Nunito"', ['nunito-latin-var']],
        'slab'    => ['Classic (Roboto Slab headings)', '"Roboto Slab"', '"Archivo"', ['roboto-slab-latin-var', 'archivo-latin-var']],
    ];
}

/** Corner styles: [label, cards, fields, buttons] */
function brand_shapes(): array
{
    return [
        'soft'  => ['Soft corners', '14px', '9px', '9px'],
        'sharp' => ['Sharp corners', '3px', '2px', '2px'],
        'round' => ['Round corners', '22px', '13px', '999px'],
    ];
}

function brand_headers(): array
{
    return ['light' => 'White', 'brand' => 'Brand colour', 'dark' => 'Black'];
}

function brand_choice(string $setting, array $options): string
{
    $v = setting($setting);
    return isset($options[$v]) ? $v : (string) array_key_first($options);
}

/** Every shade used on the pages, worked out from the brand colour. */
function brand_palette(): array
{
    static $memo = [];
    $c   = brand_color();
    $c2  = setting('brand_color2');
    $key = $c . $c2;
    if (isset($memo[$key])) {
        return $memo[$key];
    }
    $on   = color_contrast($c, '#ffffff') >= 4.5 ? '#ffffff' : (color_contrast($c, BRAND_INK) >= 4.5 ? BRAND_INK : '#ffffff');
    $fill = color_contrast($c, $on) >= 4.5 ? $c : color_readable($c, $on);
    $ui   = color_readable($c, '#ffffff', 3.0);       // bars, borders and controls: visible on white even for pale brands
    $tint = color_mix($c, '#ffffff', 0.9);
    if (color_contrast($tint, '#ffffff') < 1.1) {     // a pale brand would leave no visible tint
        $tint = color_mix($ui, '#ffffff', 0.88);
    }
    $band   = preg_match('/^#[0-9a-f]{6}$/', $c2) ? $c2 : '#23282d'; // second colour: the contact section
    $onBand = color_contrast($band, '#ffffff') >= 4.5 ? '#ffffff' : BRAND_INK;
    return $memo[$key] = [
        'brand'       => $fill,
        'on-brand'    => $on,
        'brand-hover' => color_mix($fill, $on === '#ffffff' ? '#000000' : '#ffffff', $on === '#ffffff' ? 0.18 : 0.25),
        'brand-ui'    => $ui,
        'brand-tint'  => $tint,
        'brand-line'  => color_mix($c, '#ffffff', 0.6),
        'brand-text'  => color_readable($c, $tint),
        'band'        => $band,
        'on-band'     => $onBand,
    ];
}

/** Background and text colour of the customer page header. */
function brand_header_colors(): array
{
    $p = brand_palette();
    return match (brand_choice('brand_header', brand_headers())) {
        'brand' => [$p['brand'], $p['on-brand']],
        'dark'  => [BRAND_INK, '#ffffff'],
        default => ['#ffffff', BRAND_INK],
    };
}

/** CSS variables for customer and staff pages. */
function brand_css(): string
{
    $vars = brand_palette();
    [$head, $onHead] = brand_header_colors();
    [, $display, $text] = brand_fonts()[brand_choice('brand_font', brand_fonts())];
    [, $r, $rs, $rb] = brand_shapes()[brand_choice('brand_shape', brand_shapes())];
    $sys   = ', system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
    $vars += [
        'head' => $head, 'on-head' => $onHead,
        'display' => $display . $sys, 'bs-body-font-family' => $text . $sys,
        'r' => $r, 'r-s' => $rs, 'r-btn' => $rb, 'radius' => $r, 'radius-sm' => $rs,
        'track' => brand_choice('brand_font', brand_fonts()) === 'archivo' ? '-.015em' : '0', 'words' => brand_choice('brand_font', brand_fonts()) === 'jakarta' ? '.08em' : '0',
        'brand-rgb' => implode(',', hex_rgb($vars['brand'])), 'brand-text-rgb' => implode(',', hex_rgb($vars['brand-text'])),
    ];
    $css = '';
    foreach ($vars as $k => $v) {
        $css .= '--' . $k . ':' . $v . ';';
    }
    return ':root{' . $css . '}';
}

/** <link rel="preload"> for the chosen typeface. */
function brand_font_preload(): string
{
    $out = '';
    foreach (brand_fonts()[brand_choice('brand_font', brand_fonts())][3] as $f) {
        $out .= '<link rel="preload" href="' . e(url('assets/vendor/fonts/' . $f . '.woff2')) . '" as="font" type="font/woff2" crossorigin>';
    }
    return $out;
}

/**
 * What the logo looks like: size, see-through or not, and its main colours with their share of the picture.
 * Worked out once per uploaded logo and kept in settings.
 */
function logo_info(): ?array
{
    $file = setting('brand_logo_file');
    if ($file === '') {
        return null;
    }
    $info = json_decode(setting('brand_logo_info'), true);
    if (is_array($info) && ($info['f'] ?? '') === $file) {
        return $info;
    }
    $info = ['f' => $file, 'w' => 0, 'h' => 0, 'clear' => false, 'colors' => []];
    $path = STORAGE_ROOT . '/uploads/' . $file;
    if (function_exists('imagecreatetruecolor') && is_file($path) && ($src = @imagecreatefromstring((string) file_get_contents($path)))) {
        [$w, $h] = [imagesx($src), imagesy($src)];
        [$tw, $th] = $w >= $h ? [64, max(1, (int) round(64 * $h / $w))] : [max(1, (int) round(64 * $w / $h)), 64];
        $img = imagecreatetruecolor($tw, $th);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagecopyresampled($img, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
        $n = $clear = 0;
        $count = [];
        for ($y = 0; $y < $th; $y++) {
            for ($x = 0; $x < $tw; $x++) {
                $p = imagecolorat($img, $x, $y);
                if ((($p >> 24) & 0x7f) > 90) {
                    $clear++;
                    continue;
                }
                $k = sprintf('#%02x%02x%02x', ...array_map(fn($s) => min(255, (int) round((($p >> $s) & 255) / 51) * 51), [16, 8, 0]));
                $count[$k] = ($count[$k] ?? 0) + 1;
                $n++;
            }
        }
        arsort($count);
        $info['w'] = $w;
        $info['h'] = $h;
        $info['clear'] = $clear > 0.04 * $tw * $th;
        foreach (array_slice($count, 0, 8, true) as $k => $v) {
            $info['colors'][$k] = round($v / max(1, $n), 3);
        }
    }
    try {
        set_setting('brand_logo_info', (string) json_encode($info));
    } catch (Throwable $ex) {
        // Read-only database: just work it out again next time.
    }
    return $info;
}

/** Share (0–1) of a see-through logo that can't be seen on this background. */
function logo_lost_on(string $bg): float
{
    $info = logo_info();
    if (!$info || !$info['clear']) {
        return 0.0;
    }
    $lost = 0.0;
    foreach ($info['colors'] as $c => $share) {
        $lost += color_contrast((string) $c, $bg) < 1.6 ? (float) $share : 0.0;
    }
    return $lost;
}

/** The background a see-through logo needs behind it to be visible on $bg, or '' when it is fine as it is. */
function logo_plate(string $bg): string
{
    if (logo_lost_on($bg) < 0.35) {
        return '';
    }
    $options = ['#ffffff', brand_palette()['brand'], BRAND_INK]; // white first: it suits coloured logos best
    foreach ($options as $c) {
        if (logo_lost_on($c) < 0.2) {
            return $c;
        }
    }
    usort($options, fn($x, $y) => logo_lost_on($x) <=> logo_lost_on($y));
    return $options[0];
}

/** Is the business name shown next to the logo? "Automatic" = yes for square logos, which are usually just a symbol. */
function brand_shows_name(): bool
{
    $info = logo_info();
    return match (setting('brand_name_show')) {
        'yes'   => true,
        'no'    => false,
        default => !$info || $info['h'] === 0 || $info['w'] / $info['h'] < 1.6,
    };
}

/** The logo picture for a given background, or '' when none is uploaded. */
function logo_img(string $class, string $bg = '#ffffff', bool $decorative = false): string
{
    $logo = setting('brand_logo_file');
    if ($logo === '') {
        return '';
    }
    $plate = logo_plate($bg);
    return '<img class="' . e($class) . ($plate !== '' ? ' logo-plate' : '') . '"' . ($plate !== '' ? ' style="background:' . e($plate) . '"' : '')
        . ' src="' . e(upload_url($logo)) . '" alt="' . ($decorative ? '' : e(business_name())) . '">';
}

/** Logo and/or business name on customer pages. */
function brand_logo(string $bg = ''): string
{
    $bg   = $bg ?: brand_header_colors()[0];
    $name = business_name();
    $show = brand_shows_name() || setting('brand_logo_file') === '';
    return logo_img('site-logo', $bg, $show) . ($show ? '<span class="site-name' . (mb_strlen($name) > 22 ? ' is-long' : '') . '">' . e($name) . '</span>' : '');
}

/** Logo and name at the top of printed documents (always on white). */
function document_brand(): string
{
    return '<div class="doc-brand">' . brand_logo('#ffffff') . '</div>';
}

/** Address of the app icon (browser tab, home screen). It changes when the brand changes, so browsers fetch the new one. */
function app_icon_url(int $size): string
{
    return url('icon.php?size=' . $size) . '?v=' . substr(md5(implode('|', [setting('brand_icon_file'), setting('brand_logo_file'), brand_color(), APP_VERSION])), 0, 8);
}

/**
 * Admin only: show a page with brand settings that aren't saved yet (the live preview in Settings).
 * Nothing is stored; only looks and texts can be tried out.
 */
function brand_preview(): bool
{
    static $on = null;
    if ($on === null) {
        $on = PHP_SAPI !== 'cli' && get('brand_preview') === '1' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && (current_user()['role'] ?? '') === 'admin';
        if ($on) {
            $try = [];
            foreach (['brand_name', 'brand_color', 'brand_color2', 'brand_font', 'brand_shape', 'brand_header', 'brand_name_show', 'home_title', 'home_text'] as $k) {
                if (isset($_GET[$k]) && is_string($_GET[$k])) {
                    $try[$k] = mb_substr(trim($_GET[$k]), 0, 255);
                }
            }
            settings_all(false, $try);
            header('X-Frame-Options: SAMEORIGIN');
        }
    }
    return $on;
}

/** Drawing of a car, used where there is no photo. Takes its colours from the CSS. */
function car_art(string $class = ''): string
{
    return '<svg class="car-art ' . e($class) . '" viewBox="0 0 600 212" aria-hidden="true" focusable="false">'
        . '<path class="ca-body" d="M60 172c-12 0-17-8-16-21 1-23 8-40 20-57 17-26 37-45 74-50 62-7 150-8 202-1 46 7 84 28 116 53 48 4 84 11 100 28 9 11 11 25 9 38-1 7-5 10-12 10z"/>'
        . '<path class="ca-glass" d="M99 93c9-18 22-32 48-34l75-4v40l-119 2c-4 0-6-1-4-4zM236 55l86 1c36 4 64 19 88 38l-174 1z"/>'
        . '<path class="ca-line" d="M229 56v104M392 97c8 22 6 44-2 63M250 113h26M100 60 88 93" fill="none"/>'
        . '<path class="ca-lamp" d="M518 116c18 2 30 7 35 15l-26 1c-8 0-14-7-9-16z"/><path class="ca-tail" d="M58 104l18-1c6 0 6 14-2 18l-22 3c0-7 2-13 6-20z"/>'
        . '<circle class="ca-tyre" cx="142" cy="170" r="38"/><circle class="ca-rim" cx="142" cy="170" r="22"/><circle class="ca-tyre" cx="458" cy="170" r="38"/><circle class="ca-rim" cx="458" cy="170" r="22"/>'
        . '<path class="ca-spoke" d="M142 150v40M122 170h40M128 156l28 28M156 156l-28 28M458 150v40M438 170h40M444 156l28 28M472 156l-28 28" fill="none"/></svg>';
}

/** A car's nickname when it adds something to the model ("Perodua Myvi" + "Myvi" would only repeat it). */
function car_nickname(array $car): string
{
    $n = trim((string) $car['nickname']);
    return $n === '' || mb_stripos((string) $car['model'], $n) !== false ? '' : $n;
}

/** Photo of a car, or the drawing. */
function car_picture(array $car, int $width = 640, string $class = ''): string
{
    return !empty($car['photo'])
        ? '<img class="car-pic ' . e($class) . '" src="' . e(upload_url($car['photo'], $width)) . '" alt="' . e($car['model']) . '" loading="lazy" decoding="async">'
        : '<span class="car-pic car-pic-art ' . e($class) . '">' . car_art() . '</span>';
}

/** RM8 rather than RM8.00 where space is short; sen are shown when there are any. */
function money_short($amount): string
{
    $v = (float) $amount;
    return 'RM' . number_format($v, floor($v) === $v ? 0 : 2);
}

/** "6 hours", "1 day", "3 days", "1 day 6 h" */
function hours_label(int $h): string
{
    if ($h < 24) {
        return $h . ' hour' . ($h === 1 ? '' : 's');
    }
    $d = intdiv($h, 24);
    return $d . ' day' . ($d === 1 ? '' : 's') . ($h % 24 ? ' ' . ($h % 24) . ' h' : '');
}

/** Whole-hour price list for the live price in the browser: {hours: [price, km]}. The server always works the price out again. */
function price_list(int $max, ?int $group = null): array
{
    $out = [];
    foreach ($group ? [$group] : price_groups_in_use() as $g) { // no group: the cheapest car
        $tiers = price_tiers($g);
        for ($h = min_rental_hours($tiers); $tiers && $h <= $max; $h++) {
            $p = calculate_price($h, $tiers);
            if (!isset($out[$h]) || (float) $p['price'] < $out[$h][0]) {
                $out[$h] = [(float) $p['price'], $p['km_allowance']];
            }
        }
    }
    return $out;
}

/** Address of the booking page for a trip: /book?date=2026-12-25&time=10&hours=6&car=3 */
function trip_url(?string $pickup, ?int $hours, ?int $carId = null): string
{
    $q = [];
    if ($pickup) {
        $t = strtotime($pickup);
        $q = ['date' => date('Y-m-d', $t), 'time' => date('i', $t) === '00' ? date('G', $t) : date('G.i', $t)];
    }
    if ($hours) {
        $q['hours'] = $hours;
    }
    if ($carId) {
        $q['car'] = $carId;
    }
    return 'book' . ($q ? '?' . http_build_query($q) : '');
}

/** Pickup time from ?date=&time= (or ?pickup= in older links). */
function trip_pickup_from_get(): ?string
{
    if (get('pickup') !== '') {
        return parse_dt_local(get('pickup'));
    }
    if (!preg_match('/^(\d{1,2})(?:[.:](\d{2}))?$/', get('time'), $m)) {
        return null;
    }
    return parse_dt_local(get('date') . 'T' . str_pad($m[1], 2, '0', STR_PAD_LEFT) . ':' . ($m[2] ?? '00'));
}

/** First pickup time offered: the next whole hour that respects the minimum notice, in the daytime. */
function trip_default_pickup(): string
{
    $t = strtotime('+' . (max(0, setting_int('online_min_notice_hours')) + 1) . ' hours');
    $h = (int) date('G', $t);
    if ($h < 9 || $h > 20) { // don't suggest a pickup in the middle of the night; any time can still be chosen
        $t = strtotime(date('Y-m-d', $h > 20 ? strtotime('+1 day', $t) : $t) . ' 09:00');
    }
    return date('Y-m-d H:00:00', $t);
}

/** Pickup date, time and length, with a live price. Used on the home page and the booking page. */
function trip_form(?string $pickup, ?int $hours, string $button): string
{
    $pickup ??= trip_default_pickup();
    $min   = min_rental_hours();
    $max   = max($min, setting_int('online_max_hours'));
    $hours = $hours ?: max($min, min($max, 6));
    $chips = array_column(array_merge(...array_map('price_tiers', price_groups_in_use())), 'hours');
    $chips = array_values(array_unique(array_filter(array_map('intval', array_merge($chips, [48, 72])), fn($h) => $h >= $min && $h <= $max)));
    sort($chips);
    $sur = [];
    foreach (range(1, 7) as $d) {
        $sur[] = (float) setting('surcharge_' . $d);
    }
    $t = strtotime($pickup);
    ob_start(); ?>
    <form class="trip-form" action="<?= e(url('book')) ?>" data-trip<?= prices_differ() ? ' data-from' : '' ?> data-prices="<?= e(json_encode((object) price_list($max))) ?>" data-surcharge="<?= e(json_encode($sur)) ?>">
        <div class="tf-row">
            <div><label class="form-label" for="t_date">Pickup date</label>
                <input class="form-control" type="date" id="t_date" name="date" value="<?= e(date('Y-m-d', $t)) ?>" min="<?= e(today()) ?>" max="<?= e(date('Y-m-d', strtotime('+' . max(1, setting_int('online_max_days')) . ' days'))) ?>" required></div>
            <div><label class="form-label" for="t_time">Time</label>
                <select class="form-select" id="t_time" name="time">
                    <?php if (date('i', $t) !== '00'): ?><option value="<?= e(date('G.i', $t)) ?>" selected><?= e(date('g:i A', $t)) ?></option><?php endif; ?>
                    <?php for ($h = 0; $h < 24; $h++): ?><option value="<?= $h ?>" <?= date('i', $t) === '00' && (int) date('G', $t) === $h ? 'selected' : '' ?>><?= e(date('g:i A', mktime($h, 0))) ?></option><?php endfor; ?>
                </select></div>
        </div>
        <div class="tf-hours">
            <label class="form-label" for="t_hours">How many hours?</label>
            <div class="stepper">
                <button type="button" data-step="-1" aria-label="One hour less"><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                <input id="t_hours" name="hours" type="number" inputmode="numeric" min="<?= $min ?>" max="<?= $max ?>" value="<?= (int) $hours ?>" required>
                <button type="button" data-step="1" aria-label="One hour more"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
            </div>
            <div class="chips" data-hours-for="t_hours">
                <?php foreach ($chips as $h): ?><button type="button" class="chip" data-hours="<?= $h ?>"><?= e($h >= 24 && $h % 24 === 0 ? hours_label($h) : $h . ' h') ?></button><?php endforeach; ?>
            </div>
        </div>
        <div class="tf-end">
            <div class="tf-price" aria-live="polite" data-trip-out hidden><strong data-out-price></strong><span data-out-note></span></div>
            <button class="btn btn-primary btn-lg"><?= e($button) ?></button>
        </div>
    </form>
    <?php
    return (string) ob_get_clean();
}

/** The owner's own questions for the home page: "question / answer" blocks with a blank line between. @return list<array{0:string,1:string}> */
function home_faq(): array
{
    $out = [];
    foreach (preg_split('/\n\s*\n/', trim(setting('home_faq'))) ?: [] as $block) {
        [$ask, $answer] = array_pad(explode("\n", trim($block), 2), 2, '');
        if (trim($ask) !== '' && trim($answer) !== '') {
            $out[] = [trim($ask), trim($answer)];
        }
    }
    return $out;
}

/** Only http(s) links from Settings are ever shown. */
function safe_link(string $url): string
{
    return preg_match('~^https?://[^\s"<>]+$~i', $url) ? $url : '';
}

/** Logo or mark + business name in the staff menu. */
function staff_brand(): string
{
    $name = business_name();
    $show = brand_shows_name() || setting('brand_logo_file') === '';
    return (logo_img('', '#ffffff', $show) ?: '<span class="brand-mark"><i class="bi bi-car-front-fill" aria-hidden="true"></i></span>')
        . ($show ? '<span class="brand-text' . (mb_strlen($name) > 22 ? ' is-long' : '') . '">' . e($name) . '</span>' : '');
}
