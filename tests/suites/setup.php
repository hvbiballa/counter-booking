<?php
// The setup tool (SETUP.md), answered like a new user would.
$t = &$GLOBALS['testEnv'];
$db = TEST_DB_PREFIX . 'new_' . getmypid();
$t['dbs'][] = $db;
$c = test_server();
$env = $t['dir'] . '/new.env';
$run = function (string $answers) use ($env): array {
    $p = proc_open([PHP_BINARY, APP_ROOT . '/tools/setup.php'], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $io, null, ['APP_ENV_FILE' => $env] + getenv());
    fwrite($io[0], $answers);
    fclose($io[0]);
    $out = stream_get_contents($io[1]) . stream_get_contents($io[2]);
    return [proc_close($p), $out];
};
[$code, $out] = $run("My Cars\n{$c['DB_HOST']}\n$db\n{$c['DB_USER']}\n{$c['DB_PASS']}\n\nSam\nSAM\nshort\nlong-enough-1\n");
check('setup works', $code === 0 && str_contains($out, 'Done.') && !str_contains($out, 'Warning'), $out);
$pdo = test_pdo($db);
$user = $pdo->query('SELECT username, role, password_hash FROM users')->fetchAll(PDO::FETCH_NUM);
same('one admin', [['sam', 'admin']], array_map(fn($u) => array_slice($u, 0, 2), $user));
check('with the chosen password', password_verify('long-enough-1', $user[0][2]));
check('settings saved', str_contains(file_get_contents($env), 'BUSINESS_NAME="My Cars"'));
[$code, $out] = $run('');
check('running it again changes nothing', $code === 0 && !str_contains($out, 'Created'), $out);
same('still one user', 1, (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0; DROP TABLE bookings');
check('a database of another program is left alone', $run('')[0] === 1);
