<?php
// Runs one suite in its own process (started by run.php).
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/lib.php';
$name = preg_replace('/[^a-z_]/', '', $argv[1] ?? '');
test_env($name);
$code = 0;
try {
    require APP_ROOT_TEST . '/app/bootstrap.php';
    ob_start();
    require __DIR__ . '/suites/' . $name . '.php';
    ob_end_clean();
    if ($GLOBALS['failures']) {
        $code = 1;
        echo count($GLOBALS['failures']) . ' of ' . $GLOBALS['checks'] . " checks failed\n- " . implode("\n- ", $GLOBALS['failures']);
    } else {
        echo $GLOBALS['checks'] . ' checks';
    }
} catch (Throwable $ex) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    $code = 1;
    echo implode("\n- ", $GLOBALS['failures']) . "\nstopped after " . $GLOBALS['checks'] . ' checks: ' . get_class($ex) . ': ' . $ex->getMessage() . ' (' . basename($ex->getFile()) . ':' . $ex->getLine() . ")\n" . $ex->getTraceAsString();
}
test_env_remove();
exit($code);
