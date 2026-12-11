-- Existing databases: back up first, then run this once instead of re-importing this reset/seed script:
-- ALTER TABLE vehicles ADD COLUMN photo_path VARCHAR(255) NULL DEFAULT NULL AFTER ovan_split;
-- ALTER TABLE vehicles
--     ADD COLUMN vehicle_year SMALLINT UNSIGNED NULL DEFAULT NULL AFTER title,
--     ADD COLUMN model VARCHAR(120) NOT NULL DEFAULT '' AFTER vehicle_year,
--     ADD COLUMN plate_no VARCHAR(40) NOT NULL DEFAULT '' AFTER plate_or_notes,
--     ADD COLUMN color VARCHAR(60) NOT NULL DEFAULT '' AFTER plate_no,
--     ADD COLUMN no_rangka VARCHAR(100) NOT NULL DEFAULT '' AFTER color,
--     ADD COLUMN no_mesin VARCHAR(100) NOT NULL DEFAULT '' AFTER no_rangka,
--     ADD COLUMN pajak_status VARCHAR(60) NOT NULL DEFAULT '' AFTER no_mesin,
--     ADD COLUMN stnk_status VARCHAR(60) NOT NULL DEFAULT '' AFTER pajak_status,
--     ADD COLUMN bpkb_status VARCHAR(60) NOT NULL DEFAULT '' AFTER stnk_status;
-- ALTER TABLE transactions ADD COLUMN cost_category VARCHAR(32) NOT NULL DEFAULT 'other' AFTER tx_type;
-- UPDATE transactions SET cost_category = 'purchase' WHERE tx_type = 'car_purchase';
-- ALTER TABLE users
--     ADD COLUMN avatar_path VARCHAR(255) NULL DEFAULT NULL AFTER display_name,
--     ADD COLUMN bank_name VARCHAR(100) NOT NULL DEFAULT '' AFTER avatar_path,
--     ADD COLUMN bank_account_number VARCHAR(100) NOT NULL DEFAULT '' AFTER bank_name,
--     ADD COLUMN bank_account_holder VARCHAR(120) NOT NULL DEFAULT '' AFTER bank_account_number;
-- Hostinger / existing database: back up first, select the target DB in phpMyAdmin,
-- then omit these CREATE DATABASE / USE statements if phpMyAdmin already selected it.
-- The following DROP TABLE statements replace the ledger tables and their data.
CREATE DATABASE IF NOT EXISTS car_flip_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE car_flip_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS vehicles;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'partner') NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    avatar_path VARCHAR(255) NULL DEFAULT NULL,
    bank_name VARCHAR(100) NOT NULL DEFAULT '',
    bank_account_number VARCHAR(100) NOT NULL DEFAULT '',
    bank_account_holder VARCHAR(120) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    vehicle_year SMALLINT UNSIGNED NULL DEFAULT NULL,
    model VARCHAR(120) NOT NULL DEFAULT '',
    plate_or_notes VARCHAR(180) NOT NULL DEFAULT '',
    plate_no VARCHAR(40) NOT NULL DEFAULT '',
    color VARCHAR(60) NOT NULL DEFAULT '',
    no_rangka VARCHAR(100) NOT NULL DEFAULT '',
    no_mesin VARCHAR(100) NOT NULL DEFAULT '',
    pajak_status VARCHAR(60) NOT NULL DEFAULT '',
    stnk_status VARCHAR(60) NOT NULL DEFAULT '',
    bpkb_status VARCHAR(60) NOT NULL DEFAULT '',
    purchase_date DATE DEFAULT NULL,
    sold_date DATE DEFAULT NULL,
    status ENUM('unsold', 'sold') NOT NULL DEFAULT 'unsold',
    andri_split DECIMAL(5,2) NOT NULL DEFAULT 50.00,
    ovan_split DECIMAL(5,2) NOT NULL DEFAULT 50.00,
    photo_path VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_vehicle_split CHECK (andri_split >= 0 AND andri_split <= 100 AND ovan_split >= 0 AND ovan_split <= 100 AND andri_split + ovan_split = 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    vehicle_id BIGINT UNSIGNED DEFAULT NULL,
    tx_type ENUM('car_purchase', 'car_expense', 'car_sale', 'capital_in', 'capital_out') NOT NULL,
    cost_category VARCHAR(32) NOT NULL DEFAULT 'other',
    paid_by ENUM('andri', 'ovan', 'pool') NOT NULL,
    amount BIGINT UNSIGNED NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    created_by BIGINT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transaction_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transaction_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_transaction_vehicle_type (vehicle_id, tx_type),
    INDEX idx_transaction_created_at (created_at),
    INDEX idx_transaction_type (tx_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
