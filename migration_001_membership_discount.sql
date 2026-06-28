-- ============================================================
-- Migration: Add membership discount support
-- Run this ONLY if you already imported skillsphere.sql before
-- this update. A fresh import of skillsphere.sql already includes
-- this column and does not need this file.
-- ============================================================
USE skillsphere_academy;

ALTER TABLE bookings
  ADD COLUMN quoted_price DECIMAL(10,2) NOT NULL DEFAULT 0.00
  COMMENT 'Amount owed at booking time, after any membership discount'
  AFTER status;

-- Backfill existing rows so quoted_price reflects the seminar's price
-- (no discount applied retroactively, since we don't know historical membership status)
UPDATE bookings b
JOIN seminars s ON s.seminar_id = b.seminar_id
SET b.quoted_price = s.price
WHERE b.quoted_price = 0.00;
