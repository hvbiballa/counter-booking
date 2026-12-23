-- Counter Booking v2.0: split payments, refunds, security deposits, staff-approved accounts, staff session control.
-- Run once, after migrate-v1.9.sql. Make a backup first (Settings > Backups and tasks).
-- New installs don't need this file (schema.sql is enough).

-- Several payments per booking. Refunds and returned deposits are rows with a negative amount.
ALTER TABLE payments
    ADD COLUMN kind ENUM('rental','refund','charge_refund','deposit','deposit_return') NOT NULL DEFAULT 'rental' AFTER booking_id,
    ADD KEY idx_payments_booking (booking_id, kind),
    ADD KEY idx_payments_paid (paid_at);
ALTER TABLE payments DROP INDEX uq_payments_booking;

-- Running totals, kept up to date by app/Services/payments.php.
ALTER TABLE bookings
    ADD COLUMN paid_amount     DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER payment_status,
    ADD COLUMN refunded_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER paid_amount,
    ADD COLUMN deposit_held    DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER refunded_amount;
UPDATE bookings b JOIN (SELECT booking_id, SUM(amount) AS total FROM payments GROUP BY booking_id) p ON p.booking_id = b.id
   SET b.paid_amount = p.total, b.updated_at = b.updated_at;

-- A password change ends the account's other logins.
ALTER TABLE users ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER totp_enabled;

-- Returning customers ask for an online account; staff confirm it is really them.
CREATE TABLE account_claims (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id INT UNSIGNED NOT NULL,
    status      ENUM('pending','approved','declined') NOT NULL DEFAULT 'pending',
    ip          VARCHAR(45)  NULL,
    handled_by  INT UNSIGNED NULL,
    handled_at  DATETIME     NULL,
    created_at  DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_claims_status (status, created_at),
    KEY idx_claims_customer (customer_id),
    CONSTRAINT fk_claims_customer FOREIGN KEY (customer_id) REFERENCES customers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
