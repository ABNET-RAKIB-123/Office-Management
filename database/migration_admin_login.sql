-- =========================================================
-- Migration: অ্যাডমিন লগইন টেবিল যোগ করা
-- (আপনি আগেই schema.sql ইমপোর্ট করে থাকলে, phpMyAdmin > SQL ট্যাবে
--  গিয়ে এই ফাইলের কনটেন্ট রান করুন)
-- =========================================================

CREATE TABLE IF NOT EXISTS admins (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    username       VARCHAR(60) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ডিফল্ট অ্যাডমিন — Username: admin | Password: admin123
-- লগইন করার পর অবশ্যই পাসওয়ার্ড পরিবর্তন করে নিন (leave.php থেকে বা phpMyAdmin থেকে সরাসরি আপডেট করে)
INSERT INTO admins (username, password_hash) VALUES
('admin', '$2y$10$TW2PtzPmgQ1qOXiEtTRmyOlLTo0kxkZ4ldINEHZ9tDOO5xPflDQsy');
