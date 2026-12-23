<?php
// Activity log: records who did what, and when. Viewed by admin on activity.php.
// Logging must never break the app, so every failure is swallowed (and written to the PHP error log).

/** [action => [label, icon, group]] */
function activity_actions(): array
{
    return [
        'auth.login'         => ['Logged in', 'bi-box-arrow-in-right', 'auth'],
        'auth.login_failed'  => ['Failed login', 'bi-shield-exclamation', 'auth'],
        'auth.logout'        => ['Logged out', 'bi-box-arrow-right', 'auth'],
        'auth.password'      => ['Changed own password', 'bi-key', 'auth'],
        'booking.create'     => ['Created booking', 'bi-journal-plus', 'bookings'],
        'booking.edit'       => ['Changed booking', 'bi-pencil', 'bookings'],
        'booking.cancel'     => ['Cancelled booking', 'bi-x-circle', 'bookings'],
        'booking.no_show'    => ['Marked no-show', 'bi-person-x', 'bookings'],
        'booking.checkout'   => ['Handed over car', 'bi-key', 'bookings'],
        'booking.checkin'    => ['Car returned', 'bi-box-arrow-in-down', 'bookings'],
        'booking.tags'       => ['Marked issues', 'bi-tags', 'bookings'],
        'payment.record'     => ['Recorded payment', 'bi-cash-coin', 'payments'],
        'payment.refund'     => ['Refunded a payment', 'bi-arrow-counterclockwise', 'payments'],
        'payment.deposit'    => ['Took a deposit', 'bi-safe', 'payments'],
        'payment.deposit_return' => ['Returned a deposit', 'bi-arrow-counterclockwise', 'payments'],
        'payment.deposit_used' => ['Used the deposit', 'bi-safe', 'payments'],
        'customer.create'    => ['Added customer', 'bi-person-plus', 'customers'],
        'customer.edit'      => ['Edited customer', 'bi-person-gear', 'customers'],
        'car.create'         => ['Added car', 'bi-car-front', 'cars'],
        'car.edit'           => ['Edited car', 'bi-car-front', 'cars'],
        'maintenance.create' => ['Recorded maintenance', 'bi-wrench-adjustable', 'cars'],
        'maintenance.edit'   => ['Edited maintenance', 'bi-wrench-adjustable', 'cars'],
        'maintenance.delete' => ['Deleted maintenance', 'bi-trash', 'cars'],
        'pricing.save'       => ['Changed prices', 'bi-tags', 'settings'],
        'pricing.delete'     => ['Deleted price tier', 'bi-tags', 'settings'],
        'promo.create'       => ['Added promo code', 'bi-ticket-perforated', 'settings'],
        'promo.edit'         => ['Edited promo code', 'bi-ticket-perforated', 'settings'],
        'staff.create'       => ['Added staff account', 'bi-person-plus', 'settings'],
        'staff.edit'         => ['Edited staff account', 'bi-people', 'settings'],
        'terms.edit'         => ['Edited terms', 'bi-file-earmark-text', 'settings'],
        'terms.restore'      => ['Restored terms', 'bi-arrow-counterclockwise', 'settings'],
        'report.export'      => ['Exported bookings CSV', 'bi-download', 'reports'],
        'online.request'     => ['Online booking received', 'bi-globe2', 'bookings'],
        'online.proof'       => ['Customer uploaded payment proof', 'bi-receipt', 'payments'],
        'online.approve'     => ['Approved online booking', 'bi-check2-circle', 'bookings'],
        'online.reject'      => ['Declined online booking', 'bi-x-circle', 'bookings'],
        'online.cancel'      => ['Customer cancelled online booking', 'bi-x-circle', 'bookings'],
        'online.lookup'      => ['Returning guest filled in their details', 'bi-person-check', 'customers'],
        'online.lookup_failed' => ['Returning-guest lookup failed', 'bi-shield-exclamation', 'customers'],
        'customer.signup'    => ['Customer created an account', 'bi-person-plus', 'customers'],
        'customer.login'     => ['Customer logged in', 'bi-box-arrow-in-right', 'customers'],
        'customer.login_failed' => ['Customer login failed', 'bi-shield-exclamation', 'customers'],
        'customer.profile'   => ['Customer updated their profile', 'bi-person-gear', 'customers'],
        'customer.password'  => ['Customer changed their password', 'bi-key', 'customers'],
        'customer.reset_request' => ['Customer asked for a password link', 'bi-key', 'customers'],
        'customer.account_link' => ['Sent a set-password link', 'bi-link-45deg', 'customers'],
        'customer.claim'     => ['Asked for an account (staff confirm)', 'bi-person-lock', 'customers'],
        'customer.claim_declined' => ['Declined an account request', 'bi-person-x', 'customers'],
        'customer.license'   => ['Customer updated their licence', 'bi-card-heading', 'customers'],
        'customer.cancel'    => ['Customer cancelled a booking', 'bi-x-circle', 'bookings'],
        'extension.request'  => ['Customer asked for more time', 'bi-hourglass-split', 'bookings'],
        'extension.approve'  => ['Approved more time', 'bi-hourglass-top', 'bookings'],
        'extension.decline'  => ['Declined more time', 'bi-hourglass-bottom', 'bookings'],
        'extension.cancel'   => ['Customer withdrew a request for more time', 'bi-x-circle', 'bookings'],
        'customer.verified'  => ['IC and licence verified', 'bi-patch-check', 'customers'],
        'customer.unverified' => ['Verification removed', 'bi-patch-minus', 'customers'],
        'booking.reviewed'   => ['Checked online customer', 'bi-person-check', 'bookings'],
        'charge.add'         => ['Added extra charge', 'bi-plus-circle', 'payments'],
        'charge.waive'       => ['Waived extra charge', 'bi-dash-circle', 'payments'],
        'charge.pay'         => ['Recorded extra charge payment', 'bi-cash-coin', 'payments'],
        'photos.add'         => ['Added condition photos', 'bi-camera', 'bookings'],
        'expense.create'     => ['Recorded car expense', 'bi-receipt', 'cars'],
        'expense.delete'     => ['Deleted car expense', 'bi-trash', 'cars'],
        'cash.close'         => ['Closed the cash drawer', 'bi-safe', 'payments'],
        'settings.save'      => ['Changed settings', 'bi-gear', 'settings'],
        'backup.create'      => ['Made a backup', 'bi-database-down', 'settings'],
        'backup.download'    => ['Downloaded a backup', 'bi-download', 'settings'],
        'auth.logout_others' => ['Logged out other devices', 'bi-box-arrow-right', 'auth'],
        'auth.2fa_on'        => ['Turned on 2-step login', 'bi-shield-lock', 'auth'],
        'auth.2fa_off'       => ['Turned off 2-step login', 'bi-shield', 'auth'],
    ];
}

function activity_groups(): array
{
    return ['auth' => 'Logins', 'bookings' => 'Bookings', 'payments' => 'Payments', 'customers' => 'Customers',
            'cars' => 'Cars & maintenance', 'settings' => 'Settings', 'reports' => 'Exports'];
}

/**
 * Record an action by the logged-in user (or by $userId / $username for login attempts).
 */
function log_activity(string $action, string $summary, ?string $entityType = null, ?int $entityId = null,
                      ?int $userId = null, ?string $username = null): void
{
    try {
        if ($userId === null && $username === null) {
            $u        = current_user();
            $userId   = $u ? (int) $u['id'] : null;
            $username = $u['username'] ?? null;
        }
        q('INSERT INTO activity_log (user_id, username, action, entity_type, entity_id, summary, ip, created_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $username !== null ? mb_substr($username, 0, 50) : null, $action, $entityType, $entityId,
             mb_substr($summary, 0, 255), substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null, now()]);
    } catch (Throwable $ex) {
        error_log('Activity log failed: ' . $ex->getMessage());
    }
}

/** Link to the record an activity entry is about (or null). */
function activity_entity_url(?string $type, ?int $id): ?string
{
    if (!$type || !$id) {
        return null;
    }
    $paths = [
        'booking'     => 'bookings/view.php?id=',
        'customer'    => 'customers/view.php?id=',
        'car'         => 'cars/view.php?id=',
        'maintenance' => 'cars/maintenance.php?id=',
        'promo'       => 'promotions/edit.php?id=',
        'user'        => 'staff/edit.php?id=',
        'terms'       => 'terms/version.php?id=',
    ];
    return isset($paths[$type]) ? url($paths[$type] . $id) : null;
}
