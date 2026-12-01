-- marto. v1 — MySQL 8.0+ / InnoDB. All money is stored as integer centavos.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(80) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','cashier') NOT NULL DEFAULT 'cashier',
 status ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS categories (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(60) NOT NULL UNIQUE,
 active BOOLEAN NOT NULL DEFAULT 1
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS products (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 category_id INT UNSIGNED NOT NULL,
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
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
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
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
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
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 cashier_id INT UNSIGNED NOT NULL,
 shift_id INT UNSIGNED NOT NULL,
 basket_id INT UNSIGNED NOT NULL UNIQUE,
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
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sale_id INT UNSIGNED NOT NULL,
 product_id INT UNSIGNED NOT NULL,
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
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sale_id INT UNSIGNED NOT NULL UNIQUE,
 method ENUM('Cash','GCash','Maya') NOT NULL,
 applied_cents BIGINT UNSIGNED NOT NULL,
 tendered_cents BIGINT UNSIGNED NOT NULL,
 change_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
 reference VARCHAR(60) NULL,
 FOREIGN KEY(sale_id) REFERENCES sales(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS returns (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sale_item_id INT UNSIGNED NOT NULL,
 admin_id INT UNSIGNED NOT NULL,
 shift_id INT UNSIGNED NOT NULL,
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
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 product_id INT UNSIGNED NOT NULL,
 actor_id INT UNSIGNED NOT NULL,
 quantity_delta INT NOT NULL,
 reason VARCHAR(200) NOT NULL,
 sale_item_id INT UNSIGNED NULL,
 return_id INT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
 FOREIGN KEY(actor_id) REFERENCES users(id),
 FOREIGN KEY(sale_item_id) REFERENCES sale_items(id),
 FOREIGN KEY(return_id) REFERENCES returns(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS settings (
 id TINYINT UNSIGNED PRIMARY KEY,
 store_name VARCHAR(100) NOT NULL,
 address VARCHAR(180) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 bucket CHAR(64) NOT NULL,
 attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX(bucket,attempted_at)
) ENGINE=InnoDB;

-- Additive migration: preserves users, sales, baskets, inventory and shifts.
CREATE TABLE IF NOT EXISTS web_sessions (
 id_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 payload MEDIUMBLOB NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 INDEX(expires_at)
) ENGINE=InnoDB;

-- Optional photos, saved atomically with product edits. Existing products remain blank.
CREATE TABLE IF NOT EXISTS product_photos (
 product_id INT UNSIGNED PRIMARY KEY,
 image_data MEDIUMBLOB NOT NULL,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Session-specific presence; browser heartbeats expire after 90 seconds.
CREATE TABLE IF NOT EXISTS user_presence (
 session_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 auth_fingerprint CHAR(64) NOT NULL,
 last_seen BIGINT UNSIGNED NOT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX(user_id,last_seen)
) ENGINE=InnoDB;
-- Removed staff with historical references remain available to audit joins.
CREATE TABLE IF NOT EXISTS retired_users (
 user_id INT UNSIGNED PRIMARY KEY,
 deleted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
