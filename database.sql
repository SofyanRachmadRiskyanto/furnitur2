CREATE DATABASE IF NOT EXISTS furnitur
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE furnitur;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY password_resets_token_hash_unique (token_hash),
  CONSTRAINT password_resets_user_fk
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  order_number VARCHAR(32) NOT NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'Menunggu konfirmasi',
  total_amount BIGINT UNSIGNED NOT NULL,
  payment_method VARCHAR(30) NULL DEFAULT NULL,
  payment_status VARCHAR(40) NOT NULL DEFAULT 'Belum dipilih',
  payment_bank VARCHAR(30) NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY orders_number_unique (order_number),
  KEY orders_user_created (user_id, created_at),
  CONSTRAINT orders_user_fk
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id VARCHAR(64) NOT NULL,
  product_name VARCHAR(150) NOT NULL,
  color_id VARCHAR(64) NOT NULL,
  color_name VARCHAR(80) NOT NULL,
  unit_price BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  line_total BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY order_items_order (order_id),
  CONSTRAINT order_items_order_fk
    FOREIGN KEY (order_id) REFERENCES orders (id)
    ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  product_id VARCHAR(64) NOT NULL,
  name VARCHAR(150) NOT NULL,
  price BIGINT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (product_id)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_colors (
  product_id VARCHAR(64) NOT NULL,
  color_id VARCHAR(64) NOT NULL,
  name VARCHAR(80) NOT NULL,
  hex CHAR(7) NOT NULL,
  PRIMARY KEY (product_id, color_id),
  CONSTRAINT product_colors_product_fk
    FOREIGN KEY (product_id) REFERENCES products (product_id)
    ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

INSERT INTO products (product_id, name, price, image_path) VALUES
  ('sofa', 'Sofa', 3000000, 'assets/sofa3.png'),
  ('lampu', 'Lampu', 400000, 'assets/product 3.png'),
  ('meja-rias', 'Meja rias', 2000000, 'assets/pngtree-modern-vanity-desk-with-illuminated-mirror-and-storage-drawers-ideal-for-png-image_19380205.png'),
  ('lemari-pakaian', 'Lemari pakaian', 350000, 'assets/png-transparent-armoires-wardrobes-closet-drawer-oinetako-altzari-door-closet-angle-furniture-drawer-removebg-preview.png'),
  ('kursi-bergaya', 'Kursi Bergaya', 450000, 'assets/kursi bergaya2.png'),
  ('kursi-antik', 'Kursi Antik', 500000, 'assets/product-6.png'),
  ('meja-makan', 'Meja makan', 3000000, 'assets/meja makan2.png'),
  ('spring-bed', 'Spring bed', 2000000, 'assets/png-clipart-serta-mattress-memory-foam-bed-bed-top-view-angle-mattress-removebg-preview.png'),
  ('meja-belajar', 'Meja belajar', 1500000, 'assets/png-transparent-table-furniture-studying-writing-office-study-removebg-preview.png')
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  price = VALUES(price),
  image_path = VALUES(image_path);

INSERT INTO product_colors (product_id, color_id, name, hex) VALUES
  ('sofa', 'cokelat', 'Cokelat', '#8b4938'),
  ('sofa', 'abu-abu', 'Abu-abu', '#66717a'),
  ('sofa', 'krem', 'Krem', '#d7c5a8'),
  ('sofa', 'hijau', 'Hijau', '#536b5b'),
  ('lampu', 'putih', 'Putih', '#f2ead7'),
  ('lampu', 'hitam', 'Hitam', '#282828'),
  ('lampu', 'emas', 'Emas', '#c49a45'),
  ('meja-rias', 'putih', 'Putih', '#f4f0e8'),
  ('meja-rias', 'natural', 'Natural', '#c5a57c'),
  ('meja-rias', 'walnut', 'Walnut', '#75543e'),
  ('lemari-pakaian', 'putih', 'Putih', '#f4f0e8'),
  ('lemari-pakaian', 'natural', 'Natural', '#c5a57c'),
  ('lemari-pakaian', 'walnut', 'Walnut', '#75543e'),
  ('kursi-bergaya', 'cokelat', 'Cokelat', '#8b4938'),
  ('kursi-bergaya', 'hitam', 'Hitam', '#282828'),
  ('kursi-bergaya', 'krem', 'Krem', '#d7c5a8'),
  ('kursi-antik', 'cokelat', 'Cokelat', '#8b4938'),
  ('kursi-antik', 'walnut', 'Walnut', '#75543e'),
  ('kursi-antik', 'krem', 'Krem', '#d7c5a8'),
  ('meja-makan', 'natural', 'Natural', '#c5a57c'),
  ('meja-makan', 'walnut', 'Walnut', '#75543e'),
  ('meja-makan', 'hitam', 'Hitam', '#282828'),
  ('spring-bed', 'putih', 'Putih', '#f4f0e8'),
  ('spring-bed', 'abu-abu', 'Abu-abu', '#66717a'),
  ('spring-bed', 'biru', 'Biru', '#55758f'),
  ('meja-belajar', 'natural', 'Natural', '#c5a57c'),
  ('meja-belajar', 'putih', 'Putih', '#f4f0e8'),
  ('meja-belajar', 'hitam', 'Hitam', '#282828')
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  hex = VALUES(hex);
