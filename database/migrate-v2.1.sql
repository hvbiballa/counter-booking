-- Counter Booking v2.1: price groups (different prices per car) and pickup / drop-off locations.
-- Run once, after migrate-v2.0.sql. Make a backup first (Settings > Backups and tasks).
-- New installs don't need this file (schema.sql is enough).

-- Each group has its own packages (price_tiers) and fees. Group 1 is the standard one; every car starts in it.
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
INSERT INTO price_groups (id, name, extension_rate)
    VALUES (1, 'Standard', COALESCE((SELECT ROUND(price / hours, 2) FROM price_tiers ORDER BY hours LIMIT 1), 8.00));

ALTER TABLE price_tiers
    ADD COLUMN group_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    DROP INDEX uq_price_tiers_hours,
    ADD UNIQUE KEY uq_price_tiers_hours (group_id, hours),
    ADD CONSTRAINT fk_price_tiers_group FOREIGN KEY (group_id) REFERENCES price_groups (id);

ALTER TABLE cars
    ADD COLUMN price_group_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER status,
    ADD COLUMN place VARCHAR(255) NOT NULL DEFAULT '' AFTER price_group_id,
    ADD KEY idx_cars_price_group (price_group_id),
    ADD CONSTRAINT fk_cars_price_group FOREIGN KEY (price_group_id) REFERENCES price_groups (id);

-- A booking keeps the prices and fees it was made with.
ALTER TABLE bookings
    ADD COLUMN price_group_id INT UNSIGNED NULL AFTER final_price,
    ADD COLUMN fee_rates VARCHAR(255) NULL AFTER price_group_id,
    ADD COLUMN pickup_place VARCHAR(255) NULL AFTER fee_rates,
    ADD COLUMN return_place VARCHAR(255) NULL AFTER pickup_place;
UPDATE bookings SET price_group_id = 1, updated_at = updated_at,
    fee_rates = (SELECT CONCAT('{"late":"9.00","first":50,"rate1":"0.60","rate2":"1.00","ext":"', extension_rate, '"}') FROM price_groups WHERE id = 1);

ALTER TABLE booking_requests
    ADD COLUMN pickup_place VARCHAR(255) NULL AFTER return_at,
    ADD COLUMN return_place VARCHAR(255) NULL AFTER pickup_place;

-- Places to pick up and return cars. Bookings and cars store the name (or a typed address).
CREATE TABLE locations (
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name     VARCHAR(100) NOT NULL,
    address  VARCHAR(255) NOT NULL DEFAULT '',
    maps_url VARCHAR(500) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    UNIQUE KEY uq_locations_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
