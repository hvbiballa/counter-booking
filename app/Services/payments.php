<?php
// Money for a booking: rental payments (one or several), refunds and the security deposit.
//
// Every movement is a row in `payments`. Money out (refunds, returned deposits) has a negative amount,
// so adding up the rows always gives what is really in the drawer or the account.
// A deposit is the customer's money: it counts for the cash close, never as income.
// bookings.paid_amount / refunded_amount / deposit_held are running totals of these rows (see sync_booking_payments).
// A refund does not make the customer owe money again.

function payment_kinds(): array
{
    return [
        'rental'         => 'Rental',
        'refund'         => 'Refund',
        'charge_refund'  => 'Refund of extra charges',
        'deposit'        => 'Deposit',
        'deposit_return' => 'Deposit returned',
    ];
}

/** Kinds that count as income (deposits don't). For SQL: kind IN (...). */
const INCOME_KINDS_SQL = "('rental','refund','charge_refund')";

/** What is still to pay for the rental itself (extra charges are separate, see charges_due). */
function booking_balance(array $b): float
{
    return $b['payment_status'] === 'paid' ? 0.0 : max(0.0, round((float) $b['final_price'] - (float) $b['paid_amount'], 2));
}

/** Rental money to give back: the price went below what was paid, or the booking was cancelled. */
function booking_overpaid(array $b): float
{
    $kept = $b['status'] === 'cancelled' ? 0.0 : (float) $b['final_price'];
    return max(0.0, round((float) $b['paid_amount'] - (float) $b['refunded_amount'] - $kept, 2));
}

/** All money rows of a booking, oldest first. */
function booking_payments(int $bookingId): array
{
    return q('SELECT pay.*, u.name AS recorded_by_name FROM payments pay JOIN users u ON u.id = pay.recorded_by
               WHERE pay.booking_id = ? ORDER BY pay.id', [$bookingId])->fetchAll();
}

/** Most that can still be refunded: ['rental' => .., 'charges' => .., 'deposit' => ..]. */
function refundable(int $bookingId): array
{
    $sum = fn(string $kinds) => (float) q("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = ? AND kind IN ($kinds)", [$bookingId])->fetchColumn();
    $charges = (float) q('SELECT COALESCE(SUM(amount), 0) FROM booking_charges WHERE booking_id = ? AND waived = 0 AND paid_at IS NOT NULL', [$bookingId])->fetchColumn();
    return [
        'rental'  => round($sum("'rental','refund'"), 2),
        'charges' => round($charges + $sum("'charge_refund'"), 2),
        'deposit' => round($sum("'deposit','deposit_return'"), 2),
    ];
}

/**
 * Work out a booking's totals from its payment rows, and mark it paid once they cover the price.
 * Call after any change to its price or payments. A paid booking stays paid: later differences are charges or refunds.
 */
function sync_booking_payments(int $bookingId): void
{
    $t = q("SELECT COUNT(CASE WHEN kind = 'rental' THEN 1 END) AS n,
                   COALESCE(SUM(CASE WHEN kind = 'rental' THEN amount END), 0) AS paid,
                   COALESCE(-SUM(CASE WHEN kind = 'refund' THEN amount END), 0) AS refunded,
                   COALESCE(SUM(CASE WHEN kind IN ('deposit','deposit_return') THEN amount END), 0) AS deposit
              FROM payments WHERE booking_id = ?", [$bookingId])->fetch();
    q("UPDATE bookings SET paid_amount = ?, refunded_amount = ?, deposit_held = ?,
                           payment_status = CASE WHEN payment_status = 'paid' OR (? > 0 AND ? >= final_price) THEN 'paid' ELSE 'unpaid' END
        WHERE id = ?", [$t['paid'], $t['refunded'], $t['deposit'], (int) $t['n'], $t['paid'], $bookingId]);
}

/** Adds one money row. Internal: use record_payment() or record_refund(), which check the amount. */
function insert_payment(int $bookingId, string $kind, string $method, float $amount, ?string $proof, ?string $note, int $userId, string $paidAt): int
{
    q('INSERT INTO payments (booking_id, kind, method, amount, proof_file, note, recorded_by, paid_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$bookingId, $kind, $method, number_format($amount, 2, '.', ''), $proof, $note, $userId, $paidAt]);
    return (int) db()->lastInsertId();
}

/** Run $fn with the booking locked, then update its totals. Two people recording at once are handled one after the other. */
function with_locked_booking(int $bookingId, callable $fn): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $b = q('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->fetch();
        if (!$b) {
            throw new RuntimeException('Booking not found.');
        }
        $result = $fn($b);
        sync_booking_payments($bookingId);
        $pdo->commit();
        return $result;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/**
 * Money received: $kind 'rental' (all or part of the price) or 'deposit'.
 * Returns the payment id. Throws RuntimeException with a message for staff when it can't be recorded.
 */
function record_payment(int $bookingId, string $kind, string $method, float $amount, ?string $proof, ?string $note, int $userId, string $paidAt): int
{
    return with_locked_booking($bookingId, function (array $b) use ($bookingId, $kind, $method, $amount, $proof, $note, $userId, $paidAt): int {
        $amount = round($amount, 2);
        if ($kind === 'deposit') {
            if (!in_array($b['status'], ['confirmed', 'ongoing'], true)) {
                throw new RuntimeException('A deposit can only be taken before or during the rental.');
            }
            if ($amount <= 0) {
                throw new RuntimeException('Enter the deposit amount.');
            }
        } else {
            if ($b['payment_status'] === 'paid' || $b['status'] === 'cancelled') {
                throw new RuntimeException('This booking was already paid or cancelled.');
            }
            $due = booking_balance($b);
            if ($amount <= 0 && $due > 0) {
                throw new RuntimeException('Enter the amount received.');
            }
            if ($amount > $due) {
                throw new RuntimeException('Only ' . money($due) . ' is left to pay. Record a deposit separately.');
            }
        }
        return insert_payment($bookingId, $kind, $method, $amount, $proof, $note, $userId, $paidAt);
    });
}

/** Money given back: $what 'rental', 'charges' or 'deposit'. Returns the payment id. Throws RuntimeException when not possible. */
function record_refund(int $bookingId, string $what, string $method, float $amount, ?string $note, int $userId, string $paidAt, ?string $proof = null): int
{
    $kind = ['rental' => 'refund', 'charges' => 'charge_refund', 'deposit' => 'deposit_return'][$what] ?? null;
    if ($kind === null) {
        throw new RuntimeException('Choose what the refund is for.');
    }
    return with_locked_booking($bookingId, function () use ($bookingId, $what, $kind, $method, $amount, $note, $userId, $paidAt, $proof): int {
        $amount = round($amount, 2);
        $max = refundable($bookingId)[$what];
        if ($amount <= 0) {
            throw new RuntimeException('Enter the amount given back.');
        }
        if ($amount > $max) {
            throw new RuntimeException('At most ' . money($max) . ' can be given back for this.');
        }
        return insert_payment($bookingId, $kind, $method, -$amount, $proof, $note, $userId, $paidAt);
    });
}

/**
 * Pay what is owed from the deposit: first the rental, then each extra charge the rest covers in full.
 * No money changes hands, so the deposit goes down by the same amount and with the same method as the payment goes up.
 * Returns the amount used.
 */
function use_deposit(int $bookingId, int $userId): float
{
    return with_locked_booking($bookingId, function (array $b) use ($bookingId, $userId): float {
        $held = refundable($bookingId)['deposit'];
        $method = q("SELECT method FROM payments WHERE booking_id = ? AND kind = 'deposit' ORDER BY id DESC LIMIT 1", [$bookingId])->fetchColumn();
        if ($held <= 0 || !$method) {
            throw new RuntimeException('There is no deposit to use.');
        }
        $used = 0.0;
        $rental = $b['status'] === 'cancelled' ? 0.0 : min($held, booking_balance($b));
        if ($rental > 0) {
            insert_payment($bookingId, 'rental', $method, $rental, null, 'From the deposit', $userId, now());
            $used += $rental;
        }
        foreach (q('SELECT id, amount FROM booking_charges WHERE booking_id = ? AND waived = 0 AND paid_at IS NULL ORDER BY id FOR UPDATE', [$bookingId])->fetchAll() as $ch) {
            if ((float) $ch['amount'] <= round($held - $used, 2)) {
                q('UPDATE booking_charges SET paid_at = ?, paid_method = ?, paid_by = ? WHERE id = ?', [now(), $method, $userId, $ch['id']]);
                $used = round($used + (float) $ch['amount'], 2);
            }
        }
        if ($used <= 0) {
            throw new RuntimeException('The deposit does not cover what is owed. Record the payment, then return the deposit.');
        }
        insert_payment($bookingId, 'deposit_return', $method, -$used, null, 'Used for this booking', $userId, now());
        return $used;
    });
}

/** The newest rental payment (the one a correction changes), or null. */
function last_rental_payment(int $bookingId): ?array
{
    return q("SELECT * FROM payments WHERE booking_id = ? AND kind = 'rental' ORDER BY id DESC LIMIT 1", [$bookingId])->fetch() ?: null;
}
