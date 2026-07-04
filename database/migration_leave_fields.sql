-- =========================================================
-- Migration: leave_letters টেবিলে নতুন কলাম যোগ করা
-- (যদি আপনি আগেই schema.sql ইমপোর্ট করে থাকেন, শুধু এই ফাইলটা
--  phpMyAdmin > SQL ট্যাবে গিয়ে রান করুন)
-- =========================================================

ALTER TABLE leave_letters
    ADD COLUMN leave_type ENUM('casual','sick','earned','without_pay') NOT NULL DEFAULT 'casual' AFTER employee_id,
    ADD COLUMN address_during_leave VARCHAR(255) DEFAULT NULL AFTER reason,
    ADD COLUMN contact_during_leave VARCHAR(30) DEFAULT NULL AFTER address_during_leave;
