<?php
/* ---------------------------------------------------------------
 * Condition photos
 * ------------------------------------------------------------- */

/** ['pickup' => [rows], 'return' => [rows]] */
function booking_photos(int $bookingId): array
{
    $out = ['pickup' => [], 'return' => []];
    foreach (q('SELECT * FROM booking_photos WHERE booking_id = ? ORDER BY id', [$bookingId])->fetchAll() as $r) {
        $out[$r['stage']][] = $r;
    }
    return $out;
}

/**
 * Save the photos uploaded in the multi-file input $field. Returns [count saved, errors].
 * Each file: JPG/PNG/WEBP, max 5 MB. Up to 12 per stage.
 */
function save_booking_photos(int $bookingId, string $stage, string $field, int $userId): array
{
    $files = $_FILES[$field] ?? null;
    if (!$files || !is_array($files['name'] ?? null)) {
        return [0, []];
    }
    $saved = 0;
    $errors = [];
    $count = count($files['name']);
    for ($i = 0; $i < min($count, 12); $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        // Reuse the single-file checks by presenting each file on its own.
        $_FILES['__photo'] = ['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i],
                              'error' => $files['error'][$i], 'size' => $files['size'][$i]];
        try {
            $path = save_upload('__photo', 'photos', UPLOAD_TYPES_IMAGE);
            if ($path) {
                q('INSERT INTO booking_photos (booking_id, stage, file, created_by, created_at) VALUES (?, ?, ?, ?, ?)', [$bookingId, $stage, $path, $userId, now()]);
                $saved++;
            }
        } catch (UploadError $ex) {
            $errors[] = $files['name'][$i] . ': ' . $ex->getMessage();
        }
    }
    unset($_FILES['__photo']);
    return [$saved, $errors];
}

/** Number of files chosen in a multi-file input (before saving). */
function chosen_files(string $field): int
{
    $f = $_FILES[$field]['error'] ?? [];
    return is_array($f) ? count(array_filter($f, fn($e) => $e !== UPLOAD_ERR_NO_FILE)) : 0;
}
