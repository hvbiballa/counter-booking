<?php
// Small helper functions used across pages.

function config(string $key)
{
    global $config;
    return $config[$key] ?? null;
}

/** Escape output for HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Build an app URL, e.g. url('staff/edit.php?id=3'). */
/** Address of a page: old-style 'bookings/view.php?id=5' or clean 'staff/bookings/5' both give the clean one. */
function url(string $path = ''): string
{
    return config('base_path') . '/' . route_path($path);
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Trimmed POST value. */
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** Trimmed GET value. */
function get(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** Non-negative whole number from a string, or null if empty/invalid. */
function to_uint(string $v): ?int
{
    return preg_match('/^\d{1,9}$/', $v) ? (int) $v : null;
}

/** Money amount (max 2 decimals) from a string, or null if invalid. */
function to_money(string $v): ?string
{
    return preg_match('/^\d{1,7}(\.\d{1,2})?$/', $v) ? number_format((float) $v, 2, '.', '') : null;
}

/** One-time messages shown on the next page load. type: success|danger|warning|info */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function abort(int $code, string $message = ''): void
{
    http_response_code($code);
    $title = $code === 404 ? 'Not found' : ($code === 403 ? 'Not allowed' : 'Error');
    $publicPage = !current_user(); // visitors and customers get the customer look
    require APP_ROOT . '/views/layout/header.php';
    if ($publicPage) {
        echo '<div class="pub-wrap pub-narrow">' . public_flashes() . '<div class="card"><div class="card-body">'
            . '<h1 class="page-title mb-2">' . e($title) . '</h1><p>' . e($message ?: $title) . '</p>'
            . '<a href="' . e(url(current_customer() ? 'my/index.php' : '')) . '" class="btn btn-primary">' . (current_customer() ? 'My bookings' : 'Go to the home page') . '</a>'
            . '</div></div></div>';
    } else {
        echo '<h1 class="page-title mb-3">' . e($title) . '</h1><div class="alert alert-danger">' . e($message ?: $title) . '</div>';
        echo '<a href="' . e(url('index.php')) . '" class="btn btn-outline-secondary">Back to dashboard</a>';
    }
    require APP_ROOT . '/views/layout/footer.php';
    exit;
}

/** Render a list of validation errors. */
function error_box(array $errors): string
{
    if (!$errors) {
        return '';
    }
    return '<div class="alert alert-danger py-2" role="alert">' . (count($errors) === 1 ? e((string) reset($errors))
        : '<strong>Please fix these ' . count($errors) . ' things:</strong><ul><li>' . implode('</li><li>', array_map('e', $errors)) . '</li></ul>') . '</div>';
}

/* ---------------------------------------------------------------
 * Dates and times (always computed in PHP, using the app timezone)
 * ------------------------------------------------------------- */

function now(): string
{
    return date('Y-m-d H:i:s');
}

function today(): string
{
    return date('Y-m-d');
}

/** Parse a <input type="datetime-local"> value into 'Y-m-d H:i:00', or null. */
function parse_dt_local(string $v): ?string
{
    foreach (['!Y-m-d\TH:i', '!Y-m-d\TH:i:s', '!Y-m-d H:i', '!Y-m-d H:i:s'] as $fmt) {
        $d = DateTime::createFromFormat($fmt, $v);
        $err = DateTime::getLastErrors();
        if ($d && (!$err || ($err['warning_count'] === 0 && $err['error_count'] === 0))) {
            return $d->format('Y-m-d H:i:00');
        }
    }
    return null;
}

/** Parse a <input type="date"> value into 'Y-m-d', or null. */
function parse_date(string $v): ?string
{
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    $err = DateTime::getLastErrors();
    if (!$d || ($err && ($err['warning_count'] || $err['error_count']))) {
        return null;
    }
    return $d->format('Y-m-d');
}

/** DB datetime -> value for <input type="datetime-local">. */
function to_dt_local(?string $dt): string
{
    return $dt ? date('Y-m-d\TH:i', strtotime($dt)) : '';
}

function add_hours(string $dt, int $hours): string
{
    return (new DateTime($dt))->modify('+' . $hours . ' hours')->format('Y-m-d H:i:s');
}

function format_datetime(?string $dt): string
{
    return $dt ? date('D, j M Y, g:i A', strtotime($dt)) : '';
}

/** Short form for lists: "Fri 16 Oct, 2:00 PM" (year added if not this year). */
function format_dt_short(?string $dt): string
{
    if (!$dt) {
        return '';
    }
    $ts = strtotime($dt);
    return date(date('Y', $ts) === date('Y') ? 'D d M, g:i A' : 'd M Y, g:i A', $ts);
}

/** "Sat 17 Oct, 10:00 AM – 7:00 PM" on one day, otherwise "Sat 17 Oct 9:00 PM → Sun 18 Oct 9:00 PM". */
function format_range(string $start, string $end): string
{
    $a = strtotime($start);
    $b = strtotime($end);
    $day = date('Y', $a) === date('Y') ? 'D j M' : 'D j M Y';
    $time = fn(int $t) => date('g:i', $t) . "\u{a0}" . date('A', $t); // "10:00 AM" never breaks over two lines
    if (date('Y-m-d', $a) === date('Y-m-d', $b)) {
        return date($day, $a) . ', ' . $time($a) . ' – ' . $time($b);
    }
    return date($day, $a) . ' ' . $time($a) . ' → ' . date($day, $b) . ' ' . $time($b);
}

function format_date(?string $d): string
{
    return $d ? date('d M Y', strtotime($d)) : '';
}

function format_hours(int $h): string
{
    if ($h < 24) {
        return $h . ' hour' . ($h === 1 ? '' : 's');
    }
    $days = intdiv($h, 24);
    $rest = $h % 24;
    return $h . ' hours (' . $days . 'd' . ($rest ? ' ' . $rest . 'h' : '') . ')';
}

/** tel: link value (digits and leading +). */
function tel_link(string $phone): string
{
    return 'tel:' . preg_replace('/[^0-9+]/', '', $phone);
}

/** WhatsApp link. Local Malaysian numbers (starting with 0) get the 60 country code. */
function wa_link(string $phone): string
{
    $digits = preg_replace('/\D/', '', $phone);
    if (str_starts_with($digits, '0')) {
        $digits = '6' . $digits;
    }
    return 'https://wa.me/' . $digits;
}

/** Call + WhatsApp buttons for a phone number. */
function contact_buttons(string $phone): string
{
    return '<div class="d-flex gap-2">'
        . '<a class="btn btn-outline-secondary flex-fill" href="' . e(tel_link($phone)) . '"><i class="bi bi-telephone" aria-hidden="true"></i>Call</a>'
        . '<a class="btn btn-whatsapp flex-fill" href="' . e(wa_link($phone)) . '" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i>WhatsApp</a>'
        . '</div>';
}

/** "+RM4.00" / "−RM4.00" for differences. */
function money_diff($amount): string
{
    $v = (float) $amount;
    return ($v < 0 ? '−' : '+') . money(abs($v));
}

function money($amount): string
{
    $v = round((float) $amount, 2);
    return ($v < 0 ? '−' : '') . 'RM' . number_format(abs($v), 2);
}

/* ---------------------------------------------------------------
 * Labels and badges
 * ------------------------------------------------------------- */

function booking_statuses(): array
{
    return [
        'confirmed' => ['Confirmed', 'primary'],
        'ongoing'   => ['Ongoing', 'warning'],
        'completed' => ['Completed', 'success'],
        'cancelled' => ['Cancelled', 'secondary'],
        'no_show'   => ['No-show', 'danger'],
    ];
}

function status_badge(string $status, ?string $returnAt = null): string
{
    if ($status === 'ongoing' && $returnAt !== null && $returnAt < now()) {
        return '<span class="status st-overdue">Overdue</span>';
    }
    [$label] = booking_statuses()[$status] ?? [$status];
    return '<span class="status st-' . e($status) . '">' . e($label) . '</span>';
}

function payment_badge(string $paymentStatus, $paidAmount = 0): string
{
    if ($paymentStatus !== 'paid' && (float) $paidAmount > 0) {
        return '<span class="pay pay-unpaid"><i class="bi bi-circle-half" aria-hidden="true"></i> Part paid</span>';
    }
    return $paymentStatus === 'paid'
        ? '<span class="pay pay-paid"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Paid</span>'
        : '<span class="pay pay-unpaid"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i> Unpaid</span>';
}

function payment_methods(): array
{
    return ['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'duitnow' => 'DuitNow'];
}

function car_statuses(): array
{
    return [
        'active'      => ['Active', 'success'],
        'maintenance' => ['Maintenance', 'warning'],
        'retired'     => ['Retired', 'secondary'],
    ];
}

function car_status_badge(string $status): string
{
    $class = ['active' => 'st-completed', 'maintenance' => 'st-ongoing', 'retired' => 'st-cancelled'][$status] ?? 'st-cancelled';
    [$label] = car_statuses()[$status] ?? [$status];
    return '<span class="status ' . $class . '">' . e($label) . '</span>';
}

/** Friendly empty state with an optional action button. */
function empty_state(string $icon, string $text, ?string $buttonLabel = null, ?string $buttonPath = null): string
{
    $html = '<div class="card"><div class="empty"><i class="bi ' . e($icon) . '" aria-hidden="true"></i>' . e($text);
    if ($buttonLabel && $buttonPath) {
        $html .= '<div><a class="btn btn-outline-primary" href="' . e(url($buttonPath)) . '">' . e($buttonLabel) . '</a></div>';
    }
    return $html . '</div></div>';
}

function stars(?int $rating): string
{
    if (!$rating) {
        return '<span class="text-body-secondary">Not rated</span>';
    }
    $out = '<span class="text-warning" title="' . $rating . ' of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<i class="bi bi-star' . ($i <= $rating ? '-fill' : '') . '"></i>';
    }
    return $out . '</span>';
}

/* ---------------------------------------------------------------
 * Pagination
 * ------------------------------------------------------------- */

function paginate(int $total, int $perPage = 25): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, (int) get('page', '1')), $pages);
    return ['page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}

function pagination(array $p): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $link = function (int $page): string {
        $q = $_GET;
        $q['page'] = $page;
        return '?' . http_build_query($q);
    };
    $html = '<nav class="d-flex align-items-center justify-content-between mt-3">';
    $html .= $p['page'] > 1
        ? '<a class="btn btn-outline-secondary" href="' . e($link($p['page'] - 1)) . '"><i class="bi bi-chevron-left"></i> Prev</a>'
        : '<span></span>';
    $html .= '<small class="text-body-secondary">Page ' . $p['page'] . ' of ' . $p['pages'] . '</small>';
    $html .= $p['page'] < $p['pages']
        ? '<a class="btn btn-outline-secondary" href="' . e($link($p['page'] + 1)) . '">Next <i class="bi bi-chevron-right"></i></a>'
        : '<span></span>';
    return $html . '</nav>';
}

/* ---------------------------------------------------------------
 * JSON responses (for the small API endpoints)
 * ------------------------------------------------------------- */

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}
