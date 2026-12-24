<?php
// Messages: Telegram alerts for the owner/staff, emails to customers, and the text of
// customer messages (also used for the one-tap WhatsApp buttons).
// Sending never breaks a page: failures are logged in `notifications` and the PHP error log.

/* ---------------------------------------------------------------
 * Telegram
 * ------------------------------------------------------------- */

function telegram_ready(): bool
{
    return setting('telegram_token') !== '' && telegram_chats() !== [];
}

function telegram_chats(): array
{
    return array_values(array_filter(array_map('trim', explode(',', setting('telegram_chats'))), fn($c) => preg_match('/^-?\d{3,20}$/', $c)));
}

/** Low-level call to the Telegram Bot API. Returns [ok, decoded response or error text]. */
function telegram_api(string $method, array $params, bool $multipart = false): array
{
    $token = setting('telegram_token');
    if ($token === '' || !function_exists('curl_init')) {
        return [false, 'Telegram is not set up'];
    }
    $base = getenv('TELEGRAM_API_BASE') ?: 'https://api.telegram.org';
    $ch = curl_init($base . '/bot' . $token . '/' . $method);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $multipart ? $params : http_build_query($params),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT        => 30,
    ]);
    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return [false, 'Connection failed: ' . $err];
    }
    $json = json_decode((string) $raw, true);
    if (!is_array($json) || empty($json['ok'])) {
        return [false, (string) ($json['description'] ?? 'Unexpected reply from Telegram')];
    }
    return [true, $json];
}

/**
 * Send an alert to every Telegram chat in Settings. $type + $ref make it "once only" (null ref = always send).
 * Text uses Telegram HTML: <b>, <i>, <a href>. Returns true if at least one chat got it.
 */
function telegram_alert(string $type, ?string $ref, string $html): bool
{
    if (!telegram_ready()) {
        return false;
    }
    $any = false;
    foreach (telegram_chats() as $chat) {
        if ($ref !== null && notification_sent('telegram', $type, $ref, $chat)) {
            continue;
        }
        [$ok, $res] = telegram_api('sendMessage', [
            'chat_id' => $chat, 'text' => mb_substr($html, 0, 4000), 'parse_mode' => 'HTML', 'disable_web_page_preview' => 'true',
        ]);
        notification_log('telegram', $type, $ref ?? ('t' . microtime(true)), $chat, null, $ok, $ok ? null : (string) $res);
        $any = $any || $ok;
    }
    return $any;
}

/** Send a file (e.g. a backup) to every Telegram chat. */
function telegram_document(string $path, string $caption): bool
{
    if (!telegram_ready() || !is_file($path)) {
        return false;
    }
    $any = false;
    foreach (telegram_chats() as $chat) {
        [$ok, $res] = telegram_api('sendDocument', [
            'chat_id' => $chat, 'caption' => mb_substr($caption, 0, 1000), 'document' => new CURLFile($path),
        ], true);
        notification_log('telegram', 'backup', basename($path), $chat, null, $ok, $ok ? null : (string) $res);
        $any = $any || $ok;
    }
    return $any;
}

/** Escape text for Telegram HTML. */
function tg(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Absolute link to a page of the app (for alerts and emails). Needs APP_URL in .env when run by cron. */
function app_link(string $path = ''): string
{
    $base = rtrim((string) config('app_url'), '/');
    if ($base === '' && !empty($_SERVER['HTTP_HOST'])) {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $base  = ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . config('base_path');
    }
    return $base . '/' . route_path($path);
}

/* ---------------------------------------------------------------
 * Email (PHP mail(), which cPanel sends through its own mail server)
 * ------------------------------------------------------------- */

function email_ready(): bool
{
    return setting_on('email_enabled') && filter_var(setting('email_from'), FILTER_VALIDATE_EMAIL);
}

function valid_email(?string $e): bool
{
    return $e !== null && $e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
}

/** The email as a simple branded page: logo or name, the text, contact details. Works without pictures. */
function email_html(string $body, string $footer): string
{
    $p    = brand_palette();
    $logo = setting('brand_logo_file') !== '' && logo_plate('#ffffff') === ''
        ? '<img src="' . e(app_link('file.php?f=' . rawurlencode(setting('brand_logo_file')))) . '" alt="' . e(business_name()) . '" style="max-height:44px;max-width:200px;border:0;font-size:20px;font-weight:bold;color:#15191d">'
        : '<span style="font-size:20px;font-weight:bold;color:#15191d">' . e(business_name()) . '</span>';
    $text = fn(string $t) => nl2br((string) preg_replace('~(https?://[^\s<]+)~', '<a href="$1" style="color:' . $p['brand-text'] . '">$1</a>', e(trim($t))));
    return '<!doctype html><html lang="en"><body style="margin:0;padding:0;background:#f3f5f6"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f5f6"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.55;color:#15191d">'
        . '<tr><td style="padding:22px 28px;border-top:6px solid ' . $p['brand-ui'] . ';border-radius:12px 12px 0 0">' . $logo . '</td></tr>'
        . '<tr><td style="padding:4px 28px 26px">' . $text($body) . '</td></tr>'
        . '<tr><td style="padding:16px 28px 22px;border-top:1px solid #dfe3e6;font-size:14px;color:#59626b">' . $text(ltrim($footer, "\n— ")) . '</td></tr></table></td></tr></table></body></html>';
}

/** Send one email to a customer (plain text and branded HTML), once per $type + $ref (null ref = always). */
function email_customer(string $to, string $type, ?string $ref, string $subject, string $body): bool
{
    if (!email_ready() || !valid_email($to)) {
        return false;
    }
    if ($ref !== null && notification_sent('email', $type, $ref, $to)) {
        return true;
    }
    $from     = setting('email_from');
    $fromName = setting('email_from_name') !== '' ? setting('email_from_name') : business_name();
    $headers  = [
        'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . ' <' . $from . '>',
        'Reply-To: ' . $from,
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . ($mark = 'cb' . bin2hex(random_bytes(12))) . '"',
        'X-Mailer: CounterBooking',
    ];
    $footer = "\n\n— " . business_name()
        . (setting('business_whatsapp') !== '' ? "\nWhatsApp: " . setting('business_whatsapp') : '')
        . (setting('business_phone') !== '' ? "\nPhone: " . setting('business_phone') : '')
        . "\n\nThis is an automatic message.";
    $message = '';
    foreach (['plain' => $body . $footer, 'html' => email_html($body, $footer)] as $kind => $part) {
        $message .= "--$mark\r\nContent-Type: text/$kind; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($part));
    }
    $message .= "--$mark--\r\n";
    $ok = false;
    $error = null;
    try {
        $ok = @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $message, implode("\r\n", $headers), '-f' . $from);
        if (!$ok) {
            $error = 'mail() returned false';
        }
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
    notification_log('email', $type, $ref ?? ('t' . microtime(true)), $to, $subject, $ok, $error);
    return $ok;
}

/* ---------------------------------------------------------------
 * Log (also prevents sending the same message twice)
 * ------------------------------------------------------------- */

/** True when this message was sent already, or failed 3 times (then we stop trying). */
function notification_sent(string $channel, string $type, string $ref, string $recipient): bool
{
    try {
        $row = q('SELECT status, tries FROM notifications WHERE channel = ? AND type = ? AND ref_key = ? AND recipient = ?',
            [$channel, $type, mb_substr($ref, 0, 80), mb_substr($recipient, 0, 150)])->fetch();
        return $row && ($row['status'] === 'sent' || (int) $row['tries'] >= 3);
    } catch (Throwable $ex) {
        return false;
    }
}

function notification_log(string $channel, string $type, string $ref, string $recipient, ?string $subject, bool $ok, ?string $error): void
{
    try {
        q('INSERT INTO notifications (channel, type, ref_key, recipient, subject, status, error, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE tries = tries + 1, status = VALUES(status), error = VALUES(error), created_at = VALUES(created_at)',
            [$channel, $type, mb_substr($ref, 0, 80), mb_substr($recipient, 0, 150), $subject !== null ? mb_substr($subject, 0, 200) : null,
             $ok ? 'sent' : 'failed', $error !== null ? mb_substr($error, 0, 255) : null, now()]);
    } catch (Throwable $ex) {
        error_log('Notification log failed: ' . $ex->getMessage());
    }
    if (!$ok) {
        error_log("Notification failed ($channel/$type to $recipient): $error");
    }
}

/* ---------------------------------------------------------------
 * Customer messages (email body and WhatsApp text share these words)
 * ------------------------------------------------------------- */

/** Everything a customer message needs about a booking. */
function message_booking(int $bookingId): ?array
{
    $b = q('SELECT b.*, c.full_name, c.phone, c.email, car.nickname, car.plate_no, car.model,
                   (SELECT COALESCE(SUM(amount), 0) FROM booking_charges ch WHERE ch.booking_id = b.id AND ch.waived = 0 AND ch.paid_at IS NULL) AS charges_due,
                   (SELECT amount FROM payments pay WHERE pay.booking_id = b.id AND pay.kind = \'rental\' ORDER BY pay.id DESC LIMIT 1) AS last_payment
              FROM bookings b JOIN customers c ON c.id = b.customer_id JOIN cars car ON car.id = b.car_id
             WHERE b.id = ?', [$bookingId])->fetch();
    return $b ?: null;
}

/** Short first name for greetings. */
function first_name(string $full): string
{
    $parts = preg_split('/\s+/', trim($full));
    return $parts[0] ?? $full;
}

/** "Myvi (VBX 1234), Sat 2 Nov, 10:00 AM – 8:00 PM" */
function message_trip(array $b): string
{
    return $b['nickname'] . ' (' . $b['plate_no'] . '), ' . format_range($b['pickup_at'], $b['return_at']);
}

/** How to pay: amount, QR note and payment details from Settings. */
function message_payment_lines(array $b): string
{
    $lines = 'Amount: ' . money(booking_balance($b)) . ((float) $b['paid_amount'] > 0 ? ' (' . money($b['paid_amount']) . ' already paid)' : '') . "\nReference: " . booking_code($b);
    if (setting('payment_details') !== '') {
        $lines .= "\n" . setting('payment_details');
    }
    return $lines;
}

/**
 * [subject, text] for a customer message about a booking.
 * Types: confirmed, pickup_reminder, return_reminder, overdue, receipt, payment_details, charges_due.
 */
function customer_message(string $type, array $b): array
{
    $hi   = 'Hi ' . first_name($b['full_name']) . ',';
    $trip = message_trip($b);
    $id   = booking_code($b); // customers see the reference, not the running number
    [$from, $to] = booking_places($b);
    $addr = ($from !== '' ? "\nPickup at: " . place_text($from) : '') . ($to !== '' ? "\nReturn to: " . place_text($to) : '');
    $left = booking_balance($b);
    $part = $left > 0 && (float) $b['paid_amount'] > 0; // some of the price is paid
    switch ($type) {
        case 'confirmed':
            return ['Booking ' . $id . ' confirmed',
                "$hi\n\nYour booking $id is confirmed.\n$trip\nTotal: " . money($b['final_price'])
                . ($b['payment_status'] === 'paid' ? ' (paid)' : ($part ? ' (' . money($b['paid_amount']) . ' received, ' . money($left) . ' to pay when you return the car)' : ', paid when you return the car')) . $addr
                . "\n\nPlease bring your IC/passport and driving licence."];
        case 'pickup_reminder':
            return ['Reminder: pickup ' . date('D j M, g:i A', strtotime($b['pickup_at'])),
                "$hi\n\nA reminder that your car is ready for pickup at " . date('g:i A, D j M', strtotime($b['pickup_at'])) . ".\n$trip" . $addr
                . ($b['payment_status'] !== 'paid' ? "\n\n" . ($part ? 'Still to pay ' : 'Total ') . money($left) . ', paid when you return the car.' : '')
                . "\n\nPlease bring your IC/passport and driving licence."];
        case 'return_reminder':
            return ['Reminder: return by ' . date('g:i A', strtotime($b['return_at'])),
                "$hi\n\nPlease return " . $b['nickname'] . ' (' . $b['plate_no'] . ') by ' . date('g:i A, D j M', strtotime($b['return_at']))
                . ($to !== '' ? ', to ' . place_text($to) : '') . ".\nIf you need more time, contact us before then to extend."];
        case 'overdue':
            return ['Your rental is overdue',
                "$hi\n\n" . $b['nickname'] . ' (' . $b['plate_no'] . ') was due back at ' . date('g:i A, D j M', strtotime($b['return_at']))
                . ".\nPlease return it as soon as possible or contact us. Late returns may be charged."];
        case 'receipt':
            return ['Receipt for booking ' . $id,
                "$hi\n\nThank you. We received your payment of " . money($b['last_payment'] ?? $b['final_price']) . " for booking $id.\n$trip"
                . ($part ? "\n\nStill to pay: " . money($left) . ', when you return the car.' : '')];
        case 'payment_details':
            return ['Payment for booking ' . $id,
                "$hi\n\n" . ($b['status'] === 'completed' ? "Please pay for booking $id ($trip):\n" : "You can pay for booking $id ($trip) when you return the car, or now by DuitNow:\n") . message_payment_lines($b)
                . "\n\nIf you pay now, please send us the payment screenshot."];
        case 'charges_due':
            return ['Extra charges for booking ' . $id,
                "$hi\n\nThere are extra charges of " . money($b['charges_due']) . " for booking $id ($trip).\nPlease contact us to settle them."];
    }
    throw new InvalidArgumentException('Unknown message type ' . $type);
}

/** WhatsApp link with a ready-written message to the customer. */
function whatsapp_message_link(string $phone, string $text): string
{
    return wa_link($phone) . '?text=' . rawurlencode($text);
}

/** Email a booking message to its customer (if they gave an email). Once per type and booking ($part tells several payments apart). */
function email_booking(string $type, int $bookingId, string $part = ''): bool
{
    $b = message_booking($bookingId);
    if (!$b || !valid_email($b['email'])) {
        return false;
    }
    [$subject, $text] = customer_message($type, $b);
    return email_customer($b['email'], $type, 'b' . $bookingId . $part, $subject, $text);
}
