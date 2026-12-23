<?php
// Writes a plain .tar archive without any PHP extension or much memory (files are copied in pieces).

/** @param array<string, string> $files name in the archive => path on disk. Returns how many files were added. */
function tar_write(string $target, array $files): int
{
    $out = fopen($target, 'wb');
    if (!$out) {
        throw new RuntimeException('Cannot write the archive. Check that storage/ is writable.');
    }
    $put = function (string $data) use ($out): void {
        if (fwrite($out, $data) !== strlen($data)) {
            throw new RuntimeException('The disk is full.');
        }
    };
    $n = 0;
    try {
        foreach ($files as $name => $path) {
            $in = @fopen($path, 'rb');
            if (!$in) {
                continue; // removed since the list was made
            }
            $size = fstat($in)['size'];
            if (strlen($name) > 100) {
                throw new RuntimeException('File name too long for the archive: ' . $name);
            }
            $head = str_pad($name, 100, "\0") . "0000644\0" . "0000000\0" . "0000000\0" . sprintf('%011o', $size) . "\0" . sprintf('%011o', filemtime($path)) . "\0"
                . '        ' . '0' . str_repeat("\0", 100) . "ustar\0" . '00' . str_repeat("\0", 247);
            $sum  = array_sum(array_map('ord', str_split($head)));
            $put(substr_replace($head, sprintf('%06o', $sum) . "\0 ", 148, 8));
            $left = $size;
            while ($left > 0 && ($chunk = fread($in, min(1 << 20, $left))) !== false && $chunk !== '') {
                $put($chunk);
                $left -= strlen($chunk);
            }
            fclose($in);
            if ($left > 0) {
                throw new RuntimeException('Could not read ' . $name . ' completely.');
            }
            $put(str_repeat("\0", (512 - $size % 512) % 512));
            $n++;
        }
        $put(str_repeat("\0", 1024));
    } finally {
        fclose($out);
    }
    return $n;
}
