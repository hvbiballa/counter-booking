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

// Fixed charge rules.
const LATE_FEE_PER_HOUR = 9.00;   // RM per full hour late
const EXTRA_KM_TIER_KM  = 50;     // first km over the allowance charged at EXTRA_KM_RATE_1
const EXTRA_KM_RATE_1   = 0.60;   // RM per km, first 50 km over
const EXTRA_KM_RATE_2   = 1.00;   // RM per km, beyond the first 50 km over

/** Late return fee: RM9 for each full hour (part hours are not counted). */
function late_fee(int $fullHours): string
{
    return number_format(max(0, $fullHours) * LATE_FEE_PER_HOUR, 2, '.', '');
}

function late_fee_description(int $fullHours, string $extra = ''): string
{
    return 'Late return: ' . $fullHours . ' full hour' . ($fullHours === 1 ? '' : 's') . ' × ' . money(LATE_FEE_PER_HOUR) . ($extra !== '' ? ' ' . $extra : '');
}

/** Extra km fee: RM0.60/km for the first 50 km over the allowance, then RM1/km. */
function extra_km_fee(int $overKm): string
{
    $over  = max(0, $overKm);
    $tier1 = min($over, EXTRA_KM_TIER_KM);
    $tier2 = max(0, $over - EXTRA_KM_TIER_KM);
    return number_format($tier1 * EXTRA_KM_RATE_1 + $tier2 * EXTRA_KM_RATE_2, 2, '.', '');
}

function extra_km_description(int $overKm, int $allowance): string
{
    $over  = max(0, $overKm);
    $tier1 = min($over, EXTRA_KM_TIER_KM);
    $tier2 = max(0, $over - EXTRA_KM_TIER_KM);
    $parts = number_format($tier1) . ' km × ' . money(EXTRA_KM_RATE_1)
           . ($tier2 > 0 ? ' + ' . number_format($tier2) . ' km × ' . money(EXTRA_KM_RATE_2) : '');
    return 'Extra km: ' . number_format($over) . ' km over the ' . number_format($allowance) . ' km allowance (' . $parts . ')';
}

/** Human-readable rule, for terms and settings. */
function extra_km_rule_text(): string
{
    return money(EXTRA_KM_RATE_1) . ' per km for the first ' . EXTRA_KM_TIER_KM . ' km over the allowance, then ' . money(EXTRA_KM_RATE_2) . ' per km';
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
 * Late (when switched on in Settings): RM9 per full hour after the due time, once past the grace period.
 * Extra km (always): tiered rate on the km over the allowance, see extra_km_fee().
 * @return array<int, array{type:string, description:string, amount:string}>
 */
function auto_charges(array $b, string $returnedAt, ?int $kmDriven): array
{
    $out = [];
    if (setting_on('late_fee_auto')) {
        $lateMin = (int) floor((strtotime($returnedAt) - strtotime($b['return_at'])) / 60);
        $grace   = max(0, setting_int('late_grace_minutes'));
        $hours   = (int) floor($lateMin / 60);   // full hours only
        if ($lateMin > $grace && $hours > 0) {
            $out[] = ['type' => 'late',
                'description' => late_fee_description($hours, '(returned ' . date('g:i A', strtotime($returnedAt)) . ', due ' . date('g:i A', strtotime($b['return_at'])) . ')'),
                'amount' => late_fee($hours)];
        }
    }
    if ($kmDriven !== null) {
        $allow = booking_distance($b)['allowance'];
        if ($allow !== null && $kmDriven > $allow) {
            $over = $kmDriven - $allow;
            $out[] = ['type' => 'extra_km', 'description' => extra_km_description($over, $allow), 'amount' => extra_km_fee($over)];
        }
    }
    return $out;
}

function add_charge(int $bookingId, string $type, string $description, string $amount, bool $auto, ?int $userId): int
{
    q('INSERT INTO booking_charges (booking_id, type, description, amount, auto, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$bookingId, $type, mb_substr($description, 0, 255), $amount, $auto ? 1 : 0, $userId, now()]);
    return (int) db()->lastInsertId();
}
