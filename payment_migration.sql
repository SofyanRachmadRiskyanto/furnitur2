-- Jalankan satu kali pada database lama yang belum memiliki kolom pembayaran.
USE furnitur;

ALTER TABLE orders
  ADD COLUMN payment_method VARCHAR(30) NULL DEFAULT NULL AFTER total_amount,
  ADD COLUMN payment_status VARCHAR(40) NOT NULL DEFAULT 'Belum dipilih' AFTER payment_method;
