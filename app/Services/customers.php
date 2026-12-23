<?php
// Customer insights shared by the customers list and the customer page.

const LICENSE_WARN_DAYS = 14; // "license expires soon" this many days before
const FLAG_COUNT        = 2;  // no-shows / late returns (marked by staff) / over-allowance trips that flag a customer
const FLAG_RATING       = 2;  // average rating at or below this flags a customer

/**
 * SQL for one row of stats per customer (join it as a derived table: LEFT JOIN (...) s ON s.customer_id = c.id).
 * With $oneCustomer the query takes one parameter: the customer id.
 * Money columns are included; pages only show them to admins.
 */
function customer_stats_sql(bool $oneCustomer = false): string
{
    // The database may run in another time zone, so "now" and "today" come from PHP (app time).
    $now   = "'" . now() . "'";
    $today = "'" . today() . "'";
    return "SELECT b.customer_id,
                   SUM(b.status IN ('confirmed','ongoing','completed'))                    AS bookings,
                   SUM(b.status = 'completed')                                              AS completed,
                   SUM(b.status = 'no_show')                                                AS no_shows,
                   SUM(b.status = 'cancelled')                                              AS cancelled,
                   SUM(CASE WHEN b.status IN ('ongoing','completed') THEN b.duration_hours ELSE 0 END) AS hours,
                   MAX(CASE WHEN b.status IN ('ongoing','completed') THEN b.pickup_at END) AS last_visit,
                   MIN(CASE WHEN b.status = 'confirmed' AND b.return_at > $now THEN b.pickup_at END) AS next_pickup,
                   SUM(b.status = 'ongoing')                                                AS out_now,
                   SUM(b.status = 'ongoing' AND b.return_at < $now)                        AS out_overdue,
                   SUM(b.status = 'confirmed' AND DATE(b.pickup_at) = $today)            AS today_n,
                   SUM(CASE WHEN b.payment_status = 'unpaid' AND b.status IN ('ongoing','completed') THEN b.final_price - b.paid_amount ELSE 0 END)
                     + SUM((SELECT COALESCE(SUM(ch.amount), 0) FROM booking_charges ch WHERE ch.booking_id = b.id AND ch.waived = 0 AND ch.paid_at IS NULL)) AS owed,
                   ROUND(AVG(b.rating), 1)                                                  AS avg_rating,
                   SUM(EXISTS (SELECT 1 FROM booking_tags t WHERE t.booking_id = b.id AND t.tag = 'late_return')) AS late,
                   SUM(b.status = 'completed' AND b.km_allowance IS NOT NULL
                       AND b.mileage_return - b.mileage_pickup > b.km_allowance)            AS over_km,
                   SUM(CASE WHEN b.status IN ('ongoing','completed') THEN b.final_price ELSE 0 END) AS total_value,
                   SUM(CASE WHEN b.status IN ('ongoing','completed') THEN b.discount ELSE 0 END)    AS discounts
              FROM bookings b
             " . ($oneCustomer ? 'WHERE b.customer_id = ?' : '') . "
             GROUP BY b.customer_id";
}

/** SQL condition (on the stats alias s) that matches flagged customers. */
function customer_flag_sql(string $s = 's'): string
{
    $n = FLAG_COUNT;
    return "($s.no_shows >= $n OR $s.late >= $n OR $s.over_km >= $n OR ($s.avg_rating IS NOT NULL AND $s.avg_rating <= " . FLAG_RATING . '))';
}

/** Why a customer is flagged, as short phrases ("2 no-shows", "rated 1.5★"). Empty = not flagged. */
function customer_flags(array $s): array
{
    $out = [];
    if ((int) ($s['no_shows'] ?? 0) >= FLAG_COUNT) {
        $out[] = (int) $s['no_shows'] . ' no-shows';
    }
    if ((int) ($s['late'] ?? 0) >= FLAG_COUNT) {
        $out[] = (int) $s['late'] . ' late returns';
    }
    if ((int) ($s['over_km'] ?? 0) >= FLAG_COUNT) {
        $out[] = (int) $s['over_km'] . '× over km allowance';
    }
    if (($s['avg_rating'] ?? null) !== null && (float) $s['avg_rating'] <= FLAG_RATING) {
        $out[] = 'rated ' . rtrim(rtrim((string) $s['avg_rating'], '0'), '.') . '★';
    }
    return $out;
}

/** Licence state: ['expired'|'soon'|'ok', days left]. */
function license_state(string $expiry): array
{
    $days = (int) floor((strtotime($expiry) - strtotime(today())) / 86400);
    return [$days < 0 ? 'expired' : ($days <= LICENSE_WARN_DAYS ? 'soon' : 'ok'), $days];
}

/** "today", "yesterday", "3 days ago", "2 weeks ago", "5 months ago". */
function ago(?string $dt): string
{
    if (!$dt) {
        return '';
    }
    $days = (int) floor((strtotime(today()) - strtotime(date('Y-m-d', strtotime($dt)))) / 86400);
    if ($days <= 0) {
        return 'today';
    }
    if ($days === 1) {
        return 'yesterday';
    }
    if ($days < 14) {
        return $days . ' days ago';
    }
    if ($days < 60) {
        return intdiv($days, 7) . ' weeks ago';
    }
    if ($days < 730) {
        return intdiv($days, 30) . ' months ago';
    }
    return intdiv($days, 365) . ' years ago';
}

/** How many times each issue tag was marked on this customer's bookings: [tag => n], in definition order. */
function customer_tag_counts(int $customerId): array
{
    $counts = [];
    foreach (q('SELECT t.tag, COUNT(*) AS n FROM booking_tags t JOIN bookings b ON b.id = t.booking_id
                 WHERE b.customer_id = ? GROUP BY t.tag', [$customerId])->fetchAll() as $r) {
        $counts[$r['tag']] = (int) $r['n'];
    }
    $out = [];
    foreach (array_keys(booking_tag_defs()) as $k) {
        if (isset($counts[$k])) {
            $out[$k] = $counts[$k];
        }
    }
    return $out;
}
