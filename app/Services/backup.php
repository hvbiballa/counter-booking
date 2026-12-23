<?php
// Database backups in pure PHP (works on shared hosting without shell access).
// Files go to storage/backups/ (blocked from the web) as gzip-compressed SQL.
// Restore: phpMyAdmin > Import > choose the .sql.gz file.
// The uploaded files are saved separately, see backup_files.php.

function backup_dir(): string
{
    $dir = STORAGE_ROOT . '/backups';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    return $dir;
}

/** Make a backup now. Returns the file path. Throws on failure. */
function backup_create(): string
{
    $pdo  = db();
    $file = backup_dir() . '/backup-' . date('Ymd-His') . '.sql.gz';
    $gz   = gzopen($file, 'wb6');
    if (!$gz) {
        throw new RuntimeException('Cannot write the backup file. Check that storage/ is writable.');
    }
    $w = fn(string $s) => gzwrite($gz, $s);
    $w("-- Counter Booking backup\n-- Made: " . date('Y-m-d H:i:s') . ' (' . date_default_timezone_get() . ")\n-- Version: " . APP_VERSION . "\n\n");
    $w("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

    foreach ($pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM) as [$table]) {
        $create = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '', $table) . '`')->fetch(PDO::FETCH_NUM)[1];
        $w("DROP TABLE IF EXISTS `$table`;\n$create;\n\n");
        $stmt = $pdo->query('SELECT * FROM `' . str_replace('`', '', $table) . '`', PDO::FETCH_ASSOC);
        $batch = [];
        $cols  = null;
        while ($row = $stmt->fetch()) {
            $cols ??= '(`' . implode('`, `', array_keys($row)) . '`)';
            $batch[] = '(' . implode(', ', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
            if (count($batch) >= 200) {
                $w("INSERT INTO `$table` $cols VALUES\n" . implode(",\n", $batch) . ";\n");
                $batch = [];
            }
        }
        if ($batch) {
            $w("INSERT INTO `$table` $cols VALUES\n" . implode(",\n", $batch) . ";\n");
        }
        $w("\n");
    }
    $w("SET FOREIGN_KEY_CHECKS = 1;\n");
    gzclose($gz);
    return $file;
}

/** Backups on the server, newest first: [name, size, time, kind: 'database' or 'files']. */
function backup_list(): array
{
    $out = [];
    foreach (array_merge(glob(backup_dir() . '/backup-*.sql.gz') ?: [], glob(backup_dir() . '/backup-*-files.tar') ?: []) as $f) {
        $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f), 'kind' => str_ends_with($f, '.tar') ? 'files' : 'database'];
    }
    usort($out, fn($a, $b) => [$b['time'], $b['name']] <=> [$a['time'], $a['name']]);
    return $out;
}

/** Delete database backups older than the number of days in Settings (always keeps the newest 3). */
function backup_prune(): int
{
    $keepDays = max(1, setting_int('backup_keep_days'));
    $n = 0;
    foreach (array_slice(array_values(array_filter(backup_list(), fn($b) => $b['kind'] === 'database')), 3) as $b) {
        if ($b['time'] < time() - $keepDays * 86400) {
            @unlink(backup_dir() . '/' . $b['name']);
            $n++;
        }
    }
    return $n;
}

function backup_path(string $name): ?string
{
    if (!preg_match('/^backup-\d{8}-\d{6}(\.sql\.gz|-files\.tar)$/', $name)) {
        return null;
    }
    $p = backup_dir() . '/' . $name;
    return is_file($p) ? $p : null;
}
