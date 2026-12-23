<?php
// Runs all tests:   php tests/run.php            (or some:  php tests/run.php money customer)
// Suites run at the same time. Each gets its own empty database (counter_booking_v2_test_…), storage folder and web server,
// all removed afterwards. Your real database and files are never used. Database login: tests/.env.test or root without password.
if (PHP_SAPI !== 'cli') {
    exit;
}
$start = microtime(true);
$names = array_map(fn($f) => basename($f, '.php'), glob(__DIR__ . '/suites/*.php'));
if ($only = array_slice($argv, 1)) {
    $names = array_values(array_intersect($names, $only));
}
$running = [];
foreach ($names as $name) {
    $out = tempnam(sys_get_temp_dir(), 'cbt');
    $running[$name] = [proc_open([PHP_BINARY, __DIR__ . '/suite.php', $name], [['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], ['file', $out, 'w'], ['file', $out, 'a']], $p), $out];
}
$failed = $names ? [] : ['no such suite'];
foreach ($running as $name => [$proc, $out]) {
    while (($st = proc_get_status($proc))['running']) {
        usleep(50000);
    }
    $text = trim(file_get_contents($out));
    @unlink($out);
    if ($st['exitcode'] !== 0) {
        $failed[] = $name;
    }
    echo ($st['exitcode'] === 0 ? 'ok    ' : 'FAIL  ') . str_pad($name, 14) . str_replace("\n", "\n" . str_repeat(' ', 20), $text) . "\n";
}
printf("%s in %.1f s\n", $failed ? 'FAILED: ' . implode(', ', $failed) : 'All ' . count($names) . ' suites passed', microtime(true) - $start);
exit($failed ? 1 : 0);
