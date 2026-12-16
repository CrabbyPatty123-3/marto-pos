-- marto. v1 — MySQL 8.0+ / InnoDB. All money is stored as integer centavos.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS users (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 name VARCHAR(80) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','cashier') NOT NULL DEFAULT 'cashier',
 status ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS categories (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 name VARCHAR(60) NOT NULL UNIQUE,
 active BOOLEAN NOT NULL DEFAULT 1
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS products (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 category_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at DATETIME(6) NULL DEFAULT CURRENT_TIMESTAMP(6),
 sku VARCHAR(40) NOT NULL UNIQUE,
 name VARCHAR(100) NOT NULL,
 unit_label VARCHAR(60) NOT NULL,
 price_cents INT UNSIGNED NOT NULL,
 stock_qty INT UNSIGNED NOT NULL DEFAULT 0,
 low_stock INT UNSIGNED NOT NULL DEFAULT 5,
 active BOOLEAN NOT NULL DEFAULT 1,
 art_kind VARCHAR(20) NOT NULL DEFAULT 'box',
 art_color CHAR(7) NOT NULL DEFAULT '#84975D',
 art_label VARCHAR(20) NOT NULL DEFAULT 'marto.',
 FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE RESTRICT,
 CHECK (price_cents > 0), CHECK (stock_qty <= 1000000)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS shifts (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 user_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 closed_at DATETIME NULL,
 opening_cents BIGINT UNSIGNED NOT NULL,
 expected_cents BIGINT NULL,
 counted_cents BIGINT UNSIGNED NULL,
 difference_cents BIGINT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id),
 INDEX(user_id,closed_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS baskets (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 user_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 status ENUM('active','held','completed','discarded') NOT NULL DEFAULT 'active',
 items_json JSON NOT NULL,
 checkout_token CHAR(32) NOT NULL UNIQUE,
 version INT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id),
 INDEX(user_id,status)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS sales (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 receipt_no BIGINT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE,
 cashier_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 shift_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 basket_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 checkout_token CHAR(32) NOT NULL UNIQUE,
 subtotal_cents BIGINT UNSIGNED NOT NULL,
 discount_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
 total_cents BIGINT UNSIGNED NOT NULL,
 cashier_snapshot VARCHAR(80) NOT NULL,
 store_snapshot VARCHAR(100) NOT NULL,
 address_snapshot VARCHAR(180) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(cashier_id) REFERENCES users(id),
 FOREIGN KEY(shift_id) REFERENCES shifts(id),
 FOREIGN KEY(basket_id) REFERENCES baskets(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS sale_items (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 sale_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 product_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 line_position SMALLINT UNSIGNED NOT NULL,
 name_snapshot VARCHAR(100) NOT NULL,
 unit_snapshot VARCHAR(60) NOT NULL,
 quantity INT UNSIGNED NOT NULL,
 unit_price_cents INT UNSIGNED NOT NULL,
 discount_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
 line_total_cents BIGINT UNSIGNED NOT NULL,
 returned_qty INT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY(sale_id) REFERENCES sales(id),
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT,
 CHECK(quantity > 0), CHECK(returned_qty <= quantity)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payments (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 sale_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 method ENUM('Cash','GCash','Maya') NOT NULL,
 applied_cents BIGINT UNSIGNED NOT NULL,
 tendered_cents BIGINT UNSIGNED NOT NULL,
 change_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
 reference VARCHAR(60) NULL,
 FOREIGN KEY(sale_id) REFERENCES sales(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS returns (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 sale_item_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 admin_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 shift_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 quantity INT UNSIGNED NOT NULL,
 item_condition ENUM('resalable','damaged') NOT NULL,
 reason VARCHAR(200) NOT NULL,
 refund_cents BIGINT UNSIGNED NOT NULL,
 method ENUM('Cash','GCash','Maya') NOT NULL,
 request_token CHAR(32) NOT NULL UNIQUE,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(sale_item_id) REFERENCES sale_items(id),
 FOREIGN KEY(admin_id) REFERENCES users(id),
 FOREIGN KEY(shift_id) REFERENCES shifts(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS stock_movements (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 product_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 actor_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 quantity_delta INT NOT NULL,
 reason VARCHAR(200) NOT NULL,
 sale_item_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
 return_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
 FOREIGN KEY(actor_id) REFERENCES users(id),
 FOREIGN KEY(sale_item_id) REFERENCES sale_items(id),
 FOREIGN KEY(return_id) REFERENCES returns(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS settings (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 store_name VARCHAR(100) NOT NULL,
 address VARCHAR(180) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS login_attempts (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 bucket CHAR(64) NOT NULL,
 attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX(bucket,attempted_at)
) ENGINE=InnoDB;

-- Additive migration: preserves users, sales, baskets, inventory and shifts.
CREATE TABLE IF NOT EXISTS web_sessions (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 id_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 payload MEDIUMBLOB NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 INDEX(expires_at)
) ENGINE=InnoDB;

-- Optional photos, saved atomically with product edits. Existing products remain blank.
CREATE TABLE IF NOT EXISTS product_photos (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 product_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 image_data MEDIUMBLOB NOT NULL,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Session-specific presence; browser heartbeats expire after 90 seconds.
CREATE TABLE IF NOT EXISTS user_presence (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 session_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 user_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 auth_fingerprint CHAR(64) NOT NULL,
 last_seen BIGINT UNSIGNED NOT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX(user_id,last_seen)
) ENGINE=InnoDB;
-- Removed staff with historical references remain available to audit joins.
CREATE TABLE IF NOT EXISTS retired_users (
 public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT (LOWER(HEX(RANDOM_BYTES(16)))) UNIQUE,
 user_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 deleted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
