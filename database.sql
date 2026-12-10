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

-- Temporary seed password for both users is "password" (bcrypt hash); change it before live Hostinger use.
INSERT INTO users (id, username, password_hash, role, display_name) VALUES
(1, 'andri', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'admin', 'Andri'),
(2, 'ovan', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'partner', 'Ovan');

INSERT INTO vehicles (id, title, plate_or_notes, purchase_date, sold_date, status, andri_split, ovan_split, photo_path) VALUES
(1, 'Agya GR Sport 2022 (1.2 G A/T)', 'Hitam A1486RT', '2025-03-02', '2025-04-21', 'sold', 50.00, 50.00, NULL),
(2, 'Sigra 2016', '', '2025-04-21', '2025-05-18', 'sold', 50.00, 50.00, NULL),
(3, 'Grandmax 2014', '', '2025-06-09', '2025-06-20', 'sold', 50.00, 50.00, NULL),
(4, 'Calya Automatic 2017', '', '2025-05-21', '2025-08-04', 'sold', 50.00, 50.00, NULL),
(5, 'Toyota Avanza 2009 E Manual', '', '2025-05-27', '2025-08-04', 'sold', 25.00, 75.00, NULL),
(6, 'Toyota Avanza 2012', '', '2025-08-04', '2025-08-04', 'sold', 50.00, 50.00, NULL),
(7, 'Grandmax Mini 2015', '', '2025-08-04', '2025-09-25', 'sold', 50.00, 50.00, NULL),
(8, 'Toyota Avanza 2013 Silver', '', '2025-08-04', '2025-11-23', 'sold', 50.00, 50.00, NULL),
(9, 'Sigra 2019 R Manual Red', '', '2025-10-06', '2026-01-10', 'sold', 50.00, 50.00, NULL),
(10, 'Mobilio 2014 E MT', '', '2025-12-13', '2026-01-10', 'sold', 50.00, 50.00, NULL),
(11, 'Daihatu Sigra R 2021 Abu-Abu', '', '2026-02-21', '2026-03-18', 'sold', 50.00, 50.00, NULL),
(12, 'Toyota Avanza G MT 2017 Putih', '', '2026-02-26', '2026-04-01', 'sold', 50.00, 50.00, NULL),
(13, 'Daihatsu Luxio Manual 2013 Putih', '', '2026-02-21', '2026-04-05', 'sold', 50.00, 50.00, NULL),
(14, 'Toyota Avanza 2015 G Luxury Abu2', '', '2026-04-10', '2026-06-09', 'sold', 50.00, 50.00, NULL),
(15, 'Grandmax Putih', '', '2026-10-13', NULL, 'unsold', 50.00, 50.00, NULL),
(16, 'Brio Hitam 2015', '', '2026-10-13', NULL, 'unsold', 50.00, 50.00, NULL),
(17, 'Xenia R 2017', '', '2026-10-13', NULL, 'unsold', 50.00, 50.00, NULL);

-- The workbook has no date for the Sigra 2016 sale; keep its prior estimated date.
INSERT INTO transactions (vehicle_id, tx_type, paid_by, amount, description, created_by, created_at) VALUES
(NULL, 'capital_in', 'andri', 118000000, 'Penyuntikan Modal Andri', 1, '2025-03-02 12:00:00'),
(1, 'car_purchase', 'andri', 115000000, 'Pembelian Mobil Agya GR Sport 2022 (1.2 G A/T) Hitam A1486RT', 1, '2025-03-02 12:00:00'),
(1, 'car_expense', 'andri', 3000000, 'Perbaikan Mobil Agya GR Sport 2022 (Cat, Poles dan Salon)', 1, '2025-03-02 12:00:00'),
(1, 'car_expense', 'ovan', 1000000, 'Perbaikan Mobil Agya GR Sport 2022 (Service)', 1, '2025-03-02 12:00:00'),
(1, 'car_expense', 'ovan', 2000000, 'Biaya Mediator', 1, '2025-04-21 12:00:00'),
(1, 'car_sale', 'pool', 130000000, 'Penjualan Mobil Agya GR Sport 2022', 1, '2025-04-21 12:00:00'),
(NULL, 'capital_out', 'andri', 20000000, 'Penarikan Modal Andri', 1, '2025-04-21 12:00:00'),
(2, 'car_purchase', 'andri', 88000000, 'Pembelian Mobil Sigra 2016', 1, '2025-04-21 12:00:00'),
(2, 'car_expense', 'andri', 2500000, 'Perbaikan Mobil Sigra 2016 (Cat dan Service)', 1, '2025-04-21 12:00:00'),
(2, 'car_expense', 'andri', 650000, 'Penggantian Aki Mobil', 1, '2025-05-21 12:00:00'),
(2, 'car_expense', 'andri', 200000, 'Penggantian Kaca Film', 1, '2025-05-21 12:00:00'),
(2, 'car_sale', 'pool', 100000000, 'Penjualan Mobil Sigra 2016', 1, '2025-05-18 12:00:00'),
(4, 'car_purchase', 'andri', 89000000, 'Pembelian Mobil Calya Automatic 2017', 1, '2025-05-21 12:00:00'),
(4, 'car_expense', 'andri', 2050000, 'Perbaikan Mobil Calya Automatic 2017 (Service)', 1, '2025-05-21 12:00:00'),
(4, 'car_expense', 'andri', 2500000, 'Perbaikan Mobil Calya Automatic 2017 (Cat)', 1, '2025-05-21 12:00:00'),
(5, 'car_purchase', 'andri', 13275000, 'Pembelian Toyota Avanza 2009 E Manual', 1, '2025-05-27 12:00:00'),
(5, 'car_purchase', 'ovan', 48725000, 'Pembelian Toyota Avanza 2009 E Manual', 1, '2025-05-27 12:00:00'),
(5, 'car_expense', 'ovan', 2500000, 'Perbaikan Toyota Avanza 2009 E Manual (Cat dan Service)', 1, '2025-05-27 12:00:00'),
(NULL, 'capital_in', 'andri', 40000000, 'Peyuntikan Modal Andri', 1, '2025-06-08 12:00:00'),
(3, 'car_purchase', 'andri', 72000000, 'Pembelian Mobil Grandmax 2014', 1, '2025-06-09 12:00:00'),
(3, 'car_expense', 'andri', 1000000, 'Perbaikan Mobil Grandmax 2014', 1, '2025-06-09 12:00:00'),
(3, 'car_expense', 'ovan', 300000, 'Perbaikan Mobil Grandmax 2014', 1, '2025-06-09 12:00:00'),
(NULL, 'capital_in', 'andri', 33000000, 'Peyuntikan Modal Andri', 1, '2025-06-13 12:00:00'),
(3, 'car_sale', 'pool', 81500000, 'Penjualan Mobil GrandMax 2014', 1, '2025-06-20 12:00:00'),
(4, 'car_sale', 'pool', 102000000, 'Penjualan Mobil Calya Automatic 2017', 1, '2025-08-04 12:00:00'),
(5, 'car_sale', 'pool', 66500000, 'Penjualan Mobil Toyota Avanza 2009 E Manual', 1, '2025-08-04 12:00:00'),
(6, 'car_purchase', 'andri', 95000000, 'Pembelian Mobil Toyota Avanza 2012', 1, '2025-08-04 12:00:00'),
(6, 'car_expense', 'andri', 500000, 'Perbaikan Mobil Toyota Avanza 2012 (Salon)', 1, '2025-08-04 12:00:00'),
(6, 'car_sale', 'pool', 102000000, 'Penjualan Mobil Toyota Avanza 2012', 1, '2025-08-04 12:00:00'),
(7, 'car_purchase', 'andri', 67000000, 'Pembelian Mobil Grandmax Mini 2015', 1, '2025-08-04 12:00:00'),
(7, 'car_expense', 'andri', 11100000, 'Perbaikan Mobil Grandmax Mini 2015 (Cat+Mutasi+Services+Aksesoris)', 1, '2025-09-25 12:00:00'),
(7, 'car_sale', 'pool', 85000000, 'Penjualan Mobil Grandmax Mini 2015', 1, '2025-09-25 12:00:00'),
(8, 'car_purchase', 'andri', 93500000, 'Pembelian Mobil Toyota Avanza 2013 Silver', 1, '2025-08-04 12:00:00'),
(8, 'car_expense', 'andri', 5100000, 'Perbaikan Mobil Toyota Avanza 2013 (Cat+Salon+Bengkel)', 1, '2025-08-04 12:00:00'),
(8, 'car_sale', 'pool', 104000000, 'Penjualan Mobil Toyota Avanza 2013 Silver', 1, '2025-11-23 12:00:00'),
(9, 'car_purchase', 'andri', 93000000, 'Pembelian Mobil Sigra 2019 R Manual Red', 1, '2025-10-06 12:00:00'),
(9, 'car_expense', 'andri', 700000, 'Perbaikan Mobil Sigra 2019 R Manual (Cat dan Bengkel)', 1, '2025-10-06 12:00:00'),
(9, 'car_sale', 'pool', 102000000, 'Penjualan Mobil Sigra 2019 R Manual Red', 1, '2026-01-10 12:00:00'),
(10, 'car_purchase', 'andri', 94000000, 'Pembelian Mobil Mobilio 2014 E MT', 1, '2025-12-13 12:00:00'),
(10, 'car_expense', 'andri', 2200000, 'Perbaikan Mobil Mobilio 2014 E MT (Cat+Salon+Bengkel)', 1, '2026-01-10 12:00:00'),
(10, 'car_sale', 'pool', 107000000, 'Penjualan Mobil Mobilio 2014 E MT', 1, '2026-01-10 12:00:00'),
(13, 'car_purchase', 'andri', 92500000, 'Pembelian Mobil Daihatsu Luxio Manual 2013 Putih', 1, '2026-02-21 12:00:00'),
(11, 'car_purchase', 'andri', 103000000, 'Pembelian Mobil Daihatu Sigra R 2021 Abu-Abu', 1, '2026-02-21 12:00:00'),
(NULL, 'capital_in', 'andri', 51500000, 'Peyuntikan Modal Andri', 1, '2026-02-26 12:00:00'),
(12, 'car_purchase', 'andri', 63600000, 'Pembelian Mobil Toyota Avanza G MT 2017 Putih', 1, '2026-02-26 12:00:00'),
(12, 'car_purchase', 'ovan', 57900000, 'Pembelian Mobil Toyota Avanza G MT 2017 Putih', 1, '2026-02-26 12:00:00'),
(13, 'car_expense', 'ovan', 5000000, 'Perbaikan Mobil Daihatsu Luxio Manual 2013 Putih (Cat+Salon+Bengkel)', 1, '2026-02-26 12:00:00'),
(11, 'car_expense', 'ovan', 1000000, 'Perbaikan Mobil Daihatus Sigra R 2021 Abu-Abu (Cat+Salon+Bengkel)', 1, '2026-02-26 12:00:00'),
(12, 'car_expense', 'ovan', 600000, 'Perbaikan Mobil Toyota Avanza G MT 2017 (Cat+Salon+Bengke+Pajakl)', 1, '2026-02-26 12:00:00'),
(11, 'car_sale', 'pool', 110000000, 'Penjualan Mobil Daihatu Sigra R 2021 Abu-Abu', 1, '2026-03-18 12:00:00'),
(12, 'car_sale', 'pool', 134000000, 'Penjualan Mobil Toyota Avanza G MT 2017 Putih', 1, '2026-04-01 12:00:00'),
(13, 'car_sale', 'pool', 107000000, 'Penjualan Mobil  Daihatsu Luxio Manual 2013 Putih', 1, '2026-04-05 12:00:00'),
(NULL, 'capital_out', 'andri', 27000000, 'Penarikan Modal Andri', 1, '2026-04-07 12:00:00'),
(14, 'car_purchase', 'andri', 108300000, 'Pembelian Mobil Toyota Avanza 2015 G Luxury Abu2', 1, '2026-04-10 12:00:00'),
(14, 'car_expense', 'andri', 2950000, 'Perbaikan Mobil Toyota Avanza 2015 G Luxury Abu2 (Cat+Salon+Bengkel)', 1, '2026-04-10 12:00:00'),
(14, 'car_sale', 'pool', 118000000, 'Penjualan Mobil Toyota Avanza 2015 G Luxury Abu2', 1, '2026-06-09 12:00:00'),
(NULL, 'capital_out', 'andri', 7000000, 'Penarikan Modal Andri', 1, '2026-07-18 12:00:00'),
(NULL, 'capital_in', 'andri', 33000000, 'Peyuntikan Modal Andri', 1, '2026-08-12 12:00:00'),
(15, 'car_purchase', 'andri', 66000000, 'Pembelian Mobil Grandmax Putih', 1, '2026-10-13 12:00:00'),
(15, 'car_expense', 'andri', 14720000, 'Perbaikan Mobil Grandmax Putih (Bengkel+Cat+Komponen+AC+Balik Nama)', 1, '2026-10-13 12:00:00'),
(16, 'car_purchase', 'andri', 71500000, 'Pembelian Mobil Brio Hitam 2015', 1, '2026-10-13 12:00:00'),
(16, 'car_expense', 'andri', 14000000, 'Perbaikan Mobil Brio Hitam 2015 (Bengkel+Pajak)', 1, '2026-10-13 12:00:00'),
(17, 'car_purchase', 'andri', 108955000, 'Pembelian Mobil Xenia R 2017', 1, '2026-10-13 12:00:00'),
(17, 'car_purchase', 'ovan', 13045000, 'Pembelian Mobil Xenia R 2017', 1, '2026-10-13 12:00:00'),
(17, 'car_expense', 'ovan', 2900000, 'Perbaikan Mobil Xenia R 2017 (Bengkel+Cat)', 1, '2026-10-13 12:00:00');
