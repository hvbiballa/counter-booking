<?php
// Booking tags ("chips"): staff mark how the rental went, good (On-time return, Clean car) and bad (Late return, Dirty car).
// Each chip adds or removes stars from the customer's rating for that booking.
// Marked at hand-over (pickup chips), at return (return chips), or later on the booking page.

const RATING_BASE = 4; // stars for a normal rental with nothing marked

/**
 * [key => [label, icon, stage, tone, stars, opposite]]
 * stage: pickup | return. tone: good | bad. stars: added to / removed from the rating.
 * opposite: the chip that can't be chosen together with this one. Keys are stored; labels can change.
 */
function booking_tag_defs(): array
{
    return [
        // At pickup
        'ontime_pickup' => ['On-time pickup', 'bi-clock', 'pickup', 'good', 1, 'late_pickup'],
        'late_pickup'   => ['Late pickup', 'bi-clock-history', 'pickup', 'bad', -1, 'ontime_pickup'],
        'docs_issue'    => ['Document issue', 'bi-person-vcard', 'pickup', 'bad', -1, null],
        // At return: went well
        'ontime_return' => ['On-time return', 'bi-check2-circle', 'return', 'good', 1, 'late_return'],
        'clean'         => ['Clean car', 'bi-stars', 'return', 'good', 1, 'dirty'],
        'full_fuel'     => ['Fuel topped up', 'bi-fuel-pump-fill', 'return', 'good', 1, 'low_fuel'],
        'good_condition'=> ['Car in good condition', 'bi-shield-check', 'return', 'good', 1, 'damage'],
        'friendly'      => ['Polite / friendly', 'bi-emoji-smile', 'return', 'good', 1, 'difficult'],
        'great'         => ['Great customer', 'bi-hand-thumbs-up', 'return', 'good', 1, null],
        // At return: problems
        'late_return'   => ['Late return', 'bi-alarm', 'return', 'bad', -1, 'ontime_return'],
        'dirty'         => ['Dirty car', 'bi-trash3', 'return', 'bad', -1, 'clean'],
        'low_fuel'      => ['Low fuel', 'bi-fuel-pump', 'return', 'bad', -1, 'full_fuel'],
        'smell'         => ['Smoking / smell', 'bi-cloud-haze2', 'return', 'bad', -2, null],
        'damage'        => ['New damage', 'bi-exclamation-octagon', 'return', 'bad', -2, 'good_condition'],
        'fine'          => ['Traffic fine (saman)', 'bi-receipt', 'return', 'bad', -2, null],
        'lost_item'     => ['Lost key / item', 'bi-key', 'return', 'bad', -2, null],
        'difficult'     => ['Difficult customer', 'bi-emoji-frown', 'return', 'bad', -2, 'friendly'],
    ];
}

/** Sum of the star changes of these tags. */
function tag_stars(array $tags): int
{
    $defs = booking_tag_defs();
    return array_sum(array_map(fn($t) => $defs[$t][4] ?? 0, $tags));
}

/** Star rating that the chips give: RATING_BASE plus/minus the chips, kept between 1 and 5. */
function rating_from_tags(array $tags): int
{
    return max(1, min(5, RATING_BASE + tag_stars($tags)));
}

/** Pairs chosen together that exclude each other, e.g. [['Late return', 'On-time return']]. */
function tag_conflicts(array $tags): array
{
    $defs = booking_tag_defs();
    $out  = [];
    foreach ($tags as $t) {
        $opp = $defs[$t][5] ?? null;
        if ($opp && in_array($opp, $tags, true) && ($defs[$t][3] === 'bad')) {
            $out[] = [$defs[$t][0], $defs[$opp][0]];
        }
    }
    return $out;
}

/** Error messages for conflicting chips. */
function tag_conflict_errors(array $tags): array
{
    return array_map(fn($p) => 'Choose either "' . $p[1] . '" or "' . $p[0] . '", not both.', tag_conflicts($tags));
}

/** Tag keys for one stage ('pickup' / 'return'), or all when null. */
function booking_tag_keys(?string $stage = null): array
{
    return array_keys(array_filter(booking_tag_defs(), fn($d) => $stage === null || $d[2] === $stage));
}

/** Tags of one booking, in definition order. */
function booking_tags(int $bookingId): array
{
    return booking_tags_for([$bookingId])[$bookingId] ?? [];
}

/** [booking_id => [tag, ...]] for several bookings. */
function booking_tags_for(array $bookingIds): array
{
    $bookingIds = array_values(array_unique(array_map('intval', $bookingIds)));
    if (!$bookingIds) {
        return [];
    }
    $order = array_flip(array_keys(booking_tag_defs()));
    $out   = [];
    foreach (q('SELECT booking_id, tag FROM booking_tags WHERE booking_id IN (' . implode(',', array_fill(0, count($bookingIds), '?')) . ')', $bookingIds)->fetchAll() as $r) {
        if (isset($order[$r['tag']])) {
            $out[(int) $r['booking_id']][] = $r['tag'];
        }
    }
    foreach ($out as &$tags) {
        usort($tags, fn($a, $b) => $order[$a] <=> $order[$b]);
    }
    return $out;
}

/** Tags chosen in a form (only known keys from $allowed). */
function posted_tags(array $allowed): array
{
    $in = $_POST['tags'] ?? [];
    return is_array($in) ? array_values(array_intersect($allowed, array_map('strval', $in))) : [];
}

/**
 * Set the tags of a booking within $scope (other tags are left alone). Returns [added, removed].
 */
function save_booking_tags(int $bookingId, array $selected, array $scope, int $userId): array
{
    $current = array_values(array_intersect(booking_tags($bookingId), $scope));
    $add     = array_values(array_diff($selected, $current));
    $remove  = array_values(array_diff($current, $selected));
    foreach ($add as $t) {
        q('INSERT IGNORE INTO booking_tags (booking_id, tag, created_by, created_at) VALUES (?, ?, ?, ?)', [$bookingId, $t, $userId, now()]);
    }
    if ($remove) {
        q('DELETE FROM booking_tags WHERE booking_id = ? AND tag IN (' . implode(',', array_fill(0, count($remove), '?')) . ')',
            array_merge([$bookingId], $remove));
    }
    return [$add, $remove];
}

/** "Late return, Dirty car" */
function tag_labels(array $tags): string
{
    $defs = booking_tag_defs();
    return implode(', ', array_map(fn($t) => $defs[$t][0] ?? $t, $tags));
}

/** Toggle chips (checkboxes named tags[]) for a form, in two rows: went well / problems. */
function tag_chips_input(array $keys, array $selected = []): string
{
    $defs = booking_tag_defs();
    $html = '';
    foreach (['good' => 'Went well', 'bad' => 'Problems'] as $tone => $title) {
        $row = array_filter($keys, fn($k) => $defs[$k][3] === $tone);
        if (!$row) {
            continue;
        }
        $html .= '<div class="tag-row"><div class="tag-row-title">' . e($title) . '</div><div class="chips chips-wrap tag-input">';
        foreach ($row as $k) {
            [$label, $icon, , , $stars, $opp] = $defs[$k];
            $id = 'tag-' . $k;
            $html .= '<input type="checkbox" class="btn-check" name="tags[]" value="' . e($k) . '" id="' . e($id) . '"'
                   . ' data-stars="' . (int) $stars . '"' . ($opp ? ' data-opposite="tag-' . e($opp) . '"' : '')
                   . (in_array($k, $selected, true) ? ' checked' : '') . '>'
                   . '<label class="chip tag-' . e($tone) . '" for="' . e($id) . '"><i class="bi ' . e($icon) . '" aria-hidden="true"></i>'
                   . e($label) . '<span class="tag-w">' . ($stars > 0 ? '+' : '−') . abs($stars) . '★</span></label>';
        }
        $html .= '</div></div>';
    }
    return $html;
}

/** Read-only tag badges. */
function tag_badges(array $tags): string
{
    $defs = booking_tag_defs();
    $html = '';
    foreach ($tags as $t) {
        if (!isset($defs[$t])) {
            continue;
        }
        [$label, $icon, , $tone] = $defs[$t];
        $html .= '<span class="tag-badge tag-' . e($tone) . '"><i class="bi ' . e($icon) . '" aria-hidden="true"></i>' . e($label) . '</span>';
    }
    return $html;
}
