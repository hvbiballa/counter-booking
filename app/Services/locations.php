<?php
// Pickup and drop-off places (Settings > Locations). A place is stored as text: the name of a location
// in the list, or an address staff typed in. A car is where its last rental ended; an admin can correct it.

/** The admin's list. The first one counts for cars that have no place yet. */
function locations(): array
{
    return $GLOBALS['locationCache'] ??= q('SELECT * FROM locations ORDER BY id')->fetchAll();
}

/** Switched on, with at least one location. */
function locations_on(): bool
{
    return setting_on('locations_on') && locations();
}

function place_default(): string
{
    return locations()[0]['name'] ?? '';
}

function place_same(?string $a, ?string $b): bool
{
    return mb_strtolower(trim((string) $a)) === mb_strtolower(trim((string) $b));
}

/** The location with this name, or null for a typed address. */
function place_listed(?string $place): ?array
{
    foreach (locations() as $l) {
        if (place_same($l['name'], $place)) {
            return $l;
        }
    }
    return null;
}

/** What a place field sent: a name from the list, a typed address, or '' for the default. */
function place_input(string $choice, string $typed): string
{
    if ($choice === '__other') {
        $typed = mb_substr(trim(preg_replace('/\s+/u', ' ', $typed)), 0, 255);
        return place_listed($typed)['name'] ?? $typed;
    }
    return place_listed($choice)['name'] ?? '';
}

function post_place(string $name): string
{
    return place_input(post($name), post($name . '_other'));
}

/** Where a car will be at a time: where the rental before it ends, or where it is now. */
function car_place_at(int $carId, string $at, int $exceptBooking = 0): string
{
    $before = q("SELECT return_place FROM bookings WHERE car_id = ? AND id <> ? AND status IN ('confirmed', 'ongoing') AND pickup_at < ?
                  ORDER BY pickup_at DESC LIMIT 1", [$carId, $exceptBooking, $at])->fetch();
    return ($before ? $before['return_place'] : null) ?: q('SELECT place FROM cars WHERE id = ?', [$carId])->fetchColumn() ?: place_default();
}

/**
 * Must the car be moved for this booking? Before its pickup, or after its return for the next one.
 * @return list<string>
 */
function place_warnings(array $b): array
{
    if (!locations_on() || !in_array($b['status'], ['confirmed', 'ongoing'], true)) {
        return [];
    }
    $out = [];
    $pickup = $b['pickup_place'] ?: place_default();
    $return = $b['return_place'] ?: $pickup;
    if ($b['status'] === 'confirmed' && !place_same($at = car_place_at((int) $b['car_id'], $b['pickup_at'], (int) $b['id']), $pickup)) {
        $out[] = 'The car has to be moved from ' . $at . ' to ' . $pickup . ' before this pickup.';
    }
    $next = q("SELECT id, pickup_at, pickup_place FROM bookings WHERE car_id = ? AND id <> ? AND status = 'confirmed' AND pickup_at >= ? ORDER BY pickup_at LIMIT 1",
        [$b['car_id'], $b['id'], $b['return_at']])->fetch();
    if ($next && !place_same($next['pickup_place'] ?: place_default(), $return)) {
        $out[] = 'The car comes back to ' . $return . ', but booking #' . $next['id'] . ' picks it up at ' . ($next['pickup_place'] ?: place_default()) . ' (' . format_dt_short($next['pickup_at']) . ').';
    }
    return $out;
}

/** Pickups in the next 24 hours whose car is somewhere else. @return list<array> booking rows with 'from' */
function cars_to_move(): array
{
    $out = [];
    if (locations_on()) {
        foreach (q("SELECT b.id, b.car_id, b.pickup_at, b.pickup_place, car.nickname, car.plate_no FROM bookings b JOIN cars car ON car.id = b.car_id
                     WHERE b.status = 'confirmed' AND b.pickup_at BETWEEN ? AND ? ORDER BY b.pickup_at",
                     [date('Y-m-d H:i:s', strtotime('-1 day')), date('Y-m-d H:i:s', strtotime('+1 day'))])->fetchAll() as $b) {
            $b['pickup_place'] = $b['pickup_place'] ?: place_default();
            $b['from'] = car_place_at((int) $b['car_id'], $b['pickup_at'], (int) $b['id']);
            if (!place_same($b['from'], $b['pickup_place'])) {
                $out[] = $b;
            }
        }
    }
    return $out;
}

/** Where a car is now, for staff. */
function car_place_now(array $car): string
{
    $out = q("SELECT id, return_place FROM bookings WHERE car_id = ? AND status = 'ongoing' ORDER BY id DESC LIMIT 1", [$car['id']])->fetch();
    return $out ? 'Out with booking #' . $out['id'] . ', comes back to ' . ($out['return_place'] ?: place_default()) : ($car['place'] ?: place_default());
}

/** Pickup and return place of a booking for its customer: [pickup, return], '' when there is nothing to show. */
function booking_places(array $b): array
{
    if (!locations_on() || empty($b['pickup_place'])) {
        return [setting('business_address'), ''];
    }
    return [$b['pickup_place'], $b['return_place'] ?: $b['pickup_place']];
}

/** A place on pages anyone can open. A typed address may be somebody's home, so it is not shown there. */
function place_public(string $place): string
{
    return place_listed($place)['name'] ?? 'we tell you when we confirm';
}

/** A place as plain text for messages: name, address, map link. */
function place_text(string $place): string
{
    $l = place_listed($place);
    return $l ? implode(', ', array_filter([$l['name'], $l['address'], $l['maps_url']])) : $place;
}
