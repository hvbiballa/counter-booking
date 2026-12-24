<?php
// Reusable HTML pieces.

/** SELECT columns needed by booking_item(). Use with: FROM bookings b JOIN customers c … JOIN cars car … */
const BOOKING_LIST_COLUMNS = 'b.id, b.pickup_at, b.return_at, b.duration_hours, b.status, b.payment_status, b.final_price, b.paid_amount,
    b.mileage_pickup, b.mileage_return, b.km_allowance, c.full_name, car.nickname, car.plate_no';

/** One booking as a list row: time first (what staff scan for), then who and which car. */
function booking_item(array $b, string $action = ''): string
{
    // $action: 'step' = hand over / return, 'pay' = record payment. Adds that button next to the row.
    $btn = match (true) {
        $action === 'pay' && $b['payment_status'] === 'unpaid' => ['payments/create.php?booking_id=' . $b['id'], 'Take payment'],
        $action === 'step' && $b['status'] === 'confirmed' => ['bookings/checkout.php?id=' . $b['id'], 'Hand over'],
        $action === 'step' && $b['status'] === 'ongoing' => ['bookings/checkin.php?id=' . $b['id'], 'Car returned'],
        default => null,
    };
    if ($btn) {
        $late = $b['status'] === 'ongoing' && $b['return_at'] < now();
        return '<div class="list-group-item row-act' . ($late ? ' is-overdue' : '') . '">' . str_replace('list-group-item list-group-item-action ', '', booking_item($b))
            . '<a class="btn ' . ($action === 'pay' ? 'btn-outline-primary' : 'btn-primary') . '" href="' . e(url($btn[0])) . '">' . $btn[1] . '</a></div>';
    }
    $overdue = $b['status'] === 'ongoing' && $b['return_at'] < now();
    ob_start(); ?>
    <a href="<?= e(url('bookings/view.php?id=' . $b['id'])) ?>"
       class="list-group-item list-group-item-action booking-row bs-<?= e($b['status']) ?><?= $overdue ? ' is-overdue' : '' ?>">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div class="when"><?= e(format_range($b['pickup_at'], $b['return_at'])) ?></div>
            <?= status_badge($b['status'], $b['return_at']) ?>
        </div>
        <div class="d-flex justify-content-between align-items-center gap-2 mt-1">
            <div class="car-line">
                <span class="who"><?= e($b['full_name']) ?></span>
                <span class="plate"><?= e($b['plate_no']) ?></span>
            </div>
            <div class="text-nowrap fw-semibold"><?= money($b['final_price']) ?></div>
        </div>
        <div class="d-flex justify-content-between align-items-center gap-2 mt-1 small">
            <span class="ref">#<?= (int) $b['id'] ?>, <?= e($b['nickname']) ?>, <?= (int) $b['duration_hours'] ?>h</span>
            <?= $b['status'] !== 'cancelled' ? payment_badge($b['payment_status'], $b['paid_amount'] ?? 0) : '' ?>
        </div>
        <?php if (isset($b['mileage_return'], $b['mileage_pickup'])):
            $d = booking_distance($b); ?>
            <div class="dist-line mt-1">
                <i class="bi bi-speedometer2" aria-hidden="true"></i>
                <?= number_format($d['km']) ?> km, <?= number_format($d['avg'], 1) ?> km/h<?php if ($d['over'] !== null && $d['over'] > 0): ?>,<?php endif; ?>
                <?php if ($d['over'] !== null && $d['over'] > 0): ?>
                    <span class="over">over by <?= number_format($d['over']) ?> km</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </a>
    <?php
    return (string) ob_get_clean();
}

/** Small label/value pair used on detail pages. */
function detail(string $label, string $valueHtml, string $col = 'col-6'): string
{
    return '<div class="kv ' . e($col) . '"><small>' . e($label) . '</small><div class="kv-value">' . $valueHtml . '</div></div>';
}

/** The "gap between rentals" switch and minutes, used in the admin settings and the staff settings. */
function gap_fields(array $s): string
{
    ob_start(); ?>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="rental_gap_on" name="rental_gap_on" <?= ($s['rental_gap_on'] ?? '') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="rental_gap_on">Keep time free between two rentals of the same car</label>
        </div>
        <label class="form-label" for="rental_gap_minutes">Gap</label>
        <div class="input-group" style="max-width: 13rem"><input class="form-control" id="rental_gap_minutes" name="rental_gap_minutes" value="<?= e((string) ($s['rental_gap_minutes'] ?? '')) ?>" inputmode="numeric" maxlength="3"><span class="input-group-text">minutes</span></div>
        <div class="form-text">Customers can't book into the gap. Staff see a warning but can still go ahead.</div>
        <div class="form-text">Online pickups are on the hour, so with 60 minutes or less a car due back at 10 AM is offered from 11 AM.</div>
    <?php
    return (string) ob_get_clean();
}

/** Staff choose a place: the admin's list, or another address. $empty: what leaving it means. Read it with post_place(). */
function place_field(string $name, string $label, string $value, string $empty = ''): string
{
    $listed = place_listed($value);
    $other = $value !== '' && !$listed;
    ob_start(); ?>
    <label class="form-label" for="<?= e($name) ?>"><?= e($label) ?></label>
    <select class="form-select" id="<?= e($name) ?>" name="<?= e($name) ?>" data-place="<?= e($name) ?>_other">
        <?php if ($empty !== ''): ?><option value=""><?= e($empty) ?></option><?php endif; ?>
        <?php foreach (locations() as $l): ?><option value="<?= e($l['name']) ?>" <?= $listed && $listed['id'] === $l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?>
        <option value="__other" <?= $other ? 'selected' : '' ?>>Other address…</option>
    </select>
    <input class="form-control mt-2" id="<?= e($name) ?>_other" name="<?= e($name) ?>_other" value="<?= $other ? e($value) : '' ?>" maxlength="255" placeholder="Address or map link" aria-label="<?= e($label) ?>: address or map link">
    <?php
    return (string) ob_get_clean();
}

/** A place with its address and map link. */
function place_html(string $place): string
{
    $l = place_listed($place) ?? ['name' => $place, 'address' => '', 'maps_url' => ''];
    if ($l['maps_url'] === '' && preg_match('~^https?://\S+$~i', $place)) {
        return '<a href="' . e(safe_link($place)) . '" target="_blank" rel="noopener">Open map</a>';
    }
    return e($l['name']) . ($l['address'] !== '' ? '<div class="small text-body-secondary">' . e($l['address']) . '</div>' : '')
        . (safe_link($l['maps_url']) !== '' ? ' <a class="small" href="' . e(safe_link($l['maps_url'])) . '" target="_blank" rel="noopener">Open map</a>' : '');
}

/** Duration shortcut chips; app.js fills the input with the id given. */
function hour_chips(string $inputId, array $hours = [6, 10, 12, 24, 48, 72]): string
{
    $html = '<div class="form-text">Shortest rental: ' . e(format_hours(min_rental_hours())) . '.</div><div class="chips chips-wrap mt-2" data-hours-for="' . e($inputId) . '">';
    foreach (array_filter($hours, fn($h) => $h >= min_rental_hours()) as $h) {
        $html .= '<button type="button" class="chip" data-hours="' . (int) $h . '">' . (int) $h . 'h</button>';
    }
    return $html . '</div>';
}

/* ---------------------------------------------------------------
 * Field-level form errors (customer pages): the message shows under the field,
 * the field is outlined, and a short summary sits at the top.
 * ------------------------------------------------------------- */

/** ' is-invalid' when the field has an error. */
function inv(array $fe, string $field): string
{
    return isset($fe[$field]) ? ' is-invalid' : '';
}

/** The error message under a field (or nothing). */
function fmsg(array $fe, string $field): string
{
    return isset($fe[$field]) ? '<div class="invalid-feedback d-block">' . e($fe[$field]) . '</div>' : '';
}

/** Summary at the top of a form: other errors in full, field errors as a count. */
function form_errors(array $errors, array $fe): string
{
    $other = array_values(array_filter($errors, fn($m) => !in_array($m, $fe, true)));
    if (!$fe && !$other) {
        return '';
    }
    $html = '<div class="alert alert-danger py-2" role="alert" data-form-errors>';
    if ($fe) {
        $n = count($fe);
        $html .= '<strong>Please check ' . ($n === 1 ? 'the highlighted field' : 'the ' . $n . ' highlighted fields') . '.</strong>';
    }
    foreach ($other as $m) {
        $html .= '<div>' . e($m) . '</div>';
    }
    return $html . '</div>';
}

/** Show/hide button for a password field (works with app.js). */
function password_toggle(string $inputId): string
{
    return '<button class="btn btn-outline-secondary pw-toggle" type="button" data-pw-toggle="' . e($inputId) . '" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>';
}
