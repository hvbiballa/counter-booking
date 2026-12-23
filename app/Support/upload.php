<?php
// File uploads (car photos, payment proofs, customer documents, condition photos, receipts).
// Files are stored in storage/uploads/<folder>/ with random names and served only through file.php.

const UPLOAD_TYPES_IMAGE = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const UPLOAD_TYPES_PROOF = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
const UPLOAD_MAX_BYTES   = 5 * 1024 * 1024;
// Folders under storage/uploads. cars/, brand/ (logo, home photo) and settings/ (DuitNow QR) are public; the rest need a login (see file.php).
const UPLOAD_PATH_RE     = '#^(cars|payments|maintenance|customers|photos|charges|expenses|settings|brand)/[a-f0-9]{32}\.(jpg|png|webp|pdf)$#';

class UploadError extends RuntimeException {}

/**
 * Save an uploaded file. Returns the stored relative path (e.g. "cars/ab12….jpg"),
 * or null when no file was chosen. Throws UploadError with a user-friendly message.
 */
function save_upload(string $field, string $folder, array $allowedTypes): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > UPLOAD_MAX_BYTES) {
        throw new UploadError('The file is too large (max 5 MB).');
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        throw new UploadError('The upload failed. Please try again.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($allowedTypes[$mime])) {
        $exts = strtoupper(implode(', ', array_unique(array_values($allowedTypes))));
        throw new UploadError('Unsupported file type. Allowed: ' . $exts . '.');
    }

    $dir = STORAGE_ROOT . '/uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new UploadError('Upload folder is not writable. Check storage/uploads permissions.');
    }

    $name = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        throw new UploadError('Could not save the file. Check storage/uploads permissions.');
    }
    return $folder . '/' . $name;
}

function delete_upload(?string $path): void
{
    if ($path && preg_match(UPLOAD_PATH_RE, $path)) {
        @unlink(STORAGE_ROOT . '/uploads/' . $path);
    }
}

/** URL of a stored file (through the protected file.php). */
/** Address of an uploaded file; $width asks for a smaller copy of a car photo (160, 320 or 640). */
function upload_url(?string $path, int $width = 0): string
{
    return $path ? url('file.php?f=' . rawurlencode($path) . ($width ? '&w=' . $width : '')) : '';
}
