<?php
// Car maintenance: record types and reminder (due) calculations.
//
// Reminders come from the LATEST record of each kind:
//   Engine oil   - one reminder
//   Tyres        - two reminders, front pair and rear pair ("both" updates both)
//   Other work   - one reminder per name (e.g. "Brake pads"), only if it has a repeat interval
// Next due = mileage at service + interval_km, and/or service date + interval_months.

const MAINT_WARN_KM      = 200; // "due soon" when this many km or fewer are left
const MAINT_WARN_DAYS    = 14;  // "due soon" when this many days or fewer are left
const OIL_DEFAULT_MONTHS = 6;   // oil also expires by time
const MAINT_STAFF_EDIT_HOURS = 24; // staff can fix their own records for this long; after that, admin only

function maintenance_types(): array
{
    return ['oil' => 'Engine oil', 'tyre' => 'Tyres', 'custom' => 'Other work'];
}

function tyre_positions(): array
{
    return ['both' => 'Front and rear (all 4)', 'front' => 'Front pair', 'rear' => 'Rear pair'];
}

/** Suggestions for the "Other work" name field. */
function maintenance_suggestions(): array
{
    return ['Brake pads', 'Brake fluid', 'Battery', 'Air filter', 'Cabin filter', 'Spark plugs', 'Coolant',
            'Gearbox oil', 'Aircond service', 'Wiper blades', 'Wheel alignment', 'Tyre rotation',
            'Road tax renewal', 'Insurance renewal', 'Puspakom inspection', 'Car wash / detailing'];
}

/** What a record is, in words: "Engine oil change", "Tyre change (front pair)", "Brake pads". */
function maintenance_record_label(array $r): string
{
    if ($r['type'] === 'oil') {
        return 'Engine oil change';
    }
    if ($r['type'] === 'tyre') {
        return 'Tyre change (' . (['both' => 'all 4', 'front' => 'front pair', 'rear' => 'rear pair'][$r['tyre_position'] ?? 'both'] ?? 'all 4') . ')';
    }
    return (string) $r['title'];
}

/** Add whole months without spilling into the next month (31 Aug + 6 months = 28/29 Feb). */
function add_months(string $date, int $months): string
{
    $d   = new DateTime($date);
    $day = (int) $d->format('j');
    $d->modify('first day of this month')->modify('+' . $months . ' months');
    $d->setDate((int) $d->format('Y'), (int) $d->format('n'), min($day, (int) $d->format('t')));
    return $d->format('Y-m-d');
}

/** Reminder for one kind of maintenance, given its latest record. */
function maintenance_item(string $key, string $label, ?array $r, int $currentKm): array
{
    $item = ['key' => $key, 'label' => $label, 'record' => $r, 'next_km' => null, 'km_left' => null,
             'due_date' => null, 'days_left' => null, 'state' => 'none'];
    if (!$r) {
        return $item;
    }
    $state = 'ok';
    if ($r['interval_km']) {
        $item['next_km'] = (int) $r['mileage'] + (int) $r['interval_km'];
        $item['km_left'] = $item['next_km'] - $currentKm;
        if ($item['km_left'] <= 0) {
            $state = 'overdue';
        } elseif ($item['km_left'] <= MAINT_WARN_KM) {
            $state = 'soon';
        }
    }
    if ($r['interval_months']) {
        $item['due_date']  = add_months($r['service_date'], (int) $r['interval_months']);
        $item['days_left'] = (int) round((strtotime($item['due_date']) - strtotime(today())) / 86400);
        if ($item['days_left'] < 0) {
            $state = 'overdue';
        } elseif ($item['days_left'] <= MAINT_WARN_DAYS && $state !== 'overdue') {
            $state = 'soon';
        }
    }
    $item['state'] = $state;
    return $item;
}

/**
 * Reminder items for several cars at once.
 * @param array $cars rows with at least id and current_mileage
 * @return array<int, array<string, array>> [car_id => [key => item]]
 */
function maintenance_status(array $cars): array
{
    if (!$cars) {
        return [];
    }
    $ids  = array_map(fn($c) => (int) $c['id'], $cars);
    $rows = q('SELECT * FROM car_maintenance WHERE car_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
               ORDER BY service_date DESC, mileage DESC, id DESC', $ids)->fetchAll();

    // Latest record per car and reminder key.
    $latest = [];
    foreach ($rows as $r) {
        $car = (int) $r['car_id'];
        if ($r['type'] === 'oil') {
            $keys = ['oil'];
        } elseif ($r['type'] === 'tyre') {
            $keys = ['both' => ['tyre_front', 'tyre_rear'], 'front' => ['tyre_front'], 'rear' => ['tyre_rear']][$r['tyre_position'] ?? 'both'];
        } else {
            $keys = ['custom:' . mb_strtolower(trim((string) $r['title']))];
        }
        foreach ($keys as $k) {
            $latest[$car][$k] ??= $r;
        }
    }

    $out = [];
    foreach ($cars as $c) {
        $id    = (int) $c['id'];
        $km    = (int) $c['current_mileage'];
        $items = [];
        foreach (['oil' => 'Engine oil', 'tyre_front' => 'Front tyres', 'tyre_rear' => 'Rear tyres'] as $k => $label) {
            $items[$k] = maintenance_item($k, $label, $latest[$id][$k] ?? null, $km);
        }
        foreach ($latest[$id] ?? [] as $k => $r) {
            if (str_starts_with($k, 'custom:') && ($r['interval_km'] || $r['interval_months'])) {
                $items[$k] = maintenance_item($k, (string) $r['title'], $r, $km);
            }
        }
        $out[$id] = $items;
    }
    return $out;
}

/** Only the items that need attention, overdue first. */
function maintenance_alerts(array $items): array
{
    $alerts = array_filter($items, fn($i) => in_array($i['state'], ['soon', 'overdue'], true));
    usort($alerts, fn($a, $b) => ($b['state'] === 'overdue') <=> ($a['state'] === 'overdue'));
    return $alerts;
}

/**
 * Short due text. For warnings, only the limit(s) that triggered it are named, overdue first:
 * "Overdue by 300 km", "Due in 150 km", "Due in 9 days", "Overdue since 3 Oct 2026", "Due now".
 * For items that are fine, both limits are given: "Due in 4,000 km or in 182 days".
 */
function maintenance_due_text(array $i): string
{
    $km = $days = null;
    if ($i['km_left'] !== null) {
        $km = $i['km_left'] > 0 ? 'in ' . number_format($i['km_left']) . ' km'
            : ($i['km_left'] === 0 ? 'now' : 'overdue by ' . number_format(-$i['km_left']) . ' km');
    }
    if ($i['days_left'] !== null) {
        $days = $i['days_left'] > 0 ? 'in ' . $i['days_left'] . ' day' . ($i['days_left'] === 1 ? '' : 's')
            : ($i['days_left'] === 0 ? 'today' : 'overdue since ' . format_date($i['due_date']));
    }
    if ($i['state'] === 'ok' || $i['state'] === 'none') {
        $parts = array_filter([$km, $days]);
        return $parts ? 'Due ' . implode(' or ', $parts) : '';
    }
    $kmHit   = $i['km_left'] !== null && $i['km_left'] <= MAINT_WARN_KM;
    $daysHit = $i['days_left'] !== null && $i['days_left'] <= MAINT_WARN_DAYS;
    $parts   = [];
    if ($kmHit) {
        $parts[$i['km_left'] <= 0 ? 0 : 2] = $km;
    }
    if ($daysHit) {
        $parts[$i['days_left'] < 0 ? 1 : 3] = $days;
    }
    ksort($parts);
    $text = implode(isset($parts[0]) || isset($parts[1]) ? ', ' : ' or ', $parts);
    return ucfirst(str_starts_with($text, 'overdue') ? $text : 'due ' . $text);
}

/** Small coloured status pill, e.g. "Engine oil: due in 150 km". */
function maintenance_badge(array $i, bool $withLabel = true): string
{
    $class = ['overdue' => 'st-overdue', 'soon' => 'st-ongoing', 'ok' => 'st-completed', 'none' => 'st-cancelled'][$i['state']];
    $text  = $i['state'] === 'none' ? 'No record' : ($i['state'] === 'ok' ? 'OK' : maintenance_due_text($i));
    return '<span class="status ' . $class . '">' . ($withLabel ? e($i['label']) . ': ' : '') . e($text) . '</span>';
}

/** Worst state across a car's items: overdue > soon > ok > none. */
function maintenance_worst(array $items): string
{
    $rank = ['none' => 0, 'ok' => 1, 'soon' => 2, 'overdue' => 3];
    $worst = 'none';
    foreach ($items as $i) {
        if ($rank[$i['state']] > $rank[$worst]) {
            $worst = $i['state'];
        }
    }
    return $worst;
}

/**
 * Can the logged-in user edit this maintenance record?
 * Admin: always. Staff: only records they entered, within MAINT_STAFF_EDIT_HOURS (checked in the database's own clock,
 * because created_at is set by the database). Deleting is admin only.
 */
function maintenance_can_edit(array $rec): bool
{
    if (is_admin()) {
        return true;
    }
    $u = current_user();
    if (!$u || (int) $rec['created_by'] !== (int) $u['id']) {
        return false;
    }
    return (bool) q('SELECT created_at >= NOW() - INTERVAL ' . MAINT_STAFF_EDIT_HOURS . ' HOUR FROM car_maintenance WHERE id = ?', [(int) $rec['id']])->fetchColumn();
}

/** The logged-in staff member's own records for a car that they can still fix. */
function maintenance_own_recent(int $carId): array
{
    $u = current_user();
    if (!$u) {
        return [];
    }
    return q('SELECT * FROM car_maintenance WHERE car_id = ? AND created_by = ? AND created_at >= NOW() - INTERVAL ' . MAINT_STAFF_EDIT_HOURS . ' HOUR
               ORDER BY created_at DESC', [$carId, (int) $u['id']])->fetchAll();
}
