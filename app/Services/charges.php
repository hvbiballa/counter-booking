<?php
/* ---------------------------------------------------------------
 * Extra charges
 * ------------------------------------------------------------- */

function charge_types(): array
{
    return [
        'late'     => 'Late Return',
        'extra_km' => 'Extra km (over allowance)',
        'fuel'     => 'Fuel',
        'damage'   => 'Damage',
        'fine'     => 'Saman (Summon)',
        'cleaning' => 'Cleaning',
        'extension' => 'Extension (more time)',
        'other'    => 'Other',
    ];
}

/** Reasons staff can pick when adding a charge by hand (type => label). Older types stay in charge_types() for past charges. */
function charge_reasons(): array
{
    return ['fine' => 'Saman (Summon)', 'late' => 'Late Return', 'other' => 'Other'];
}

// The rates come from the car's price group (Pricing) and are locked into the booking: booking_rates().

/** Late return fee: a rate for each full hour (part hours are not counted). */
function late_fee(int $fullHours, array $rates): string
{
    return number_format(max(0, $fullHours) * (float) $rates['late'], 2, '.', '');
}

function late_fee_description(int $fullHours, array $rates, string $extra = ''): string
{
    return 'Late return: ' . $fullHours . ' full hour' . ($fullHours === 1 ? '' : 's') . ' × ' . money($rates['late']) . ($extra !== '' ? ' ' . $extra : '');
}

/** Extra km fee: one rate for the first km over the allowance, another for the rest. */
function extra_km_fee(int $overKm, array $rates): string
{
    $tier1 = min(max(0, $overKm), (int) $rates['first']);
    $tier2 = max(0, $overKm - (int) $rates['first']);
    return number_format($tier1 * (float) $rates['rate1'] + $tier2 * (float) $rates['rate2'], 2, '.', '');
}

function extra_km_description(int $overKm, int $allowance, array $rates): string
{
    $tier1 = min(max(0, $overKm), (int) $rates['first']);
    $tier2 = max(0, $overKm - (int) $rates['first']);
    $parts = array_filter([$tier1 ? number_format($tier1) . ' km × ' . money($rates['rate1']) : '', $tier2 ? number_format($tier2) . ' km × ' . money($rates['rate2']) : '']);
    return 'Extra km: ' . number_format(max(0, $overKm)) . ' km over the ' . number_format($allowance) . ' km allowance (' . implode(' + ', $parts) . ')';
}

/** Human-readable rule, for terms and settings. */
function extra_km_rule_text(array $rates): string
{
    if (!(int) $rates['first'] || (float) $rates['rate1'] === (float) $rates['rate2']) {
        return money($rates['rate2']) . ' per km over the allowance';
    }
    return money($rates['rate1']) . ' per km for the first ' . number_format((int) $rates['first']) . ' km over the allowance, then ' . money($rates['rate2']) . ' per km';
}

/** True when the booking already has a charge of this type that is not waived. */
function has_charge(int $bookingId, string $type): bool
{
    return (bool) q('SELECT 1 FROM booking_charges WHERE booking_id = ? AND type = ? AND waived = 0 LIMIT 1', [$bookingId, $type])->fetchColumn();
}

function booking_charges(int $bookingId): array
{
    return q('SELECT ch.*, u.name AS created_by_name, p.name AS paid_by_name FROM booking_charges ch
                LEFT JOIN users u ON u.id = ch.created_by LEFT JOIN users p ON p.id = ch.paid_by
               WHERE ch.booking_id = ? ORDER BY ch.id', [$bookingId])->fetchAll();
}

/** Unpaid, not waived total of a booking's extra charges. */
function charges_due(int $bookingId): float
{
    return (float) q('SELECT COALESCE(SUM(amount), 0) FROM booking_charges WHERE booking_id = ? AND waived = 0 AND paid_at IS NULL', [$bookingId])->fetchColumn();
}

/**
 * Fees the system works out at return.
 * Late (when switched on in Settings): the booking's rate per full hour after the due time, once past the grace period.
 * Extra km (always): tiered rate on the km over the allowance, see extra_km_fee().
 * @return array<int, array{type:string, description:string, amount:string}>
 */
function auto_charges(array $b, string $returnedAt, ?int $kmDriven): array
{
    $out = [];
    $rates = booking_rates($b);
    if (setting_on('late_fee_auto')) {
        $lateMin = (int) floor((strtotime($returnedAt) - strtotime($b['return_at'])) / 60);
        $grace   = max(0, setting_int('late_grace_minutes'));
        $hours   = (int) floor($lateMin / 60);   // full hours only
        if ($lateMin > $grace && $hours > 0) {
            $out[] = ['type' => 'late',
                'description' => late_fee_description($hours, $rates, '(returned ' . date('g:i A', strtotime($returnedAt)) . ', due ' . date('g:i A', strtotime($b['return_at'])) . ')'),
                'amount' => late_fee($hours, $rates)];
        }
    }
    if ($kmDriven !== null) {
        $allow = booking_distance($b)['allowance'];
        if ($allow !== null && $kmDriven > $allow) {
            $over = $kmDriven - $allow;
            $out[] = ['type' => 'extra_km', 'description' => extra_km_description($over, $allow, $rates), 'amount' => extra_km_fee($over, $rates)];
        }
    }
    return array_values(array_filter($out, fn($c) => (float) $c['amount'] > 0));
}

function add_charge(int $bookingId, string $type, string $description, string $amount, bool $auto, ?int $userId): int
{
    q('INSERT INTO booking_charges (booking_id, type, description, amount, auto, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$bookingId, $type, mb_substr($description, 0, 255), $amount, $auto ? 1 : 0, $userId, now()]);
    return (int) db()->lastInsertId();
}
