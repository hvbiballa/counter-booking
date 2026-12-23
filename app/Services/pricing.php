<?php
/* ---------------------------------------------------------------
 * Pricing
 * Price = cheapest combination of tiers that covers AT LEAST the booked hours.
 * Example (1h 8, 6h 40, 10h 60, 12h 70, 24h 90):
 *   9h  -> 10h package = RM60      16h -> 24h package = RM90
 *   11h -> 10h + 1h    = RM68      33h -> 24h + 10h   = RM150
 * Ties: fewer packages wins, then fewer covered hours.
 * ------------------------------------------------------------- */

function price_tiers(): array
{
    static $tiers = null;
    if ($tiers === null) {
        $tiers = q('SELECT id, hours, price, km_included FROM price_tiers ORDER BY hours')->fetchAll();
    }
    return $tiers;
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

/** Shortest rental: the hours of the shortest price tier. */
function min_rental_hours(?array $tiers = null): int
{
    $tiers = $tiers ?? price_tiers();
    return $tiers ? max(1, min(array_map(fn($t) => (int) $t['hours'], $tiers))) : 1;
}
