<?php
// Terms of use: stored as versions (every save is kept). The current terms are the latest version.
//
// Section text format (simple, so admin can edit it in a plain text box):
//   - A blank line starts a new paragraph.
//   - Lines starting with "- " become a bullet list.
//   - **bold** makes text bold.
//   - {{business}}        is replaced with the business name.
//   - {{payment_methods}} is replaced with the accepted payment methods.
//   - {{price_table}}     on its own line shows the live price and distance table.

function terms_business(): string
{
    return business_name();
}

/** Current prices, distance allowances and fees of every price group, as stored in a version snapshot. */
function terms_price_snapshot(): array
{
    $groups = [];
    foreach (price_groups() as $id => $g) {
        $tiers = array_map(fn($t) => ['hours' => (int) $t['hours'], 'price' => number_format((float) $t['price'], 2, '.', ''), 'km' => (int) $t['km_included']], price_tiers((int) $id));
        if ($tiers) {
            $groups[] = ['id' => (int) $id, 'name' => $g['name'], 'rates' => group_rates((int) $id), 'tiers' => $tiers];
        }
    }
    return ['groups' => $groups];
}

/** The price groups of a snapshot. Versions saved before v2.1 are one plain list, with the fees that were fixed then. */
function terms_groups(array $prices): array
{
    return $prices['groups'] ?? ($prices ? [['id' => PRICE_GROUP_STANDARD, 'name' => '', 'tiers' => $prices,
        'rates' => ['late' => '9.00', 'first' => 50, 'rate1' => '0.60', 'rate2' => '1.00', 'ext' => null]]] : []);
}

/** Km included in a package, also for versions saved when allowances were set per hour. */
function terms_tier_km(array $t): int
{
    return isset($t['km']) ? (int) $t['km'] : (int) $t['hours'] * (int) ($t['km_per_hour'] ?? 0);
}

/** The latest version. Creates the first version from the default text if there is none yet. */
function terms_current(): array
{
    $row = q('SELECT * FROM terms_versions ORDER BY id DESC LIMIT 1')->fetch();
    if (!$row) {
        terms_save(terms_default_sections(), 'initial', 'First version', null);
        $row = q('SELECT * FROM terms_versions ORDER BY id DESC LIMIT 1')->fetch();
    }
    return terms_decode($row);
}

function terms_version(int $id): ?array
{
    $row = q('SELECT v.*, u.name AS created_by_name FROM terms_versions v LEFT JOIN users u ON u.id = v.created_by WHERE v.id = ?', [$id])->fetch();
    return $row ? terms_decode($row) : null;
}

function terms_decode(array $row): array
{
    $row['sections'] = json_decode($row['sections'], true) ?: [];
    $row['prices']   = json_decode($row['prices'], true) ?: [];
    return $row;
}

/** Save a new version and return its id. */
function terms_save(array $sections, string $type, string $note, ?int $userId, ?array $prices = null): int
{
    q('INSERT INTO terms_versions (sections, prices, change_type, note, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?)', [
        json_encode(array_values($sections), JSON_UNESCAPED_UNICODE),
        json_encode($prices ?? terms_price_snapshot()),
        $type, mb_substr($note, 0, 255), $userId, now(),
    ]);
    return (int) db()->lastInsertId();
}

/**
 * Called after prices or allowances change: saves a new version with the same text and the new prices,
 * so the terms' "last updated" date moves and the old prices stay in the history.
 */
function terms_record_price_change(?int $userId): void
{
    try {
        $current = terms_current();
        $new     = terms_price_snapshot();
        if ($new == $current['prices']) {
            return;
        }
        terms_save($current['sections'], 'prices', 'Prices updated: ' . terms_price_diff($current['prices'], $new), $userId, $new);
    } catch (Throwable $ex) {
        error_log('Terms price update failed: ' . $ex->getMessage());
    }
}

/** Short description of what changed between two price snapshots. */
function terms_price_diff(array $old, array $new): string
{
    $old = array_column(terms_groups($old), null, 'id');
    $new = array_column(terms_groups($new), null, 'id');
    $parts = [];
    foreach ($new as $id => $g) {
        if (!isset($old[$id])) {
            $parts[] = 'price group ' . $g['name'] . ' added';
            continue;
        }
        $in = count($new) > 1 ? $g['name'] . ' ' : '';
        if ($old[$id]['name'] !== '' && $old[$id]['name'] !== $g['name']) {
            $parts[] = $old[$id]['name'] . ' renamed ' . $g['name'];
        }
        $o = array_column($old[$id]['tiers'], null, 'hours');
        $n = array_column($g['tiers'], null, 'hours');
        foreach ($n as $h => $t) {
            if (!isset($o[$h])) {
                $parts[] = $in . $h . 'h added (' . money($t['price']) . ', ' . number_format(terms_tier_km($t)) . ' km)';
                continue;
            }
            if ($o[$h]['price'] !== $t['price']) {
                $parts[] = $in . $h . 'h ' . money($o[$h]['price']) . ' → ' . money($t['price']);
            }
            if (terms_tier_km($o[$h]) !== terms_tier_km($t)) {
                $parts[] = $in . $h . 'h ' . number_format(terms_tier_km($o[$h])) . ' → ' . number_format(terms_tier_km($t)) . ' km';
            }
        }
        foreach (array_diff_key($o, $n) as $h => $_) {
            $parts[] = $in . $h . 'h removed';
        }
        [$a, $b] = [$old[$id]['rates'], $g['rates']];
        if ($a['late'] !== $b['late']) {
            $parts[] = $in . 'late fee ' . money($a['late']) . ' → ' . money($b['late']);
        }
        if (extra_km_rule_text($a) !== extra_km_rule_text($b)) {
            $parts[] = $in . 'extra km now ' . extra_km_rule_text($b);
        }
        if ($a['ext'] !== $b['ext']) {
            $parts[] = $in . 'extra time ' . ($a['ext'] !== null ? money($a['ext']) . ' → ' : '') . money($b['ext']) . ' per hour';
        }
    }
    foreach (array_diff_key($old, $new) as $g) {
        $parts[] = 'price group ' . $g['name'] . ' removed';
    }
    return $parts ? implode('; ', $parts) : 'no visible change';
}

/** How the allowance works between packages, with an example from the current ones. '' when there is nothing in between. */
function terms_allowance_example(array $prices): string
{
    $prices = array_map(fn($t) => ['hours' => (int) $t['hours'], 'km_included' => terms_tier_km($t)], $prices);
    $hours  = array_column($prices, 'hours');
    sort($hours);
    $line = '';
    foreach ($hours as $i => $h) {
        if (isset($hours[$i + 1]) && $hours[$i + 1] - $h > 1) {
            $eg   = $hours[$i + 1] - 1;
            $line = 'Hours between two packages get a distance in proportion, e.g. ' . format_hours($eg) . ': ' . number_format(km_allowance($eg, $prices)) . ' km. ';
            break;
        }
    }
    $max = $hours ? max($hours) : 0;
    return $max ? $line . 'Longer rentals: each full ' . format_hours($max) . ' gets ' . number_format(km_allowance($max, $prices)) . ' km, plus the distance for the hours left over' : '';
}

/** Price, distance and fee tables (HTML), one for each price group. */
function terms_price_table(array $prices): string
{
    $groups = terms_groups($prices);
    $list = fn(array $lines) => $lines ? '<ul class="small">' . implode('', array_map(fn($x) => '<li>' . e($x) . '</li>', $lines)) . '</ul>' : '';
    $html = '';
    foreach ($groups as $g) {
        if (count($groups) > 1) {
            $html .= '<h3 class="h6 mt-3">' . e($g['name']) . '</h3>';
        }
        $html .= '<div class="table-responsive"><table class="table table-sm price-table"><thead><tr>'
              . '<th>Package</th><th class="text-end">Price</th><th class="text-end">Distance allowance</th></tr></thead><tbody>';
        foreach ($g['tiers'] as $t) {
            $html .= '<tr><td>' . e(format_hours((int) $t['hours'])) . '</td><td class="text-end fw-semibold">' . money($t['price']) . '</td>'
                   . '<td class="text-end">' . number_format(terms_tier_km($t)) . ' km</td></tr>';
        }
        $html .= '</tbody></table></div>' . $list(array_filter([
            'Shortest rental: ' . format_hours(min_rental_hours($g['tiers'])),
            terms_allowance_example($g['tiers']),
            'Late return: ' . money($g['rates']['late']) . ' for each full hour late',
            'Distance over the allowance: ' . extra_km_rule_text($g['rates']),
            $g['rates']['ext'] !== null ? 'More time during a rental, if the car is free: ' . money($g['rates']['ext']) . ' for each extra hour' : '',
        ]));
    }
    // From Settings: shown with the current prices only.
    if ($groups && array_column($groups, 'tiers') == array_column(terms_groups(terms_price_snapshot()), 'tiers')) {
        $extra = [];
        foreach (weekday_names() as $n => $day) {
            $pct = (float) setting('surcharge_' . $n);
            if ($pct > 0) {
                $extra[] = $day . ' pickups: +' . rtrim(rtrim(number_format($pct, 1), '0'), '.') . '%';
            }
        }
        if (setting_on('late_fee_auto') && setting_int('late_grace_minutes')) {
            $extra[] = 'Late fees start after ' . setting_int('late_grace_minutes') . ' minutes of grace';
        }
        $extra[] = 'Traffic summons (saman) issued during the rental are charged to the customer';
        $html .= $list($extra);
    }
    return $html;
}

/** Sentences in the terms that no longer fit the settings (the admin has to change the text). @return list<string> */
function terms_outdated(): array
{
    $text = implode("\n", array_column(terms_current()['sections'], 'body'));
    return array_keys(array_filter([
        'Prices are the same for every car' => prices_differ() && stripos($text, 'same for every car') !== false,
        'Return the car to our counter'     => locations_on() && stripos($text, 'return the car to our counter') !== false,
    ]));
}

/** Render one section's text into safe HTML. */
function terms_render_body(string $body, array $prices): string
{
    $methods = array_values(payment_methods());
    $methodsText = count($methods) > 1 ? implode(', ', array_slice($methods, 0, -1)) . ' or ' . end($methods) : implode('', $methods);

    $inline = function (string $text) use ($methodsText): string {
        $html = e($text);
        $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
        return str_replace(['{{business}}', '{{payment_methods}}'], [e(terms_business()), e($methodsText)], $html);
    };

    $out    = '';
    $blocks = preg_split('/\R\s*\R/', trim(str_replace("\r", '', $body)));
    foreach ($blocks as $block) {
        $lines = array_values(array_filter(array_map('rtrim', explode("\n", $block)), fn($l) => trim($l) !== ''));
        if (!$lines) {
            continue;
        }
        if (count($lines) === 1 && trim($lines[0]) === '{{price_table}}') {
            $out .= terms_price_table($prices);
            continue;
        }
        // Bullet lines and normal lines can be mixed in one block; group consecutive bullets.
        $inList = false;
        $para   = [];
        foreach ($lines as $line) {
            if (preg_match('/^\s*[-•]\s+(.*)$/u', $line, $m)) {
                if ($para) {
                    $out .= '<p>' . implode('<br>', $para) . '</p>';
                    $para = [];
                }
                if (!$inList) {
                    $out .= '<ul>';
                    $inList = true;
                }
                $out .= '<li>' . $inline($m[1]) . '</li>';
            } else {
                if ($inList) {
                    $out .= '</ul>';
                    $inList = false;
                }
                $para[] = $inline(trim($line));
            }
        }
        if ($inList) {
            $out .= '</ul>';
        }
        if ($para) {
            $out .= '<p>' . implode('<br>', $para) . '</p>';
        }
    }
    return $out;
}

function terms_change_types(): array
{
    return ['initial' => ['First version', 'st-cancelled'], 'content' => ['Text edited', 'st-confirmed'],
            'prices' => ['Prices updated', 'st-ongoing'], 'restore' => ['Restored', 'st-completed']];
}

/** Starting text. Admin can change all of it on the Terms page. */
function terms_default_sections(): array
{
    return [
        ['title' => 'In short', 'body' => <<<TXT
- Bring your IC or passport and a driving licence that is valid for the whole rental.
- Cars are rented by the hour, in whole hours. You pay the full price in one payment.
- Every booking includes a distance allowance. Stay within it.
- Payments are not refundable.
- Return the car on time, in the same condition, with the same fuel level.
- If a warning light comes on, stop safely and call us.
TXT],
        ['title' => 'About these terms', 'body' => <<<TXT
These terms apply when you rent a car from {{business}}. By making a booking or taking a car, you agree to them. If anything is unclear, ask our staff at the counter before you pay or take the car.
TXT],
        ['title' => 'Who can rent', 'body' => <<<TXT
- You must show your Malaysian IC or your passport. These details are recorded with your booking.
- You must hold a driving licence that is valid in Malaysia for the type of car rented, and it must stay valid for the whole rental. If your licence expires before the return time, we may refuse the rental.
- You must meet the minimum age to hold that licence.
- Only the person named on the booking may drive the car, unless we agree otherwise at the counter.
- We may refuse a rental at our discretion, for example if the documents shown are not valid.
TXT],
        ['title' => 'Bookings', 'body' => <<<TXT
- Bookings are made for a specific car, a pickup time and a number of whole hours. The return time is the pickup time plus those hours.
- The car is held for you only for the booked time. Another customer may have it right before or right after you.
- A booking can be changed before pickup and before payment, if the car is free for the new time.
- If you do not arrive at the pickup time, we may mark the booking as a no-show and give the car to another customer.
- In rare cases, for example if a car needs urgent repair, we may offer you a different car or cancel the booking.
TXT],
        ['title' => 'Prices and distance allowance', 'body' => <<<TXT
The price depends on the car. We charge the cheapest combination of the packages below that covers your booked hours. For example, a 9-hour booking is charged as the 10-hour package if that is cheaper.

{{price_table}}

- Your booking includes a distance allowance based on the hours you book. The table shows it for each package; for hours in between it goes up in proportion, and longer rentals get the longest package's allowance for each full block of its hours, plus the allowance for the hours left over.
- The car's mileage is recorded at pickup and at return, and the distance driven is compared with your allowance.
- If you drive more than your allowance, an extra charge applies at the rate shown under the table.
- Your price and allowance are fixed when the booking is made. Later changes to this table do not affect your booking.
- Promo codes are applied by our staff at the counter. Each code has its own validity dates and usage limits, only one code can be used per booking, and codes cannot be exchanged for cash.
- Charges for late return, extra distance, fuel, cleaning or damage are not included in the rental price and are charged separately.
TXT],
        ['title' => 'Payment and refunds', 'body' => <<<TXT
- The full rental price is paid in one payment. No deposit is taken.
- We accept {{payment_methods}}. For transfers, we may keep a copy of your payment proof.
- Payments are not refundable, including for cancellations, no-shows and early returns.
TXT],
        ['title' => 'Pickup and return', 'body' => <<<TXT
- At pickup, check the car with our staff and point out any existing damage. The mileage is recorded when you take the car and when you return it.
- Return the car to the agreed return place by the return time, with the key and any items supplied with the car.
- **Late return:** if you expect to be late, contact us before the return time. Late returns may be charged for the extra time and may affect future bookings, especially if another customer is waiting for the car.
- **Fuel:** return the car with at least the same fuel level as when you took it. If the level is lower, a refuelling charge may apply.
- **Cleanliness:** return the car in a reasonably clean condition. A cleaning charge may apply if extra cleaning is needed.
TXT],
        ['title' => 'Using the car', 'body' => <<<TXT
- Drive safely, keep to the speed limits and follow Malaysian road laws at all times.
- Keep within your distance allowance (see Prices and distance allowance). Very high distance in a short time is checked at return.
- Do not drive under the influence of alcohol or drugs.
- Do not smoke or vape in the car.
- Do not lend, sublet or hand the car to anyone else, or use it for paid transport, racing, towing or any illegal purpose.
- Do not carry more passengers than there are seat belts, and do not overload the car.
- Do not take the car out of Malaysia.
- Use the correct fuel type shown on the fuel cap or told to you at pickup.
- Lock the car and keep the key with you when the car is parked.
TXT],
        ['title' => 'Warning lights and car problems', 'body' => <<<TXT
If any warning light comes on, or the car does not feel right, act straight away. Continuing to drive can cause serious damage.

- **High temperature / overheating** (temperature gauge in the red, red thermometer light, or steam from the bonnet): stop safely as soon as possible, switch off the engine and call us. Do not open the radiator or coolant cap while the engine is hot.
- **Check engine light:** if it stays on, drive gently to a safe place and call us for advice. If it flashes, or the car shakes or loses power, stop safely and call us.
- **Oil pressure light** (red oil can): stop safely straight away, switch off the engine and call us. Do not drive on.
- **Battery or charging light:** call us. The car may stop running, so avoid long trips until we advise you.
- **Brake warning light:** check that the handbrake is fully released. If the light stays on or the brakes feel different, stop safely and call us.
- **Tyre pressure light or a flat tyre:** slow down, stop in a safe place and call us. Do not drive on a flat tyre.
- **Any unusual noise, smell, smoke, vibration or leak:** stop safely and call us.

Damage caused by ignoring a warning light or continuing to drive after a problem may be charged to you.
TXT],
        ['title' => 'Accidents, breakdowns and damage', 'body' => <<<TXT
- Tell us straight away about any accident, damage, warning light or breakdown. Do not arrange repairs yourself unless we agree.
- For an accident, also make a police report as required by Malaysian law, and give us a copy.
- You are responsible for loss of or damage to the car during the rental, including the tyres, glass, interior and key, when it is caused by you or anyone driving the car, or by not following these terms.
- Damage is assessed by us and charged separately from the rental price. Normal wear and tear is not charged.
- If the car breaks down through no fault of yours, we will help arrange a replacement car or another solution where possible.
TXT],
        ['title' => 'Fines and summonses', 'body' => <<<TXT
Traffic fines, summonses, tolls and parking charges incurred during your rental are your responsibility. If a summons is sent to us after the rental, we may give your details to the authority that issued it, or ask you to pay it.
TXT],
        ['title' => 'Personal belongings', 'body' => <<<TXT
Please check the car for your belongings before returning it. We are not responsible for items left in the car, but we will try to keep any items we find and contact you.
TXT],
        ['title' => 'Your personal data', 'body' => <<<TXT
To manage rentals, we record your name, IC or passport number, phone number, driving licence expiry date, and, if you give them, your faculty and an emergency contact. We also keep your booking history, mileage and distance records, payment records and staff notes about each rental.

- We use this information only to run your bookings, contact you about them, keep our cars safe, and deal with fines, damage or disputes.
- Only our staff can see it, through a password-protected system. We do not sell it or share it, except where the law requires it or as described under Fines and summonses.
- We handle personal data in line with Malaysia's Personal Data Protection Act 2010. You can ask at the counter to see or correct your details.
TXT],
        ['title' => 'Liability', 'body' => <<<TXT
We keep our cars maintained and roadworthy. To the extent allowed by law, we are not responsible for indirect losses, such as missed appointments or travel costs, caused by a delay, breakdown or a car not being available. Nothing in these terms limits your rights as a consumer under Malaysian law.
TXT],
        ['title' => 'Changes to these terms', 'body' => <<<TXT
We may update these terms from time to time, including when prices or distance allowances change. The date at the top shows the latest version. The terms that apply to your rental are the ones in place when you made the booking.
TXT],
        ['title' => 'Governing law', 'body' => <<<TXT
These terms are governed by the laws of Malaysia.
TXT],
        ['title' => 'Contact', 'body' => <<<TXT
For questions about a booking or these terms, speak to our staff at the {{business}} counter, or use the contact details shown at the counter.
TXT],
    ];
}

/** Render a whole version. Returns ['summary' => html, 'toc' => html, 'body' => html]. */
function terms_render(array $sections, array $prices): array
{
    $out = ['summary' => '', 'toc' => '', 'body' => ''];
    $n   = 0;
    foreach (array_values($sections) as $i => $s) {
        $title = trim((string) ($s['title'] ?? ''));
        $html  = terms_render_body((string) ($s['body'] ?? ''), $prices);
        // A first section called "In short" is shown as a highlighted summary, without a number.
        if ($i === 0 && strcasecmp($title, 'In short') === 0) {
            $out['summary'] = '<div class="terms-summary mb-4"><strong>' . e($title) . '</strong><div class="mt-1">' . $html . '</div></div>';
            continue;
        }
        $n++;
        $anchor = 's' . $n;
        $out['toc']  .= '<li><a href="#' . $anchor . '">' . e($title) . '</a></li>';
        $out['body'] .= '<h2 id="' . $anchor . '">' . $n . '. ' . e($title) . '</h2>' . $html;
    }
    return $out;
}
