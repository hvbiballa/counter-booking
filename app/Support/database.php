<?php
// Shared PDO connection.

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c   = config('db');
        $dsn = 'mysql:host=' . $c['host'] . ';dbname=' . $c['name'] . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, $c['user'], $c['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Use the app's time zone for NOW() and CURRENT_TIMESTAMP too (shared hosts often run MySQL in UTC or US time).
            try {
                $pdo->exec("SET time_zone = '" . date('P') . "'");
            } catch (PDOException $ex) {
                error_log('Could not set the database time zone: ' . $ex->getMessage());
            }
        } catch (PDOException $ex) {
            error_log('DB connection failed: ' . $ex->getMessage());
            http_response_code(500);
            exit('Database connection failed. Check the database settings in config/config.php.');
        }
    }
    return $pdo;
}

/** Run a query with parameters and return the statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
