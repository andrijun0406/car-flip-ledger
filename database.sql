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
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    plate_or_notes VARCHAR(180) NOT NULL DEFAULT '',
    purchase_date DATE DEFAULT NULL,
    sold_date DATE DEFAULT NULL,
    status ENUM('unsold', 'sold') NOT NULL DEFAULT 'unsold',
    andri_split DECIMAL(5,2) NOT NULL DEFAULT 50.00,
    ovan_split DECIMAL(5,2) NOT NULL DEFAULT 50.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_vehicle_split CHECK (andri_split >= 0 AND andri_split <= 100 AND ovan_split >= 0 AND ovan_split <= 100 AND andri_split + ovan_split = 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    vehicle_id BIGINT UNSIGNED DEFAULT NULL,
    tx_type ENUM('car_purchase', 'car_expense', 'car_sale', 'capital_in', 'capital_out') NOT NULL,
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

INSERT INTO vehicles (id, title, plate_or_notes, purchase_date, sold_date, status, andri_split, ovan_split) VALUES
(1, 'Agya GR Sport 2022 (1.2 G A/T)', 'Hitam A1486RT', '2025-03-02', '2025-04-21', 'sold', 50.00, 50.00),
(2, 'Sigra 2016', '', '2025-04-22', '2025-05-18', 'sold', 50.00, 50.00),
(3, 'Grandmax 2014', '', '2025-05-19', '2025-06-20', 'sold', 50.00, 50.00),
(4, 'Calya Automatic 2017', '', '2025-06-21', '2025-08-04', 'sold', 50.00, 50.00),
(5, 'Toyota Avanza 2009 E Manual', '', '2025-06-21', '2025-08-04', 'sold', 25.00, 75.00),
(6, 'Toyota Avanza 2012', '', '2025-07-01', '2025-08-04', 'sold', 50.00, 50.00),
(7, 'Grandmax Mini 2015', '', '2025-08-05', '2025-09-25', 'sold', 50.00, 50.00),
(8, 'Toyota Avanza 2013 Silver', '', '2025-09-26', '2025-11-23', 'sold', 50.00, 50.00),
(9, 'Sigra 2019 R Manual Red', '', '2025-11-24', '2026-01-10', 'sold', 50.00, 50.00),
(10, 'Mobilio 2014 E MT', '', '2025-11-24', '2026-01-10', 'sold', 50.00, 50.00),
(11, 'Daihatsu Sigra R 2021 Abu-Abu', '', '2026-01-11', '2026-03-18', 'sold', 50.00, 50.00),
(12, 'Toyota Avanza G MT 2017 Putih', '', '2026-01-11', '2026-04-01', 'sold', 50.00, 50.00),
(13, 'Daihatsu Luxio Manual 2013 Putih', '', '2026-01-11', '2026-04-05', 'sold', 50.00, 50.00),
(14, 'Toyota Avanza 2015 G Luxury Abu2', '', '2026-04-06', '2026-06-09', 'sold', 50.00, 50.00),
(15, 'Grandmax Putih', '', '2026-06-10', NULL, 'unsold', 50.00, 50.00),
(16, 'Brio Hitam 2015', '', '2026-06-10', NULL, 'unsold', 50.00, 50.00),
(17, 'Xenia R 2017', '', '2026-06-10', NULL, 'unsold', 50.00, 50.00);

INSERT INTO transactions (id, vehicle_id, tx_type, paid_by, amount, description, created_by, created_at) VALUES
(1, NULL, 'capital_in', 'andri', 118000000, 'Modal masuk', 1, '2025-03-02 09:00:00'),
(2, 1, 'car_purchase', 'andri', 115000000, 'Pembelian mobil', 1, '2025-03-02 10:00:00'),
(3, 1, 'car_expense', 'andri', 3000000, 'Cat / salon', 1, '2025-03-05 10:00:00'),
(4, 1, 'car_expense', 'ovan', 1000000, 'Servis', 1, '2025-03-08 10:00:00'),
(5, 1, 'car_expense', 'ovan', 2000000, 'Mediator', 1, '2025-03-10 10:00:00'),
(6, 1, 'car_sale', 'pool', 130000000, 'Penjualan mobil', 1, '2025-04-21 10:00:00'),
(7, NULL, 'capital_out', 'andri', 20000000, 'Modal keluar', 1, '2025-04-21 11:00:00'),
(8, 2, 'car_purchase', 'andri', 88000000, 'Pembelian mobil', 1, '2025-04-22 10:00:00'),
(9, 2, 'car_expense', 'andri', 3350000, 'Perbaikan', 1, '2025-04-25 10:00:00'),
(10, 2, 'car_sale', 'pool', 100000000, 'Penjualan mobil', 1, '2025-05-18 10:00:00'),
(11, NULL, 'capital_in', 'andri', 40000000, 'Modal masuk', 1, '2025-06-08 09:00:00'),
(12, NULL, 'capital_in', 'andri', 33000000, 'Modal masuk', 1, '2025-06-13 09:00:00'),
(13, 3, 'car_purchase', 'andri', 72000000, 'Pembelian mobil', 1, '2025-05-19 10:00:00'),
(14, 3, 'car_expense', 'andri', 1000000, 'Perbaikan', 1, '2025-05-22 10:00:00'),
(15, 3, 'car_expense', 'ovan', 300000, 'Perbaikan - dibiayai Ovan', 1, '2025-05-22 11:00:00'),
(16, 3, 'car_sale', 'pool', 81500000, 'Penjualan mobil', 1, '2025-06-20 10:00:00'),
(17, 4, 'car_purchase', 'andri', 89000000, 'Pembelian mobil', 1, '2025-06-21 10:00:00'),
(18, 4, 'car_expense', 'andri', 2050000, 'Servis', 1, '2025-06-24 10:00:00'),
(19, 4, 'car_expense', 'andri', 2500000, 'Cat', 1, '2025-06-26 10:00:00'),
(20, 4, 'car_sale', 'pool', 102000000, 'Penjualan mobil', 1, '2025-08-04 10:00:00'),
(21, 5, 'car_purchase', 'andri', 13275000, 'Pembelian - bagian Andri', 1, '2025-06-21 11:00:00'),
(22, 5, 'car_purchase', 'ovan', 48725000, 'Pembelian - bagian Ovan', 1, '2025-06-21 11:05:00'),
(23, 5, 'car_expense', 'ovan', 2500000, 'Perbaikan', 1, '2025-06-25 10:00:00'),
(24, 5, 'car_sale', 'pool', 66500000, 'Penjualan mobil', 1, '2025-08-04 11:00:00'),
(25, 6, 'car_purchase', 'andri', 95000000, 'Pembelian mobil', 1, '2025-07-01 10:00:00'),
(26, 6, 'car_expense', 'andri', 500000, 'Salon', 1, '2025-07-02 11:00:00'),
(27, 6, 'car_sale', 'pool', 102000000, 'Penjualan mobil', 1, '2025-08-04 12:00:00'),
(28, 7, 'car_purchase', 'andri', 67000000, 'Pembelian mobil', 1, '2025-08-05 10:00:00'),
(29, 7, 'car_expense', 'andri', 11100000, 'Perbaikan', 1, '2025-08-10 10:00:00'),
(30, 7, 'car_sale', 'pool', 85000000, 'Penjualan mobil', 1, '2025-09-25 10:00:00'),
(31, 8, 'car_purchase', 'andri', 93500000, 'Pembelian mobil', 1, '2025-09-26 10:00:00'),
(32, 8, 'car_expense', 'andri', 5100000, 'Perbaikan', 1, '2025-10-01 10:00:00'),
(33, 8, 'car_sale', 'pool', 104000000, 'Penjualan mobil', 1, '2025-11-23 10:00:00'),
(34, 9, 'car_purchase', 'andri', 93000000, 'Pembelian mobil', 1, '2025-11-24 10:00:00'),
(35, 9, 'car_expense', 'andri', 700000, 'Perbaikan', 1, '2025-12-01 10:00:00'),
(36, 9, 'car_sale', 'pool', 102000000, 'Penjualan mobil', 1, '2026-01-10 10:00:00'),
(37, 10, 'car_purchase', 'andri', 94000000, 'Pembelian mobil', 1, '2025-11-24 11:00:00'),
(38, 10, 'car_expense', 'andri', 2200000, 'Perbaikan', 1, '2025-12-01 11:00:00'),
(39, 10, 'car_sale', 'pool', 107000000, 'Penjualan mobil', 1, '2026-01-10 11:00:00'),
(40, 11, 'car_purchase', 'andri', 103000000, 'Pembelian mobil', 1, '2026-01-11 10:00:00'),
(41, 11, 'car_expense', 'ovan', 1000000, 'Perbaikan', 1, '2026-01-15 10:00:00'),
(42, 11, 'car_sale', 'pool', 110000000, 'Penjualan mobil', 1, '2026-03-18 10:00:00'),
(43, 12, 'car_purchase', 'andri', 63600000, 'Pembelian - bagian Andri', 1, '2026-01-11 11:00:00'),
(44, 12, 'car_purchase', 'ovan', 57900000, 'Pembelian - bagian Ovan', 1, '2026-01-11 11:05:00'),
(45, 12, 'car_expense', 'ovan', 600000, 'Perbaikan', 1, '2026-01-20 10:00:00'),
(46, 12, 'car_sale', 'pool', 134000000, 'Penjualan mobil', 1, '2026-04-01 10:00:00'),
(47, 13, 'car_purchase', 'andri', 92500000, 'Pembelian mobil', 1, '2026-01-11 12:00:00'),
(48, 13, 'car_expense', 'ovan', 5000000, 'Perbaikan', 1, '2026-01-20 11:00:00'),
(49, 13, 'car_sale', 'pool', 107000000, 'Penjualan mobil', 1, '2026-04-05 10:00:00'),
(50, 14, 'car_purchase', 'andri', 108300000, 'Pembelian mobil', 1, '2026-04-06 10:00:00'),
(51, 14, 'car_expense', 'andri', 2950000, 'Perbaikan', 1, '2026-04-15 10:00:00'),
(52, 14, 'car_sale', 'pool', 118000000, 'Penjualan mobil', 1, '2026-06-09 10:00:00'),
(53, NULL, 'capital_out', 'andri', 27000000, 'Modal keluar', 1, '2026-04-07 10:00:00'),
(54, NULL, 'capital_out', 'andri', 7000000, 'Modal keluar', 1, '2026-07-18 10:00:00'),
(55, NULL, 'capital_in', 'andri', 33000000, 'Modal masuk', 1, '2026-08-12 10:00:00'),
(56, 15, 'car_purchase', 'andri', 66000000, 'Pembelian mobil', 1, '2026-06-10 10:00:00'),
(57, 15, 'car_expense', 'andri', 14720000, 'Perbaikan', 1, '2026-06-15 10:00:00'),
(58, 16, 'car_purchase', 'andri', 71500000, 'Pembelian mobil', 1, '2026-06-10 11:00:00'),
(59, 16, 'car_expense', 'andri', 14000000, 'Perbaikan', 1, '2026-06-18 10:00:00'),
(60, 17, 'car_purchase', 'andri', 108955000, 'Pembelian - bagian Andri', 1, '2026-06-10 12:00:00'),
(61, 17, 'car_purchase', 'ovan', 13045000, 'Pembelian - bagian Ovan', 1, '2026-06-10 12:05:00'),
(62, 17, 'car_expense', 'ovan', 2900000, 'Perbaikan', 1, '2026-06-20 10:00:00');

INSERT INTO transactions (id, vehicle_id, tx_type, paid_by, amount, description, created_by, created_at) VALUES
(63, NULL, 'capital_in', 'andri', 51500000, 'Modal masuk', 1, '2026-02-26 10:00:00');
