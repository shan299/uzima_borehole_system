-- Run this ONCE in phpMyAdmin if you already imported the previous Uzima schema.
-- This migration preserves existing users, clients, bills and payments.
USE uzima_borehole;
ALTER TABLE payments DROP FOREIGN KEY fk_payments_user;
ALTER TABLE payments MODIFY recorded_by INT UNSIGNED NULL;
ALTER TABLE payments
  ADD CONSTRAINT fk_payments_user FOREIGN KEY (recorded_by)
  REFERENCES users(user_id) ON UPDATE CASCADE ON DELETE SET NULL;
