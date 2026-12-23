<?php
// Optional 2-step login with an authenticator app (Google Authenticator, Microsoft Authenticator, ...).
// Standard TOTP: 6 digits, 30-second steps, SHA-1 (RFC 6238). No outside service is used.

function totp_new_secret(): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $s = '';
    foreach (str_split(random_bytes(32)) as $byte) {
        $s .= $alphabet[ord($byte) & 31];
    }
    return $s; // 32 base32 characters = 160 bits
}

function base32_decode_str(string $b32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32));
    $bits = '';
    foreach (str_split($b32) as $c) {
        $bits .= str_pad(decbin(strpos($alphabet, $c)), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

function totp_code(string $secret, int $step): string
{
    $key  = base32_decode_str($secret);
    $hash = hash_hmac('sha1', pack('N*', 0, $step), $key, true);
    $off  = ord($hash[19]) & 0x0f;
    $num  = ((ord($hash[$off]) & 0x7f) << 24) | (ord($hash[$off + 1]) << 16) | (ord($hash[$off + 2]) << 8) | ord($hash[$off + 3]);
    return str_pad((string) ($num % 1000000), 6, '0', STR_PAD_LEFT);
}

/** Accepts the current code and one step either side (phone clocks drift). */
function totp_verify(string $secret, string $code): bool
{
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) {
        return false;
    }
    $step = (int) floor(time() / 30);
    for ($i = -1; $i <= 1; $i++) {
        if (hash_equals(totp_code($secret, $step + $i), $code)) {
            return true;
        }
    }
    return false;
}

/** otpauth:// link that authenticator apps read from a QR code. */
function totp_uri(string $secret, string $username): string
{
    $issuer = business_name() . ' Counter Booking';
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . $username) . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&digits=6&period=30';
}
