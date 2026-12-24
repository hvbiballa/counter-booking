-- Counter Booking - database schema
-- Import once via cPanel > phpMyAdmin > (select database) > Import.
-- Compatible with MySQL 5.7+ / MariaDB 10.3+.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------
-- Users (admin + staff)
-- ---------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(100) NOT NULL,
    username      VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    totp_secret   VARCHAR(64)  NULL,                -- optional 2-step login (authenticator app)
    totp_enabled  TINYINT(1)   NOT NULL DEFAULT 0,
    session_version INT UNSIGNED NOT NULL DEFAULT 1,     -- raised to end the account's logins on all devices
    role          ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Customers
-- ---------------------------------------------------------------
CREATE TABLE customers (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name       VARCHAR(150) NOT NULL,
    id_type         ENUM('ic','passport') NOT NULL,
    id_number       VARCHAR(30)  NOT NULL,
    phone           VARCHAR(30)  NOT NULL,
    email           VARCHAR(150) NULL,               -- optional, for automatic emails
    emergency_name  VARCHAR(150) NULL,
    emergency_phone VARCHAR(30)  NULL,
    license_expiry  DATE         NOT NULL,
    faculty         VARCHAR(150) NULL,
    notes           TEXT NULL,                       -- free-text notes by staff/admin
    ic_file         VARCHAR(255) NULL,               -- copy of IC/passport
    license_file    VARCHAR(255) NULL,               -- copy of driving license
    docs_verified_at DATETIME NULL,                  -- staff checked the original IC and license
    docs_verified_by INT UNSIGNED NULL,
    account_phone       VARCHAR(20)  NULL,           -- online account: phone as digits, the login name
    password_hash       VARCHAR(255) NULL,
    account_created_at  DATETIME     NULL,
    last_login_at       DATETIME     NULL,
    password_changed_at DATETIME     NULL,
    reset_token_hash    CHAR(64)     NULL,           -- one-time link to set a new password
    reset_expires_at    DATETIME     NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customers_id_number (id_number),
    KEY idx_customers_name (full_name),
    KEY idx_customers_phone (phone),
    UNIQUE KEY uq_customers_account_phone (account_phone),
    KEY idx_customers_reset (reset_token_hash),
    CONSTRAINT fk_customers_created_by FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Cars
-- status = operational state only. Availability is calculated from bookings.
-- ---------------------------------------------------------------
CREATE TABLE price_groups (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name           VARCHAR(60)  NOT NULL,
    late_fee       DECIMAL(10,2) NOT NULL DEFAULT 9.00,  -- per full hour late
    extra_km_first INT UNSIGNED  NOT NULL DEFAULT 50,    -- first km over the allowance, charged at extra_km_rate1
    extra_km_rate1 DECIMAL(10,2) NOT NULL DEFAULT 0.60,
    extra_km_rate2 DECIMAL(10,2) NOT NULL DEFAULT 1.00,  -- every km after those
    extension_rate DECIMAL(10,2) NOT NULL DEFAULT 8.00,  -- per extra hour, when a rental is extended
    PRIMARY KEY (id),
    UNIQUE KEY uq_price_groups_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE locations (
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name     VARCHAR(100) NOT NULL,
    address  VARCHAR(255) NOT NULL DEFAULT '',
    maps_url VARCHAR(500) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    UNIQUE KEY uq_locations_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cars (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nickname         VARCHAR(50)  NOT NULL,
    plate_no         VARCHAR(20)  NOT NULL,
    model            VARCHAR(100) NOT NULL,
    year             SMALLINT UNSIGNED NOT NULL,
    photo            VARCHAR(255) NULL,
    starting_mileage INT UNSIGNED NOT NULL DEFAULT 0,
    current_mileage  INT UNSIGNED NOT NULL DEFAULT 0,
    status           ENUM('active','maintenance','retired') NOT NULL DEFAULT 'active',
    price_group_id   INT UNSIGNED NOT NULL DEFAULT 1,
    place            VARCHAR(255) NOT NULL DEFAULT '',     -- where the car is: a location's name or an address
    road_tax_expiry  DATE NULL,
    insurance_expiry DATE NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cars_plate_no (plate_no),
    KEY idx_cars_price_group (price_group_id),
    CONSTRAINT fk_cars_price_group FOREIGN KEY (price_group_id) REFERENCES price_groups (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Price tiers (same for all cars)
-- Price = cheapest combination of tiers covering AT LEAST the booked hours.
-- ---------------------------------------------------------------
CREATE TABLE price_tiers (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    group_id   INT UNSIGNED NOT NULL DEFAULT 1,
    hours      SMALLINT UNSIGNED NOT NULL,
    price      DECIMAL(10,2) NOT NULL,
    km_included INT UNSIGNED NOT NULL DEFAULT 0,         -- distance allowance included in this package (km)
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_price_tiers_hours (group_id, hours),
    CONSTRAINT fk_price_tiers_group FOREIGN KEY (group_id) REFERENCES price_groups (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Promotions (promo codes, chosen by staff)
-- max_uses / max_uses_per_customer: NULL = unlimited.
-- Uses are counted from bookings that are not cancelled.
-- ---------------------------------------------------------------
CREATE TABLE promotions (
    id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code                  VARCHAR(30)  NOT NULL,
    name                  VARCHAR(100) NOT NULL,
    type                  ENUM('percent','fixed') NOT NULL,
    value                 DECIMAL(10,2) NOT NULL,
    start_date            DATE NOT NULL,
    end_date              DATE NOT NULL,
    max_uses              INT UNSIGNED NULL,
    max_uses_per_customer INT UNSIGNED NULL,
    is_active             TINYINT(1) NOT NULL DEFAULT 1,
    created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_promotions_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Bookings
-- Whole hours only: return_at = pickup_at + duration_hours.
-- Prices are locked in when the booking is saved.
-- ---------------------------------------------------------------
CREATE TABLE bookings (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id     INT UNSIGNED NOT NULL,
    car_id          INT UNSIGNED NOT NULL,
    pickup_at       DATETIME NOT NULL,
    duration_hours  SMALLINT UNSIGNED NOT NULL,
    return_at       DATETIME NOT NULL,
    returned_at     DATETIME NULL,                   -- when the car actually came back (set at check-in)
    status          ENUM('confirmed','ongoing','completed','cancelled','no_show') NOT NULL DEFAULT 'confirmed',
    base_price      DECIMAL(10,2) NOT NULL,
    surcharge       DECIMAL(10,2) NOT NULL DEFAULT 0.00, -- weekday surcharge (Settings)
    price_breakdown VARCHAR(255)  NOT NULL,
    km_allowance    INT UNSIGNED  NULL,              -- distance allowed, locked when booked
    promotion_id    INT UNSIGNED NULL,
    discount        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    final_price     DECIMAL(10,2) NOT NULL,
    price_group_id  INT UNSIGNED NULL,               -- whose prices it was made with
    fee_rates       VARCHAR(255) NULL,               -- JSON: late, extra km and extension rates, locked when booked
    pickup_place    VARCHAR(255) NULL,
    return_place    VARCHAR(255) NULL,
    mileage_pickup  INT UNSIGNED NULL,
    mileage_return  INT UNSIGNED NULL,
    rating          TINYINT UNSIGNED NULL,           -- staff rating of the customer (1-5)
    comments        TEXT NULL,
    payment_status  ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
    paid_amount     DECIMAL(10,2) NOT NULL DEFAULT 0.00, -- totals of the payments rows (app/Services/payments.php)
    refunded_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    deposit_held    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    source          ENUM('counter','online') NOT NULL DEFAULT 'counter',
    ref_code        CHAR(8) NULL,                    -- reference shown to customers (made on first use)
    needs_review    TINYINT(1) NOT NULL DEFAULT 0,   -- online: staff must check the original documents at hand-over
    terms_version_id  INT UNSIGNED NULL,             -- terms accepted online
    terms_accepted_at DATETIME NULL,
    created_by      INT UNSIGNED NULL,               -- NULL for online bookings
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_bookings_car_time (car_id, pickup_at, return_at),
    KEY idx_bookings_customer (customer_id),
    KEY idx_bookings_status (status),
    KEY idx_bookings_promotion (promotion_id),
    UNIQUE KEY uq_bookings_ref_code (ref_code),
    CONSTRAINT fk_bookings_customer   FOREIGN KEY (customer_id)  REFERENCES customers (id),
    CONSTRAINT fk_bookings_car        FOREIGN KEY (car_id)       REFERENCES cars (id),
    CONSTRAINT fk_bookings_promotion  FOREIGN KEY (promotion_id) REFERENCES promotions (id),
    CONSTRAINT fk_bookings_created_by FOREIGN KEY (created_by)   REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Payments: one or several per booking, refunds and deposits. Money given back has a negative amount.
-- ---------------------------------------------------------------
CREATE TABLE payments (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id  INT UNSIGNED NOT NULL,
    kind        ENUM('rental','refund','charge_refund','deposit','deposit_return') NOT NULL DEFAULT 'rental',
    method      ENUM('cash','bank_transfer','duitnow') NOT NULL,
    amount      DECIMAL(10,2) NOT NULL,
    proof_file  VARCHAR(255) NULL,
    note        TEXT NULL,
    recorded_by INT UNSIGNED NOT NULL,
    paid_at     DATETIME NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payments_booking (booking_id, kind),
    KEY idx_payments_paid (paid_at),
    CONSTRAINT fk_payments_booking     FOREIGN KEY (booking_id)  REFERENCES bookings (id),
    CONSTRAINT fk_payments_recorded_by FOREIGN KEY (recorded_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Car maintenance (oil changes, tyre changes, other work). Admin only.
-- Reminders: next due = mileage + interval_km, and/or service_date + interval_months.
-- ---------------------------------------------------------------
CREATE TABLE car_maintenance (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    car_id          INT UNSIGNED NOT NULL,
    type            ENUM('oil','tyre','custom') NOT NULL,
    title           VARCHAR(100) NULL,               -- custom work only, e.g. "Brake pads"
    tyre_position   ENUM('both','front','rear') NULL, -- tyres only
    service_date    DATE NOT NULL,
    mileage         INT UNSIGNED NOT NULL,           -- odometer at the service
    interval_km     INT UNSIGNED NULL,               -- change / replace / repeat every N km
    interval_months TINYINT UNSIGNED NULL,           -- or every N months (oil: 6 by default)
    parts           TEXT NULL,                       -- spare parts used (free text)
    workshop        VARCHAR(150) NULL,
    cost            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    receipt_file    VARCHAR(255) NULL,
    notes           TEXT NULL,
    created_by      INT UNSIGNED NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_maint_car (car_id, type, service_date),
    KEY idx_maint_date (service_date),
    CONSTRAINT fk_maint_car        FOREIGN KEY (car_id)     REFERENCES cars (id),
    CONSTRAINT fk_maint_created_by FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Terms of use versions (every saved version is kept)
-- ---------------------------------------------------------------
CREATE TABLE terms_versions (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sections    MEDIUMTEXT   NOT NULL,              -- JSON: [{"title": "...", "body": "..."}]
    prices      TEXT         NOT NULL,              -- JSON snapshot of price tiers at that time
    change_type ENUM('initial','content','prices','restore') NOT NULL,
    note        VARCHAR(255) NOT NULL,
    created_by  INT UNSIGNED NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_terms_created (created_at),
    CONSTRAINT fk_terms_created_by FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- ---------------------------------------------------------------
-- Booking issue tags (Late pickup, Late return, Dirty car, ...), marked by staff
-- ---------------------------------------------------------------
CREATE TABLE booking_tags (
    booking_id  INT UNSIGNED NOT NULL,
    tag         VARCHAR(30)  NOT NULL,              -- key from includes/tags.php, e.g. late_return
    created_by  INT UNSIGNED NOT NULL,
    created_at  DATETIME     NOT NULL,
    PRIMARY KEY (booking_id, tag),
    KEY idx_booking_tags_tag (tag),
    CONSTRAINT fk_booking_tags_booking FOREIGN KEY (booking_id) REFERENCES bookings (id),
    CONSTRAINT fk_booking_tags_user    FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- v1.7: settings, online booking, extra charges, photos, car costs, cash close, messages
-- ---------------------------------------------------------------
-- Settings changed by the admin on the Settings page (key -> value).
CREATE TABLE settings (
    name        VARCHAR(60)  NOT NULL,
    value       TEXT         NULL,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Online booking requests from the public booking page.
CREATE TABLE booking_requests (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    token            CHAR(32)     NOT NULL,              -- secret link for the customer's status page
    status           ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
    customer_id      INT UNSIGNED NULL,                  -- set when matched or created
    full_name        VARCHAR(150) NOT NULL,
    id_type          ENUM('ic','passport') NOT NULL,
    id_number        VARCHAR(30)  NOT NULL,
    phone            VARCHAR(30)  NOT NULL,
    email            VARCHAR(150) NULL,
    license_expiry   DATE         NOT NULL,
    faculty          VARCHAR(150) NULL,
    emergency_name   VARCHAR(150) NULL,
    emergency_phone  VARCHAR(30)  NULL,
    ic_file          VARCHAR(255) NULL,
    license_file     VARCHAR(255) NULL,
    car_id           INT UNSIGNED NOT NULL,
    pickup_at        DATETIME     NOT NULL,
    duration_hours   SMALLINT UNSIGNED NOT NULL,
    return_at        DATETIME     NOT NULL,
    pickup_place     VARCHAR(255) NULL,
    return_place     VARCHAR(255) NULL,
    promo_code       VARCHAR(30)  NULL,
    quoted_price     DECIMAL(10,2) NOT NULL,
    pay_method       ENUM('qr','counter') NOT NULL,
    via_account      TINYINT(1)   NOT NULL DEFAULT 0,       -- booked while logged in to a customer account
    proof_file       VARCHAR(255) NULL,
    proof_at         DATETIME     NULL,
    review_notes     VARCHAR(255) NULL,                  -- why staff should look closely
    reject_reason    VARCHAR(255) NULL,
    booking_id       INT UNSIGNED NULL,
    terms_version_id INT UNSIGNED NULL,
    terms_accepted_at DATETIME    NOT NULL,
    ip               VARCHAR(45)  NULL,
    handled_by       INT UNSIGNED NULL,
    handled_at       DATETIME     NULL,
    created_at       DATETIME     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_requests_token (token),
    KEY idx_requests_status (status, created_at),
    KEY idx_requests_ip (ip, created_at),
    CONSTRAINT fk_requests_car      FOREIGN KEY (car_id)      REFERENCES cars (id),
    CONSTRAINT fk_requests_customer FOREIGN KEY (customer_id) REFERENCES customers (id),
    CONSTRAINT fk_requests_booking  FOREIGN KEY (booking_id)  REFERENCES bookings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Extra charges on a booking (late return, extra km, fuel, damage, saman, ...).
CREATE TABLE booking_charges (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id   INT UNSIGNED NOT NULL,
    type         ENUM('late','extra_km','fuel','damage','fine','cleaning','extension','other') NOT NULL,
    description  VARCHAR(255) NOT NULL,
    amount       DECIMAL(10,2) NOT NULL,
    auto         TINYINT(1)   NOT NULL DEFAULT 0,       -- calculated by the system
    waived       TINYINT(1)   NOT NULL DEFAULT 0,
    waive_reason VARCHAR(255) NULL,
    paid_at      DATETIME     NULL,
    paid_method  ENUM('cash','bank_transfer','duitnow') NULL,
    proof_file   VARCHAR(255) NULL,
    paid_by      INT UNSIGNED NULL,                    -- staff who recorded the payment
    created_by   INT UNSIGNED NULL,
    created_at   DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_charges_booking (booking_id),
    KEY idx_charges_paid (paid_at),
    CONSTRAINT fk_charges_booking FOREIGN KEY (booking_id) REFERENCES bookings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Car condition photos taken at hand-over and return.
CREATE TABLE booking_photos (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id  INT UNSIGNED NOT NULL,
    stage       ENUM('pickup','return') NOT NULL,
    file        VARCHAR(255) NOT NULL,
    created_by  INT UNSIGNED NULL,
    created_at  DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_photos_booking (booking_id, stage),
    CONSTRAINT fk_photos_booking FOREIGN KEY (booking_id) REFERENCES bookings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Car running costs other than maintenance (insurance, road tax, loan, parking, ...).
CREATE TABLE car_expenses (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    car_id       INT UNSIGNED NOT NULL,
    category     ENUM('insurance','road_tax','loan','parking','fuel','cleaning','other') NOT NULL,
    amount       DECIMAL(10,2) NOT NULL,
    expense_date DATE         NOT NULL,
    note         VARCHAR(255) NULL,
    receipt_file VARCHAR(255) NULL,
    created_by   INT UNSIGNED NOT NULL,
    created_at   DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_expenses_car (car_id, expense_date),
    CONSTRAINT fk_expenses_car FOREIGN KEY (car_id) REFERENCES cars (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Daily cash close: cash counted in the drawer vs cash recorded in the system.
CREATE TABLE cash_closes (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    close_date  DATE          NOT NULL,
    expected    DECIMAL(10,2) NOT NULL,
    counted     DECIMAL(10,2) NOT NULL,
    note        VARCHAR(255)  NULL,
    closed_by   INT UNSIGNED  NOT NULL,
    created_at  DATETIME      NOT NULL,
    PRIMARY KEY (id),
    KEY idx_cash_date (close_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages sent by the system (emails to customers, Telegram alerts). Stops duplicates.
CREATE TABLE notifications (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    channel     ENUM('email','telegram') NOT NULL,
    type        VARCHAR(40)  NOT NULL,
    ref_key     VARCHAR(80)  NOT NULL,               -- e.g. booking id; with type, sent once only
    recipient   VARCHAR(150) NOT NULL,
    subject     VARCHAR(200) NULL,
    status      ENUM('sent','failed') NOT NULL,
    tries       TINYINT UNSIGNED NOT NULL DEFAULT 1,  -- failed messages are retried up to 3 times
    error       VARCHAR(255) NULL,
    created_at  DATETIME     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_notify_once (channel, type, ref_key, recipient),
    KEY idx_notify_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Customers asking for more time on a rental (from their account). Staff approve or decline.
CREATE TABLE booking_extensions (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id    INT UNSIGNED NOT NULL,
    customer_id   INT UNSIGNED NOT NULL,
    extra_hours   SMALLINT UNSIGNED NOT NULL,
    old_return_at DATETIME     NOT NULL,
    new_return_at DATETIME     NOT NULL,
    extra_price   DECIMAL(10,2) NOT NULL,                  -- quoted when asked; recalculated on approval
    note          VARCHAR(255) NULL,                       -- from the customer
    status        ENUM('pending','approved','declined','cancelled') NOT NULL DEFAULT 'pending',
    reason        VARCHAR(255) NULL,                       -- why staff declined
    handled_by    INT UNSIGNED NULL,
    handled_at    DATETIME     NULL,
    created_at    DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_ext_booking (booking_id),
    KEY idx_ext_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Activity log (who did what, and when)
-- ---------------------------------------------------------------
CREATE TABLE activity_log (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NULL,                  -- NULL for failed logins of unknown users
    username    VARCHAR(50)  NULL,                  -- as typed, for login attempts
    action      VARCHAR(40)  NOT NULL,              -- e.g. booking.create, payment.record
    entity_type VARCHAR(30)  NULL,                  -- booking, customer, car, ...
    entity_id   INT UNSIGNED NULL,
    summary     VARCHAR(255) NOT NULL,
    ip          VARCHAR(45)  NULL,
    created_at  DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_activity_user (user_id, created_at),
    KEY idx_activity_created (created_at),
    KEY idx_activity_action (action),
    KEY idx_activity_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------
-- Seed: current price list (editable later by admin)
-- ---------------------------------------------------------------
INSERT INTO price_groups (id, name) VALUES (1, 'Standard');
INSERT INTO price_tiers (hours, price, km_included) VALUES
    (1,  8.00,  40),
    (6,  40.00, 180),
    (10, 60.00, 250),
    (12, 70.00, 300),
    (24, 90.00, 360);
