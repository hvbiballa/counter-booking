<?php

namespace App\Controllers;

/**
 * Serves uploaded files. Car photos, the logo and home photo, and the DuitNow QR are public (shown on the booking page);
 * everything else (customer documents, payment proofs, receipts, condition photos) needs a staff login.
 * Car photos can be asked for at a smaller width (&w=160, 320, 640 or 1280): resized once with GD and cached.
 */
final class FileController
{
    public function __invoke(): void
    {
        $f = get('f');
        if (!preg_match(UPLOAD_PATH_RE, $f, $m)) {
            http_response_code(404);
            exit('Not found');
        }
        $public = in_array($m[1], ['cars', 'settings', 'brand'], true);
        if (!$public) {
            require_login();
        }
        $path = STORAGE_ROOT . '/uploads/' . $f;
        if (!is_file($path)) {
            http_response_code(404);
            exit('Not found');
        }
        $types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
        $type  = $types[$m[2]];

        // Smaller car photo for lists (falls back to the original when GD isn't available).
        $w = (int) get('w');
        if (in_array($m[1], ['cars', 'brand'], true) && in_array($w, [160, 320, 640, 1280], true) && function_exists('imagecreatetruecolor')) {
            $thumb = STORAGE_ROOT . '/thumbs/' . $w . '-' . pathinfo($f, PATHINFO_FILENAME) . '.jpg';
            if (!is_file($thumb) && ($src = @imagecreatefromstring((string) file_get_contents($path)))) {
                $sw = imagesx($src);
                $sh = imagesy($src);
                if ($sw > $w) {
                    $th  = (int) round($sh * $w / $sw);
                    $dst = imagecreatetruecolor($w, $th);
                    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $th, $sw, $sh);
                    @mkdir(dirname($thumb), 0755, true);
                    imagejpeg($dst, $thumb, 80);
                    imagedestroy($dst);
                }
                imagedestroy($src);
            }
            if (is_file($thumb)) {
                $path = $thumb;
                $type = 'image/jpeg';
            }
        }

        // Upload names are random and never reused, so public files can be cached for a long time.
        $etag = '"' . md5($path . filemtime($path) . filesize($path)) . '"';
        header('ETag: ' . $etag);
        header('Cache-Control: ' . ($public ? 'public, max-age=2592000, immutable' : 'private, max-age=3600'));
        header_remove('Pragma');
        header_remove('Expires');
        if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
            http_response_code(304);
            exit;
        }
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
        header('Content-Type: ' . $type);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . basename($f) . '"');
        readfile($path);
    }
}
