<?php
// Backup of the uploaded files (IC and licence copies, receipts, car photos) as one .tar in storage/backups/.
// Made only when something changed since the last one; the newest two are kept, so the disk doesn't fill up.
// Restore: unpack it in the app folder (cPanel File Manager > Extract). It puts everything back in storage/uploads/.

const FILE_BACKUPS_KEPT = 2;

/** Uploaded files: name in the archive => path. */
function upload_files(): array
{
    $root = STORAGE_ROOT . '/uploads';
    $out = [];
    if (is_dir($root)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f->isFile()) {
                $out['storage/uploads/' . str_replace('\\', '/', substr((string) $f, strlen($root) + 1))] = (string) $f;
            }
        }
    }
    ksort($out);
    return $out;
}

/** Make a backup of the uploads. Returns the path, or null when nothing changed since the last one ($force: make it anyway). */
function backup_files_create(bool $force = false): ?string
{
    $files = upload_files();
    if (!$files) {
        return null;
    }
    $size = 0;
    $print = '';
    foreach ($files as $name => $path) {
        $size += filesize($path);
        $print .= $name . ':' . filesize($path) . ':' . filemtime($path) . "\n";
    }
    $print = hash('sha256', $print);
    $last  = array_values(array_filter(backup_list(), fn($b) => $b['kind'] === 'files'));
    if (!$force && $last && setting('backup_files_print') === $print) {
        return null;
    }
    $free = @disk_free_space(backup_dir());
    if ($free !== false && $free < $size + 50 * 1048576) {
        throw new RuntimeException('Not enough disk space for the files backup (' . round($size / 1048576) . ' MB needed).');
    }
    $target = backup_dir() . '/backup-' . date('Ymd-His') . '-files.tar';
    try {
        tar_write($target . '.part', $files);
        rename($target . '.part', $target);
    } catch (Throwable $ex) {
        @unlink($target . '.part');
        throw $ex;
    }
    set_setting('backup_files_print', $print);
    foreach (array_slice(array_values(array_filter(backup_list(), fn($b) => $b['kind'] === 'files')), FILE_BACKUPS_KEPT) as $old) {
        @unlink(backup_dir() . '/' . $old['name']);
    }
    return $target;
}
