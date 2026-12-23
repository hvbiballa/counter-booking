<?php
// Front controller: every web request comes here (Apache via .htaccess, or `php -S host:port router.php`).
// It turns clean addresses into the controller that handles them (see app/routes.php).
// Only listed pages can run; internal files (app, views, config, storage, tools, .env, ...) are never served.
// Old .php links are sent to their new address (301) so shared links keep working.
require_once __DIR__ . '/app/routes.php';

$base = PHP_SAPI === 'cli-server' ? '' : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$uri  = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if ($base !== '' && str_starts_with($uri, $base . '/')) {
    $uri = substr($uri, strlen($base));
}
$path   = trim($uri, '/');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$query  = (string) ($_SERVER['QUERY_STRING'] ?? '');
$isGet  = in_array($method, ['GET', 'HEAD'], true);

// PHP's built-in server: let it send the static files in assets/ itself.
if (PHP_SAPI === 'cli-server' && str_starts_with($path, 'assets/') && !str_contains($path, '..') && is_file(__DIR__ . '/' . $path)) {
    return false;
}

$redirect = function (string $to) use ($base): void {
    header('Location: ' . $base . '/' . ltrim($to, '/'), true, 301);
    exit;
};

$script = null;
if ($path === '') {
    $script = 'home.php';
} elseif (str_ends_with($path, '.php')) {
    // Old address, e.g. /bookings/view.php?id=5
    if (route_script_known($path)) {
        $to = route_path($path . ($query !== '' ? '?' . $query : ''));
        if ($isGet && !str_ends_with(strtok($to, '?#'), '.php')) {
            $redirect($to);
        }
        $script = $path; // forms posted to an old address, or old links the page converts itself
    }
} else {
    if (($to = route_moved($path)) !== null && route_match($to)) {
        if ($isGet) {
            $redirect($to . ($query !== '' ? '?' . $query : ''));
        }
        $path = $to; // a form that was open during the update still works
    }
    $m = route_match($path);
    if ($m && $isGet && str_ends_with($uri, '/')) {
        $redirect($path . ($query !== '' ? '?' . $query : '')); // only for real pages, never for odd addresses
    }
    if ($m) {
        [$script, $params] = $m;
        $_GET = $params + $_GET;
        $_REQUEST = $params + $_REQUEST;
    }
}
if ($script === null) {
    $script = 'notfound.php';
}

$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $base . '/' . $script;

require __DIR__ . '/app/bootstrap.php';
$controller = route_controller($script);
(new $controller())();
