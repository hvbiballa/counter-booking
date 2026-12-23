<?php
// Helpers for the tests: throwaway environment, checks, sample data, and a small browser.

const APP_ROOT_TEST = __DIR__ . '/..';
const TEST_DB_PREFIX = 'counter_booking_v2_test_';
$failures = [];
$checks = 0;
$testEnv = [];

function check(string $what, bool $ok, mixed $got = null): void
{
    $GLOBALS['checks']++;
    if (!$ok) {
        $at = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
        $line = basename($at[1]['function'] ?? '') === 'same' ? $at[1]['line'] : $at[0]['line'];
        $GLOBALS['failures'][] = $what . ' (line ' . $line . ')' . (func_num_args() > 2 ? ', got: ' . mb_substr(json_encode($got, JSON_UNESCAPED_UNICODE), 0, 400) : '');
    }
}

function same(string $what, mixed $expected, mixed $got): void
{
    $eq = is_float($expected) ? abs($expected - (float) $got) < 0.005 : $expected === $got;
    check($what . ' should be ' . json_encode($expected, JSON_UNESCAPED_UNICODE), $eq, $got);
}

/** The message of the RuntimeException $fn throws, or null when it doesn't. */
function refused(callable $fn): ?string
{
    try {
        $fn();
        return null;
    } catch (PDOException $ex) {
        throw $ex;
    } catch (RuntimeException $ex) {
        return $ex->getMessage();
    }
}

/* ---- environment ---- */

function test_server(): array
{
    $c = ['DB_HOST' => '127.0.0.1', 'DB_USER' => 'root', 'DB_PASS' => ''];
    foreach (is_file(__DIR__ . '/.env.test') ? file(__DIR__ . '/.env.test', FILE_IGNORE_NEW_LINES) : [] as $l) {
        if (preg_match('/^(DB_HOST|DB_USER|DB_PASS)=(.*)$/', trim($l), $m)) {
            $c[$m[1]] = $m[2];
        }
    }
    return $c;
}

function test_pdo(string $db = ''): PDO
{
    $c = test_server();
    return new PDO('mysql:host=' . $c['DB_HOST'] . ';charset=utf8mb4' . ($db !== '' ? ';dbname=' . $db : ''), $c['DB_USER'], $c['DB_PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::MYSQL_ATTR_MULTI_STATEMENTS => true, PDO::ATTR_EMULATE_PREPARES => true]);
}

/** Run a .sql file. */
function test_import(PDO $pdo, string $file): void
{
    $st = $pdo->query(file_get_contents($file));
    while ($st->nextRowset()) {
    }
}

function test_db_create(string $db, string $schema): PDO
{
    if (!str_starts_with($db, TEST_DB_PREFIX) || preg_match('/\W/', $db)) {
        throw new LogicException('Not a test database: ' . $db);
    }
    test_pdo()->exec("DROP DATABASE IF EXISTS `$db`; CREATE DATABASE `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $GLOBALS['testEnv']['dbs'][] = $db;
    $pdo = test_pdo($db);
    test_import($pdo, $schema);
    return $pdo;
}

function test_env(string $suite): void
{
    $db  = TEST_DB_PREFIX . $suite . '_' . getmypid();
    $dir = str_replace('\\', '/', sys_get_temp_dir()) . '/' . $db;
    foreach (['', '/storage', '/storage/uploads', '/storage/backups', '/sessions'] as $d) {
        mkdir($dir . $d);
    }
    $s = socket_free_port();
    $env = test_server() + ['DB_NAME' => $db, 'APP_NAME' => 'Test', 'BUSINESS_NAME' => 'Test Rental', 'APP_BASE_PATH' => '', 'APP_URL' => 'http://127.0.0.1:' . $s,
        'APP_TIMEZONE' => 'Asia/Kuala_Lumpur', 'APP_DEBUG' => 'true', 'FORCE_HTTPS' => 'false', 'TEST_COPY' => 'false', 'STORAGE_PATH' => $dir . '/storage'];
    file_put_contents($dir . '/env', implode("\n", array_map(fn($k, $v) => $k . '=' . $v, array_keys($env), $env)));
    putenv('APP_ENV_FILE=' . $dir . '/env');
    $GLOBALS['testEnv'] = ['dir' => $dir, 'port' => $s, 'dbs' => [], 'server' => null];
    test_db_create($db, APP_ROOT_TEST . '/database/schema.sql');
}

function socket_free_port(): int
{
    $s = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($s, false), ':'), 1);
    fclose($s);
    return $port;
}

/** Start the app's web server for this suite (once). */
function test_web(): void
{
    $t = &$GLOBALS['testEnv'];
    if ($t['server']) {
        return;
    }
    $log = ['file', $t['dir'] . '/server.log', 'a'];
    $t['server'] = proc_open([PHP_BINARY, '-d', 'session.save_path=' . $t['dir'] . '/sessions', '-d', 'error_log=' . $t['dir'] . '/php-errors.log',
        '-S', '127.0.0.1:' . $t['port'], 'router.php'], [['pipe', 'r'], $log, $log], $p, realpath(APP_ROOT_TEST));
    for ($i = 0; $i < 100 && !($c = @fsockopen('127.0.0.1', $t['port'], $e, $s, 0.1)); $i++) {
        usleep(50000);
    }
    fclose($c);
}

/** PHP errors the pages wrote to the log. */
function test_php_errors(): string
{
    return (string) @file_get_contents($GLOBALS['testEnv']['dir'] . '/php-errors.log');
}

function test_env_remove(): void
{
    $t = $GLOBALS['testEnv'];
    if (!$t) {
        return;
    }
    if ($t['server']) {
        proc_terminate($t['server']);
        proc_close($t['server']);
    }
    foreach ($t['dbs'] as $db) {
        test_pdo()->exec("DROP DATABASE IF EXISTS `$db`");
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($t['dir'], FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? @rmdir((string) $f) : @unlink((string) $f);
    }
    for ($i = 0; $i < 20 && !@rmdir($t['dir']); $i++) {
        usleep(50000); // Windows lets go of the last file a moment later
    }
}

/** Run PHP code in a second process at the same time (for "two people at once"). Returns a function that waits for its output. */
function test_parallel(string $code): callable
{
    $p = proc_open([PHP_BINARY, '-r', 'require ' . var_export(realpath(APP_ROOT_TEST) . '/app/bootstrap.php', true) . '; ' . $code], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $io);
    return function () use ($p, $io): string {
        $out = stream_get_contents($io[1]) . stream_get_contents($io[2]);
        proc_close($p);
        return trim($out);
    };
}

/* ---- sample data ---- */

function at(string $when): string
{
    return date('Y-m-d H:i:00', strtotime($when));
}

function make_user(string $username, string $role = 'staff', string $password = 'Test-pass-1'): int
{
    q('INSERT INTO users (name, username, password_hash, role) VALUES (?, ?, ?, ?)', [ucfirst($username), $username, password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]), $role]);
    return (int) db()->lastInsertId();
}

function make_car(string $name): int
{
    q('INSERT INTO cars (nickname, plate_no, model, year, starting_mileage, current_mileage) VALUES (?, ?, ?, 2020, 1000, 1000)', [$name, 'T' . strtoupper(substr(md5($name), 0, 6)), 'Axia']);
    return (int) db()->lastInsertId();
}

function make_customer(string $name, string $phone = ''): int
{
    static $n = 0;
    $n++;
    q('INSERT INTO customers (full_name, id_type, id_number, phone, license_expiry, docs_verified_at) VALUES (?, ?, ?, ?, ?, ?)',
        [$name, 'ic', '9001011' . sprintf('%05d', $n), $phone ?: '01200000' . sprintf('%02d', $n), date('Y-m-d', strtotime('+2 years')), now()]);
    return (int) db()->lastInsertId();
}

function make_booking(int $customer, int $car, string $pickup, int $hours, array $more = []): int
{
    $p = calculate_price($hours);
    $row = $more + ['customer_id' => $customer, 'car_id' => $car, 'pickup_at' => at($pickup), 'duration_hours' => $hours, 'return_at' => add_hours(at($pickup), $hours),
        'base_price' => $p['price'], 'price_breakdown' => $p['breakdown'], 'km_allowance' => $p['km_allowance'], 'final_price' => $p['price']];
    q('INSERT INTO bookings (' . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')', array_values($row));
    return (int) db()->lastInsertId();
}

function booking(int $id): array
{
    return q('SELECT * FROM bookings WHERE id = ?', [$id])->fetch();
}

/* ---- browser ---- */

/** Follows redirects, keeps cookies, and sends the hidden security code of the last page with every form. */
final class Browser
{
    public string $html = '';
    public int $status = 0;
    public string $url = '';
    private $curl;

    public function __construct()
    {
        test_web();
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 30]);
    }

    public function get(string $page): self
    {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        return $this->send($page);
    }

    /** Submit a form. $page: a page name as in url(), $from: the page it is on (default: the same one). */
    public function post(string $page, array $fields, ?string $from = null): self
    {
        if ($from !== '') {
            $this->get($from ?? $page);
        }
        $token = preg_match('/name="_csrf" value="(\w+)"/', $this->html, $m) ? $m[1] : '';
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, $fields + ['_csrf' => $token]);
        return $this->send($page);
    }

    public function login(string $username, string $password = 'Test-pass-1'): self
    {
        return $this->post('login.php', ['username' => $username, 'password' => $password]);
    }

    public function has(string $text): bool
    {
        return str_contains(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($this->html), ENT_QUOTES)), $text);
    }

    /** The messages on the page, to explain a failed check. */
    public function messages(): string
    {
        preg_match_all('/<div class="[^"]*(?:alert|invalid-feedback)[^"]*"[^>]*>(.*?)<\/div>/s', $this->html, $m);
        return $this->status . ' ' . $this->url . ' ' . trim(preg_replace('/\s+/', ' ', strip_tags(implode(' | ', $m[1])))) ;
    }

    private function send(string $page): self
    {
        curl_setopt($this->curl, CURLOPT_URL, 'http://127.0.0.1:' . $GLOBALS['testEnv']['port'] . '/' . route_path($page));
        $this->html = (string) curl_exec($this->curl);
        $this->status = (int) curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->url = (string) parse_url(curl_getinfo($this->curl, CURLINFO_EFFECTIVE_URL), PHP_URL_PATH);
        return $this;
    }
}
