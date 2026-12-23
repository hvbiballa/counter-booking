<?php
// The rules of the code base (README > How the code is organised).
$files = fn(string $dir) => array_map('strval', array_filter(iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_ROOT . '/' . $dir, FilesystemIterator::SKIP_DOTS))), fn($f) => $f->getExtension() === 'php'));

foreach (['app', 'views', 'config', 'tools', 'tests'] as $dir) {
    foreach ($files($dir) as $f) {
        try {
            token_get_all(file_get_contents($f), TOKEN_PARSE);
        } catch (ParseError $ex) {
            check($f . ': ' . $ex->getMessage(), false);
        }
    }
}
foreach (['app/Controllers', 'views'] as $dir) {
    foreach ($files($dir) as $f) {
        check('SQL belongs in repositories or services, not in ' . $f, !preg_match('/(?<![\w>:$])q\(\s*[\'"]/', file_get_contents($f)));
    }
}
foreach ($files('app/Repositories') as $f) {
    check('repositories do not read the request or print: ' . $f, !preg_match('/\$_(GET|POST|SESSION)|\bredirect\(|\becho\b/', file_get_contents($f)));
}
$repo = [];
foreach ($files('app/Repositories') as $f) {
    $repo[basename($f, '.php')] = get_class_methods('App\\Repositories\\' . basename($f, '.php'));
}
foreach (array_merge($files('app'), $files('views')) as $f) {
    preg_match_all('/\b(\w+Repository)::(\w+)\(/', file_get_contents($f), $m, PREG_SET_ORDER);
    foreach ($m as [, $class, $method]) {
        check("$class::$method (used in " . basename($f) . ') exists', in_array($method, $repo[$class] ?? [], true));
    }
}
foreach (routes() as $r) {
    check('controller for ' . $r[1], method_exists(route_controller($r[1]), '__invoke'));
}
preg_match_all("/'(\w+)'\s*=> \['(?:Customer|System|Business|Rental|[A-Z])[^']*', '/", file_get_contents(APP_ROOT . '/app/Controllers/Settings/IndexController.php'), $tabs);
foreach (array_unique($tabs[1]) as $tab) {
    if (is_file(APP_ROOT . '/views/settings/pages/' . $tab . '.php')) {
        same('settings page ' . $tab . ' has an address', 'admin/settings/' . $tab, route_path('settings/index.php?tab=' . $tab));
    }
}
