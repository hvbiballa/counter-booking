<?php
/* ---------------------------------------------------------------
 * Pricing
 * Price = cheapest combination of tiers that covers AT LEAST the booked hours.
 * Example (1h 8, 6h 40, 10h 60, 12h 70, 24h 90):
 *   9h  -> 10h package = RM60      16h -> 24h package = RM90
 *   11h -> 10h + 1h    = RM68      33h -> 24h + 10h   = RM150
 * Ties: fewer packages wins, then fewer covered hours.
 * ------------------------------------------------------------- */

const PRICE_GROUP_STANDARD = 1; // new cars start here; can't be deleted

/** Price groups by id. Each has its own packages and fees; every car is in one. */
function price_groups(): array
{
    return $GLOBALS['priceCache']['groups'] ??= array_column(q('SELECT * FROM price_groups ORDER BY id')->fetchAll(), null, 'id');
}

/** Packages of a price group (the standard one when none is given). */
function price_tiers(?int $groupId = null): array
{
    $groupId ??= PRICE_GROUP_STANDARD;
    return $GLOBALS['priceCache']['tiers'][$groupId] ??= q('SELECT id, hours, price, km_included FROM price_tiers WHERE group_id = ? ORDER BY hours', [$groupId])->fetchAll();
}

/** Call after changing prices, groups or a car's group. */
function price_cache_clear(): void
{
    unset($GLOBALS['priceCache']);
}

/** Ids of the groups customers can meet: those with a car in service. @return list<int> */
function price_groups_in_use(): array
{
    return $GLOBALS['priceCache']['used'] ??= array_map('intval', q("SELECT DISTINCT g.id FROM price_groups g JOIN cars c ON c.price_group_id = g.id AND c.status = 'active'
        JOIN price_tiers t ON t.group_id = g.id ORDER BY g.id")->fetchAll(PDO::FETCH_COLUMN)) ?: [PRICE_GROUP_STANDARD];
}

/** Do prices or fees depend on the car? */
function prices_differ(): bool
{
    $lists = array_map(fn($g) => json_encode([group_rates($g), array_map(fn($t) => [$t['hours'], $t['price'], $t['km_included']], price_tiers($g))]), price_groups_in_use());
    return count(array_unique($lists)) > 1;
}

/** Fees of a price group, in the form stored with a booking. */
function group_rates(?int $groupId): array
{
    $g = price_groups()[$groupId ?? PRICE_GROUP_STANDARD] ?? price_groups()[PRICE_GROUP_STANDARD];
    return ['late' => $g['late_fee'], 'first' => (int) $g['extra_km_first'], 'rate1' => $g['extra_km_rate1'], 'rate2' => $g['extra_km_rate2'], 'ext' => $g['extension_rate']];
}

/** The price group a booking was made with. */
function booking_price_group(array $b): int
{
    if (isset($b['price_group_id'], price_groups()[$b['price_group_id']])) {
        return (int) $b['price_group_id'];
    }
    return (int) (q('SELECT price_group_id FROM cars WHERE id = ?', [$b['car_id'] ?? 0])->fetchColumn() ?: PRICE_GROUP_STANDARD);
}

/** A booking's fees: the ones it was made with, so later changes don't affect it. */
function booking_rates(array $b): array
{
    return (json_decode((string) ($b['fee_rates'] ?? ''), true) ?: []) + group_rates(booking_price_group($b));
}

/**
 * @return array{price: string, covered_hours: int, breakdown: string, parts: array<int,int>, km_allowance: int}
 */
function calculate_price(int $hours, ?array $tiers = null): array
{
    $tiers = $tiers ?? price_tiers();
    if (!$tiers) {
        throw new RuntimeException('No price tiers are set. An admin must add prices first.');
    }
    if ($hours < 1) {
        throw new InvalidArgumentException('Duration must be at least 1 hour.');
    }

    // Work in cents (integers) to avoid rounding issues.
    $list = [];
    foreach ($tiers as $t) {
        $list[] = ['h' => (int) $t['hours'], 'c' => (int) round((float) $t['price'] * 100)];
    }
    $maxTier = max(array_column($list, 'h'));
    $limit   = $hours + $maxTier - 1; // a cheapest covering combination never overshoots by a full tier

    // best[h] = [cents, packages, tierIndexUsedLast] for exactly h hours
    $best    = array_fill(0, $limit + 1, null);
    $best[0] = [0, 0, -1];
    for ($h = 1; $h <= $limit; $h++) {
        foreach ($list as $i => $t) {
            if ($t['h'] > $h || $best[$h - $t['h']] === null) {
                continue;
            }
            $prev = $best[$h - $t['h']];
            $cand = [$prev[0] + $t['c'], $prev[1] + 1, $i];
            if ($best[$h] === null || $cand[0] < $best[$h][0] || ($cand[0] === $best[$h][0] && $cand[1] < $best[$h][1])) {
                $best[$h] = $cand;
            }
        }
    }

    // Pick the cheapest exact total that is >= the booked hours.
    $chosen = null;
    for ($h = $hours; $h <= $limit; $h++) {
        if ($best[$h] === null) {
            continue;
        }
        if ($chosen === null
            || $best[$h][0] < $best[$chosen][0]
            || ($best[$h][0] === $best[$chosen][0] && $best[$h][1] < $best[$chosen][1])) {
            $chosen = $h;
        }
    }

    // Rebuild which packages were used.
    $parts = [];
    for ($h = $chosen; $h > 0; $h -= $list[$best[$h][2]]['h']) {
        $tierHours = $list[$best[$h][2]]['h'];
        $parts[$tierHours] = ($parts[$tierHours] ?? 0) + 1;
    }
    krsort($parts);

    $labels = [];
    foreach ($parts as $tierHours => $count) {
        $labels[] = $tierHours . 'h' . ($count > 1 ? ' ×' . $count : '');
    }

    return [
        'price'         => number_format($best[$chosen][0] / 100, 2, '.', ''),
        'covered_hours' => $chosen,
        'breakdown'     => implode(' + ', $labels),
        'parts'         => $parts,
        'km_allowance'  => km_allowance($hours, $tiers),
    ];
}

/**
 * Km included for the hours booked (not for the packages the price used).
 * Each tier's km is a fixed point; hours between two tiers get km in proportion.
 * Above the longest tier (24h): each full block gets that tier's km, plus the rest by the same rule.
 * With 1h 25, 6h 100, 10h 150, 12h 170, 24h 250 km: 5h -> 85, 11h -> 160, 13h -> 177, 33h -> 250 + 138 = 388 km.
 * More hours never give fewer km: a longer tier set with fewer km than a shorter one counts as the shorter one's km.
 */
function km_allowance(int $hours, ?array $tiers = null): int
{
    $points = [];
    foreach ($tiers ?? price_tiers() as $t) {
        $points[(int) $t['hours']] = (int) ($t['km_included'] ?? 0);
    }
    if (!$points || $hours < 1) {
        return 0;
    }
    ksort($points);
    $top = 0;
    foreach ($points as $h => $k) {
        $points[$h] = $top = max($top, $k);
    }
    $block = (int) array_key_last($points);
    $km    = intdiv($hours, $block) * $points[$block];
    $rest  = $hours % $block;
    [$h0, $k0] = [0, 0];
    if ($rest > 0) {
        foreach ($points as $h => $k) {
            if ($h >= $rest) {
                return (int) round($km + $k0 + ($k - $k0) * ($rest - $h0) / ($h - $h0));
            }
            [$h0, $k0] = [$h, $k];
        }
    }
    return $km;
}

/** Shortest rental: the hours of the shortest package. Without packages given: the shortest of any car in service. */
function min_rental_hours(?array $tiers = null): int
{
    $tiers = $tiers ?? array_merge(...array_map('price_tiers', price_groups_in_use()));
    return $tiers ? max(1, min(array_map(fn($t) => (int) $t['hours'], $tiers))) : 1;
}
