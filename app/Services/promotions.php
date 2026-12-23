<?php
/* ---------------------------------------------------------------
 * Promo codes
 * Valid when: active, pickup date within start/end dates,
 * total uses < max_uses, customer's uses < max_uses_per_customer.
 * Uses = bookings with this promo that are not cancelled.
 * ------------------------------------------------------------- */

function normalize_promo_code(string $code): string
{
    return strtoupper(preg_replace('/\s+/', '', $code));
}

/** Keep a promo code for this transaction, so two bookings at the same moment can't both take its last use. Lock the car first, then this. */
function lock_promo(string $code): void
{
    if (trim($code) !== '') {
        q('SELECT id FROM promotions WHERE code = ? FOR UPDATE', [normalize_promo_code($code)]);
    }
}

function find_promo(string $code): ?array
{
    $row = q('SELECT * FROM promotions WHERE code = ?', [normalize_promo_code($code)])->fetch();
    return $row ?: null;
}

function promo_uses(int $promoId, ?int $customerId = null, int $excludeBookingId = 0): int
{
    $sql    = "SELECT COUNT(*) FROM bookings WHERE promotion_id = ? AND status <> 'cancelled' AND id <> ?";
    $params = [$promoId, $excludeBookingId];
    if ($customerId !== null) {
        $sql .= ' AND customer_id = ?';
        $params[] = $customerId;
    }
    return (int) q($sql, $params)->fetchColumn();
}

/** Returns an error message, or null when the promo can be used. */
function promo_error(array $promo, ?int $customerId, string $pickupDate, int $excludeBookingId = 0): ?string
{
    if (!(int) $promo['is_active']) {
        return 'Promo code ' . $promo['code'] . ' is not active.';
    }
    if ($pickupDate < $promo['start_date'] || $pickupDate > $promo['end_date']) {
        return 'Promo code ' . $promo['code'] . ' is valid only for pickups from '
            . format_date($promo['start_date']) . ' to ' . format_date($promo['end_date']) . '.';
    }
    if ($promo['max_uses'] !== null && promo_uses((int) $promo['id'], null, $excludeBookingId) >= (int) $promo['max_uses']) {
        return 'Promo code ' . $promo['code'] . ' has reached its usage limit.';
    }
    if ($promo['max_uses_per_customer'] !== null && $customerId
        && promo_uses((int) $promo['id'], $customerId, $excludeBookingId) >= (int) $promo['max_uses_per_customer']) {
        return 'This customer has already used promo code ' . $promo['code'] . ' the maximum number of times.';
    }
    return null;
}

/** Discount amount, never more than the base price. */
function promo_discount(array $promo, string $basePrice): string
{
    $base = (float) $basePrice;
    $discount = $promo['type'] === 'percent'
        ? round($base * (float) $promo['value'] / 100, 2)
        : (float) $promo['value'];
    return number_format(min($discount, $base), 2, '.', '');
}

function promo_label(array $promo): string
{
    return $promo['type'] === 'percent'
        ? rtrim(rtrim($promo['value'], '0'), '.') . '% off'
        : money($promo['value']) . ' off';
}
