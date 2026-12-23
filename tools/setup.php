<?php
// First-time setup, on the command line:   php tools/setup.php          (add --demo for sample cars and a sample customer)
// Creates .env, the database and its tables, and the first admin. Safe to run again: steps already done are skipped
// and existing data is never changed.
// (Prints with fwrite: echo would make PHP complain about headers when the app starts.)
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$demo = in_array('--demo', $argv, true);
$stop = function (string $msg): never {
    fwrite(STDERR, "\n$msg\n");
    exit(1);
};
$ask = function (string $question, string $default = '') use ($stop): string {
    fwrite(STDOUT, $question . ($default !== '' ? " [$default]" : '') . ': ');
    $line = fgets(STDIN);
    if ($line === false) {
        $stop('Setup needs answers. Run it in a normal terminal window.');
    }
    return trim($line) !== '' ? trim($line) : $default;
};

if (PHP_VERSION_ID < 80200) {
    $stop('PHP 8.2 or newer is needed. This is PHP ' . PHP_VERSION . '.');
}
foreach (['pdo_mysql', 'mbstring', 'fileinfo'] as $ext) {
    if (!extension_loaded($ext)) {
        $stop("The PHP extension \"$ext\" is off. Turn it on in " . (php_ini_loaded_file() ?: 'php.ini') . " (remove the ; in front of extension=$ext).");
    }
}

// 1. Settings file
$envFile = getenv('APP_ENV_FILE') ?: $root . '/.env';
if (!is_file($envFile)) {
    fwrite(STDOUT, "Settings (press Enter to accept the value in brackets)\n");
    $set = [
        'BUSINESS_NAME' => $ask('Business name', 'Car Rental'),
        'DB_HOST'       => $ask('Database server', '127.0.0.1'),
        'DB_NAME'       => $ask('Database name', 'counter_booking'),
        'DB_USER'       => $ask('Database user', 'root'),
        'DB_PASS'       => $ask('Database password (empty on a new XAMPP)'),
        'APP_URL'       => rtrim($ask('Web address of the app', 'http://localhost:8000'), '/'),
    ];
    $env = file_get_contents($root . '/.env.example');
    foreach ($set as $k => $v) {
        $env = preg_replace_callback('/^' . $k . '=.*$/m', fn() => $k . '="' . $v . '"', $env);
    }
    if (file_put_contents($envFile, $env) === false) {
        $stop('Cannot write ' . $envFile);
    }
    @chmod($envFile, 0600);
    fwrite(STDOUT, "Created .env\n");
}

// 2. Database and tables
$c = (require $root . '/config/config.php')['db'];
if (!preg_match('/^\w+$/', $c['name'])) {
    $stop('The database name may only have letters, numbers and _.');
}
$connect = fn(string $db) => new PDO('mysql:host=' . $c['host'] . ';charset=utf8mb4' . $db, $c['user'], $c['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => true, PDO::MYSQL_ATTR_MULTI_STATEMENTS => true]);
try {
    try {
        $pdo = $connect(';dbname=' . $c['name']);
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? $ex->getCode()) != 1049) { // 1049: this database does not exist yet
            throw $ex;
        }
        $connect('')->exec("CREATE DATABASE `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo = $connect(';dbname=' . $c['name']);
        fwrite(STDOUT, "Created the database {$c['name']}\n");
    }
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if (!$tables) {
        $st = $pdo->query(file_get_contents($root . '/database/schema.sql'));
        while ($st->nextRowset()) {
        }
        fwrite(STDOUT, "Created the tables\n");
    } elseif (!in_array('bookings', $tables, true)) {
        $stop("The database {$c['name']} belongs to something else (it has other tables). Choose another DB_NAME in .env.");
    }
} catch (PDOException $ex) {
    $stop('Database problem: ' . $ex->getMessage() . "\nIs MySQL running, and are DB_HOST, DB_USER and DB_PASS in .env right?");
}
unset($pdo, $st);

// 3. First admin
require $root . '/app/bootstrap.php';
if ($demo) {
    require __DIR__ . '/demo-seed.php';
} elseif (!q("SELECT 1 FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn()) {
    fwrite(STDOUT, "\nFirst admin account\n");
    $name = $ask('Your name', 'Admin');
    do {
        $username = strtolower($ask('Username', 'admin'));
        $err = username_error($username);
        fwrite(STDOUT, $err ? $err . "\n" : '');
    } while ($err);
    do {
        $password = $ask('Password, at least 8 characters (empty: make one for me)');
        $made = $password === '';
        $password = $made ? bin2hex(random_bytes(8)) : $password;
        $err = password_error($password, $password);
        fwrite(STDOUT, $err ? $err . "\n" : '');
    } while ($err);
    App\Repositories\UserRepository::insert($name, $username, password_hash($password, PASSWORD_DEFAULT), 'admin');
    fwrite(STDOUT, "Admin \"$username\" created." . ($made ? " Password: $password (write it down, it is not shown again)" : '') . "\n");
}

fwrite(STDOUT, "\nDone. Start the app:   php -S localhost:8000 router.php\nStaff log in at:       http://localhost:8000/staff/login\n");
