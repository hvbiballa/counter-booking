<?php
// Clean addresses. One table maps each address to a page name, both ways. The name also gives the controller:
//   router.php: /staff/bookings/12  ->  bookings/view.php with id=12  ->  App\Controllers\Bookings\ViewController
//   url():      url('bookings/view.php?id=12')  ->  /staff/bookings/12
// Customers: / /book /booking/… /account/…   Counter staff: /staff/…   Admin only: /admin/…
// Older addresses (.php links, /my/…, /status/…, admin pages under /staff) are redirected: see route_moved().
// Only scripts listed below can be reached from the web.

const ROUTE_ID   = ['id' => '[1-9][0-9]{0,9}'];
const ROUTE_CODE = '[A-HJ-NP-Z2-9]{8}';  // booking reference shown to customers (no 0/O/1/I)

// Secret link of a guest's booking page: 12 characters (32 hex characters in links sent before v1.9).
const ROUTE_TOKEN = '[A-HJ-NP-Z2-9]{12}|[a-f0-9]{32}';

/** [address pattern, script, [placeholder => regex]] — the first match wins in both directions. */
function routes(): array
{
    return [
        // Customers and visitors
        ['book',                         'book.php'],
        ['booking/{ref}',                'book.php',       ['ref' => ROUTE_TOKEN]],
        ['booking/{ref}/agreement',      'agreement.php',  ['ref' => ROUTE_TOKEN]],
        ['terms',                        'terms.php'],
        ['login',                        'my/login.php'],
        ['signup',                       'my/signup.php'],
        ['logout',                       'my/logout.php'],
        ['forgot-password',              'my/forgot.php'],
        ['reset-password',               'my/reset.php'],
        ['reset-password/{token}',       'my/reset.php',   ['token' => '[a-f0-9]{48}']],
        ['account',                      'my/index.php'],
        ['account/profile',              'my/profile.php'],
        ['account/bookings/{code}',      'my/booking.php', ['code' => ROUTE_CODE]],
        ['account/bookings/{code}/agreement', 'agreement.php', ['code' => ROUTE_CODE]],
        ['files/{f}',                    'file.php',       ['f' => '(?:cars|payments|maintenance|customers|photos|charges|expenses|settings|brand)/[a-f0-9]{32}\.(?:jpg|png|webp|pdf)']],
        ['cron',                         'cron.php'],
        ['app.webmanifest',              'manifest.php'],
        ['app-icon-{size}.png',          'icon.php',       ['size' => '32|180|192|512']],

        // Counter staff (admins too)
        ['staff',                        'index.php'],
        ['staff/login',                  'login.php'],
        ['staff/logout',                 'logout.php'],
        ['staff/account',                'account.php'],
        ['staff/settings',               'settings/staff.php'],
        ['staff/availability',           'availability.php'],
        ['staff/bookings',               'bookings/index.php'],
        ['staff/bookings/new',           'bookings/form.php'],
        ['staff/bookings/charges',       'bookings/charges.php'],
        ['staff/bookings/status',        'bookings/status.php'],
        ['staff/bookings/tags',          'bookings/tags.php'],
        ['staff/bookings/extensions',    'bookings/extension.php'],
        ['staff/bookings/{id}',          'bookings/view.php',     ROUTE_ID],
        ['staff/bookings/{id}/edit',     'bookings/form.php',     ROUTE_ID],
        ['staff/bookings/{id}/checkout', 'bookings/checkout.php', ROUTE_ID],
        ['staff/bookings/{id}/return',   'bookings/checkin.php',  ROUTE_ID],
        ['staff/bookings/{booking_id}/payment',  'payments/create.php', ['booking_id' => ROUTE_ID['id']]],
        ['staff/bookings/{booking_id}/refund',   'payments/refund.php', ['booking_id' => ROUTE_ID['id']]],
        ['staff/bookings/{booking}/agreement',   'agreement.php',       ['booking' => ROUTE_ID['id']]],
        ['staff/online',                 'bookings/requests.php'],
        ['staff/online/{id}',            'bookings/request.php',  ROUTE_ID],
        ['staff/customers',              'customers/index.php'],
        ['staff/customers/new',          'customers/edit.php'],
        ['staff/customers/{id}',         'customers/view.php',    ROUTE_ID],
        ['staff/customers/{id}/edit',    'customers/edit.php',    ROUTE_ID],
        ['staff/payments',               'payments/index.php'],
        ['staff/cash',                   'cash.php'],
        ['staff/cars',                   'cars/index.php'],
        ['staff/cars/{id}',              'cars/view.php',         ROUTE_ID],
        ['staff/cars/{car_id}/maintenance', 'cars/maintenance.php', ['car_id' => ROUTE_ID['id']]],
        ['staff/maintenance/{id}',       'cars/maintenance.php',  ROUTE_ID],
        ['staff/api/quote',              'api/quote.php'],
        ['staff/api/customers',          'api/customers.php'],

        // Admin only (anyone else gets "page not found")
        ['admin/reports',                'reports.php'],
        ['admin/activity',               'activity.php'],
        ['admin/pricing',                'pricing/index.php'],
        ['admin/promotions',             'promotions/index.php'],
        ['admin/promotions/new',         'promotions/edit.php'],
        ['admin/promotions/{id}/edit',   'promotions/edit.php',   ROUTE_ID],
        ['admin/cars/new',               'cars/edit.php'],
        ['admin/cars/expenses',          'cars/expenses.php'],
        ['admin/cars/{id}/edit',         'cars/edit.php',         ROUTE_ID],
        ['admin/maintenance/delete',     'cars/maintenance-delete.php'],
        ['admin/team',                   'staff/index.php'],
        ['admin/team/new',               'staff/edit.php'],
        ['admin/team/{id}/edit',         'staff/edit.php',        ROUTE_ID],
        ['admin/settings',               'settings/index.php'],
        ['admin/settings/{tab}',         'settings/index.php',    ['tab' => 'brand|home|contact|online|places|rules|fees|payment|emails|telegram|security|system']],
        ['admin/terms',                  'terms/edit.php'],
        ['admin/terms/history',          'terms/history.php'],
        ['admin/terms/versions/{id}',    'terms/version.php',     ROUTE_ID],
    ];
}

/** Address -> [script, params] or null. $path has no leading/trailing slash and no query. */
function route_match(string $path): ?array
{
    foreach (routes() as $r) {
        $params = $r[2] ?? [];
        $regex = preg_replace_callback('/\\\{(\w+)\\\}/', fn($m) => '(?P<' . $m[1] . '>' . ($params[$m[1]] ?? '[^/]+') . ')',
            preg_quote($r[0], '~'));
        if (preg_match('~^' . $regex . '$~', $path, $m)) {
            return [$r[1], array_intersect_key($m, $params)];
        }
    }
    return null;
}

/** New address for one used before v1.9 (no leading slash), or null when it hasn't moved. */
function route_moved(string $path): ?string
{
    $moved = [
        '~^status/([a-f0-9]{32}(?:/agreement)?)$~'  => 'booking/$1',
        '~^my((?:/.*)?)$~'                          => 'account$1',
        '~^admin$~'                                 => 'admin/reports',
        '~^admin/cars$~'                            => 'staff/cars',
        '~^staff/terms/edit$~'                      => 'admin/terms',
        '~^staff/((?:reports|activity|pricing|promotions|team|terms)(?:/.*)?)$~' => 'admin/$1',
        '~^staff/(cars/(?:new|expenses|[1-9][0-9]*/edit)|maintenance/delete)$~'            => 'admin/$1',
    ];
    foreach ($moved as $re => $to) {
        if (preg_match($re, $path)) {
            return preg_replace($re, $to, $path);
        }
    }
    return null;
}

/** Controller class of a page name: 'bookings/view.php' -> App\Controllers\Bookings\ViewController. */
function route_controller(string $script): string
{
    $name = $script === 'index.php' ? 'dashboard' : substr($script, 0, -4);
    $parts = array_map(fn($p) => str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $p))), explode('/', $name));
    return 'App\\Controllers\\' . implode('\\', $parts) . 'Controller';
}

/** Is this script reachable from the web at all? */
function route_script_known(string $script): bool
{
    foreach (routes() as $r) {
        if ($r[1] === $script) {
            return true;
        }
    }
    return false;
}

/**
 * Old-style link -> clean address, without the base path. 'bookings/view.php?id=5#x' -> 'staff/bookings/5#x'.
 * Links that are already clean (no .php) are returned as they are.
 */
function route_path(string $path): string
{
    $path = ltrim($path, '/');
    $frag = '';
    if (($h = strpos($path, '#')) !== false) {
        $frag = substr($path, $h);
        $path = substr($path, 0, $h);
    }
    [$script, $qs] = array_pad(explode('?', $path, 2), 2, '');
    if (!str_ends_with($script, '.php')) {
        return $path . $frag;
    }
    parse_str($qs, $query);
    $best = null;
    foreach (routes() as $r) {
        if ($r[1] !== $script) {
            continue;
        }
        $params = $r[2] ?? [];
        foreach ($params as $name => $re) {
            if (!isset($query[$name]) || !is_string($query[$name]) || !preg_match('~^(?:' . $re . ')$~', $query[$name])) {
                continue 2;
            }
        }
        if ($best === null || count($params) > count($best[2] ?? [])) {
            $best = $r;
        }
    }
    if ($best === null) {
        return $path . $frag; // not a routed page: leave it (it will 404)
    }
    $out = preg_replace_callback('/\{(\w+)\}/', fn($m) => str_replace('%2F', '/', rawurlencode($query[$m[1]])), $best[0]);
    $rest = array_diff_key($query, $best[2] ?? []);
    return $out . ($rest ? '?' . http_build_query($rest, '', '&', PHP_QUERY_RFC3986) : '') . $frag;
}
