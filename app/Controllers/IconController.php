<?php

namespace App\Controllers;

/**
 * App icon in the business's own look (browser tab, phone home screen), made once per brand and size:
 * the uploaded icon, or a square logo, or the car mark in the brand colour.
 */
final class IconController
{
    public function __invoke(): void
    {
        $size = (int) get('size');
        if (!in_array($size, [32, 180, 192, 512], true)) {
            http_response_code(404);
            exit('Not found');
        }
        $fallback = APP_ROOT . '/assets/icon-' . ($size === 32 ? 180 : $size) . '.png';
        $out = $fallback;

        if (function_exists('imagecreatetruecolor')) {
            $p     = brand_palette();
            $logo  = logo_info();
            $icon  = setting('brand_icon_file');
            $ratio = $logo && $logo['h'] ? $logo['w'] / $logo['h'] : 0;
            $from  = $icon !== '' ? $icon : ($ratio > 0.75 && $ratio < 1.34 ? $logo['f'] : '');
            $file  = STORAGE_ROOT . '/thumbs/icon-' . md5($from . $p['brand'] . $p['on-brand']) . '-' . $size . '.png';
            if (!is_file($file)) {
                $src = $from !== '' ? @imagecreatefromstring((string) @file_get_contents(STORAGE_ROOT . '/uploads/' . $from)) : false;
                $img = imagecreatetruecolor($size, $size);
                $rgb = fn(string $hex) => imagecolorallocate($img, ...hex_rgb($hex));
                if ($src) {
                    $sw = imagesx($src);
                    $sh = imagesy($src);
                    $clear = $icon === '' && $logo['clear'];
                    imagefill($img, 0, 0, $rgb($clear && ($plate = logo_plate('#ffffff')) !== '' ? $plate : '#ffffff'));
                    if ($clear) {                                     // see-through logo: whole logo with some space around it
                        $k = $size * 0.8 / max($sw, $sh);
                        [$w, $h] = [(int) round($sw * $k), (int) round($sh * $k)];
                        imagecopyresampled($img, $src, intdiv($size - $w, 2), intdiv($size - $h, 2), 0, 0, $w, $h, $sw, $sh);
                    } else {                                          // picture: fill the square from the middle
                        $m = min($sw, $sh);
                        imagecopyresampled($img, $src, 0, 0, intdiv($sw - $m, 2), intdiv($sh - $m, 2), $size, $size, $m, $m);
                    }
                } else {                                              // the car mark: green -> brand colour, white -> text colour
                    $base = imagecreatefrompng(APP_ROOT . '/assets/icon-512.png');
                    imagefill($img, 0, 0, imagecolorallocate($img, 11, 110, 79));
                    imagecopyresampled($img, $base, 0, 0, 0, 0, $size, $size, imagesx($base), imagesy($base));
                    $shade = [];
                    for ($y = 0; $y < $size; $y++) {
                        for ($x = 0; $x < $size; $x++) {
                            $t = max(0, min(20, (int) round((((imagecolorat($img, $x, $y) >> 16) & 255) - 11) / 244 * 20)));
                            $shade[$t] ??= $rgb(color_mix($p['brand'], $p['on-brand'], $t / 20));
                            imagesetpixel($img, $x, $y, $shade[$t]);
                        }
                    }
                }
                @mkdir(dirname($file), 0755, true);
                if (!@imagepng($img, $file, 9)) {                     // storage not writable: send it without keeping it
                    header('Content-Type: image/png');
                    imagepng($img);
                    exit;
                }
            }
            $out = $file;
        }
        header('Content-Type: image/png');
        header('Content-Length: ' . filesize($out));
        header('Cache-Control: public, max-age=604800');
        header_remove('Pragma');
        header_remove('Expires');
        readfile($out);
    }
}
