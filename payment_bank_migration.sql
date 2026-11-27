-- Jalankan satu kali setelah payment_migration.sql pada database lama.
USE furnitur;

ALTER TABLE orders
  ADD COLUMN payment_bank VARCHAR(30) NULL DEFAULT NULL AFTER payment_status;
