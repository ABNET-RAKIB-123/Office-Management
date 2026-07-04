-- =========================================================
-- AB-NET Office Management System
-- Database Schema (MySQL)
-- =========================================================

CREATE DATABASE IF NOT EXISTS ab_net CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ab_net;

-- ---------------------------------------------------------
-- 1. Employees
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS employees (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(120)  NOT NULL,
    phone          VARCHAR(30)   DEFAULT NULL,
    designation    VARCHAR(100)  DEFAULT NULL,
    join_date      DATE          NOT NULL,
    leave_date     DATE          DEFAULT NULL,      -- চাকরি ছাড়ার তারিখ (nullable = এখনো active)
    status         ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- 2. Leave Letters (ছুটির আবেদন)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS leave_letters (
    id                     INT AUTO_INCREMENT PRIMARY KEY,
    employee_id            INT NOT NULL,
    leave_type             ENUM('casual','sick','earned','without_pay') NOT NULL DEFAULT 'casual',
    leave_from             DATE NOT NULL,
    leave_to               DATE NOT NULL,
    total_days             INT GENERATED ALWAYS AS (DATEDIFF(leave_to, leave_from) + 1) STORED,
    reason                 TEXT,
    address_during_leave   VARCHAR(255) DEFAULT NULL,
    contact_during_leave   VARCHAR(30)  DEFAULT NULL,
    status                 ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    applied_at             TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- 3. Daily Office Hisab (বিল কালেকশন + জমা + খরচ, cash/bKash)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS daily_hisab (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    hisab_date       DATE NOT NULL,
    employee_id      INT NOT NULL,               -- কে কালেকশন করেছে
    bill_cash        DECIMAL(10,2) NOT NULL DEFAULT 0,   -- বিল কালেকশন - ক্যাশ
    bill_bkash       DECIMAL(10,2) NOT NULL DEFAULT 0,   -- বিল কালেকশন - বিকাশ
    deposit_cash     DECIMAL(10,2) NOT NULL DEFAULT 0,   -- অফিসে জমা - ক্যাশ
    deposit_bkash    DECIMAL(10,2) NOT NULL DEFAULT 0,   -- অফিসে জমা - বিকাশ
    expense_cash     DECIMAL(10,2) NOT NULL DEFAULT 0,   -- অফিস খরচ - ক্যাশ
    expense_bkash    DECIMAL(10,2) NOT NULL DEFAULT 0,   -- অফিস খরচ - বিকাশ
    note             VARCHAR(255) DEFAULT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- 4. Admins (লগইন)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    username       VARCHAR(60) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ডিফল্ট অ্যাডমিন — Username: admin | Password: admin123
-- (লগইন করার পর অবশ্যই পাসওয়ার্ড পরিবর্তন করে নিন)
INSERT INTO admins (username, password_hash) VALUES
('admin', '$2y$10$TW2PtzPmgQ1qOXiEtTRmyOlLTo0kxkZ4ldINEHZ9tDOO5xPflDQsy');

-- ---------------------------------------------------------
-- Sample data (optional - remove if not needed)
-- ---------------------------------------------------------
INSERT INTO employees (name, phone, designation, join_date, status) VALUES
('Rakibul Islam', '01711111111', 'Bill Collector', '2023-01-15', 'active'),
('Sumon Mia', '01722222222', 'Bill Collector', '2023-06-01', 'active'),
('Nasrin Akter', '01733333333', 'Office Manager', '2022-03-10', 'active');

INSERT INTO daily_hisab (hisab_date, employee_id, bill_cash, bill_bkash, deposit_cash, deposit_bkash, expense_cash, expense_bkash, note) VALUES
(CURDATE(), 1, 3500.00, 1200.00, 3000.00, 1200.00, 200.00, 0.00, 'নিয়মিত কালেকশন'),
(CURDATE(), 2, 2800.00, 900.00, 2500.00, 900.00, 0.00, 0.00, NULL);
