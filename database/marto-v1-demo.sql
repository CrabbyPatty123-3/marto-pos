-- marto. v1 clean sample export. Import into an EMPTY MySQL database.
-- No local server credentials; all exported accounts are disabled with unrecoverable random passwords.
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

SET time_zone = '+00:00';
START TRANSACTION;
INSERT INTO `users` (`id`,`name`,`email`,`password_hash`,`role`,`status`,`created_at`) VALUES ('1','Store Administrator','admin@marto.test','$2y$10$avkP5jN8qC/L/a8lNL/D7e7NnbO/udqc0xhHvjSNl8lwYjKgMX29G','admin','disabled','2026-12-01 15:17:56');
INSERT INTO `users` (`id`,`name`,`email`,`password_hash`,`role`,`status`,`created_at`) VALUES ('2','Alex Santos','cashier@marto.test','$2y$10$sN0Pv9ymZZd8dwHFN6wkO.9yi92kl9UedvCUsZzWnhMdd7NkYHTqy','cashier','disabled','2026-12-01 15:17:56');
INSERT INTO `categories` (`id`,`name`,`active`) VALUES ('1','Drinks','1');
INSERT INTO `categories` (`id`,`name`,`active`) VALUES ('2','Snacks','1');
INSERT INTO `categories` (`id`,`name`,`active`) VALUES ('3','Pantry','1');
INSERT INTO `categories` (`id`,`name`,`active`) VALUES ('4','Essentials','1');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('1','1','BEV-001','Coca-Cola Original','330 mL · can','3500','32','5','1','can','#A95440','Coca-Cola');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('2','2','SNK-001','Piattos Cheese','40 g · pack','3000','24','5','1','bag','#B67F3B','Piattos');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('3','3','PAN-001','Lucky Me! Pancit Canton','60 g · original','1700','48','5','1','bag','#D5B84E','Lucky Me!');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('4','1','BEV-002','Summit Drinking Water','500 mL · bottle','1800','40','5','1','bottle','#5F8394','SUMMIT');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('5','1','BEV-003','C2 Green Tea','500 mL · apple','3200','18','5','1','bottle','#84975D','C2');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('6','2','SNK-002','SkyFlakes Crackers','25 g · pack','900','36','5','1','bag','#6C8596','SkyFlakes');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('7','1','BEV-004','Kopiko 3-in-1 Brown','27.5 g · sachet','1000','60','5','1','bag','#7B5140','KOPIKO');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('8','2','SNK-003','Oishi Prawn Crackers','60 g · pack','2500','20','5','1','bag','#B85F48','Oishi');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('9','3','PAN-002','Century Tuna Flakes','155 g · in oil','4200','16','5','1','tin','#BA9651','CENTURY');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('10','3','PAN-003','Gardenia Classic Bread','400 g · loaf','8800','8','5','1','bread','#798D98','Gardenia');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('11','4','ESS-001','Safeguard Pure White','60 g · bar','2500','15','5','1','box','#719A8D','Safeguard');
INSERT INTO `products` (`id`,`category_id`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('12','4','ESS-002','Tissue Pocket Pack','10 pulls · 3-ply','1200','0','5','1','box','#AB9980','everyday');
INSERT INTO `settings` (`id`,`store_name`,`address`) VALUES ('1','marto. neighborhood store','Barangay San Antonio · Philippines');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('1','1','1','32','Sample opening stock',NULL,NULL,'2026-12-01 15:17:56');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('2','2','1','24','Sample opening stock',NULL,NULL,'2026-12-01 15:17:56');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('3','3','1','48','Sample opening stock',NULL,NULL,'2026-12-01 15:17:56');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('4','4','1','40','Sample opening stock',NULL,NULL,'2026-12-01 15:17:56');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('5','5','1','18','Sample opening stock',NULL,NULL,'2026-12-01 15:17:56');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('6','6','1','36','Sample opening stock',NULL,NULL,'2026-12-01 15:17:56');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('7','7','1','60','Sample opening stock',NULL,NULL,'2026-12-01 15:17:56');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('8','8','1','20','Sample opening stock',NULL,NULL,'2026-12-01 15:17:56');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('9','9','1','16','Sample opening stock',NULL,NULL,'2026-12-01 15:17:56');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('10','10','1','8','Sample opening stock',NULL,NULL,'2026-12-01 15:17:56');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('11','11','1','15','Sample opening stock',NULL,NULL,'2026-12-01 15:17:56');
COMMIT;
