-- marto. v1 clean sample export. Import into an EMPTY MySQL database.
-- No local server credentials; all exported accounts are disabled with unrecoverable random passwords.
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

SET time_zone = '+00:00';
START TRANSACTION;
INSERT INTO `users` (`id`,`name`,`email`,`password_hash`,`role`,`status`,`created_at`) VALUES ('USR-C18187A5196DD1C8210DFD673C9A16F7','Store Administrator','admin@marto.test','$2y$10$pBDbz6vLG.aV74NbhgFnduyMTE7xkWqziyfxOJkbbOBroIJuNSh1G','admin','disabled','2026-12-14 06:22:26');
INSERT INTO `users` (`id`,`name`,`email`,`password_hash`,`role`,`status`,`created_at`) VALUES ('USR-D2E8AC2A99E145867B415A23A0D0BB5F','Alex Santos','cashier@marto.test','$2y$10$eGvs7OFSZI9Pgu/pRPmFKuolDYhbxKtsG4KIpkQtQ26MaTAmD9t.G','cashier','disabled','2026-12-14 06:22:26');
INSERT INTO `categories` (`id`,`name`,`active`) VALUES ('CAT-3E6D190ECB5857C170576378DE329A89','Pantry','1');
INSERT INTO `categories` (`id`,`name`,`active`) VALUES ('CAT-95E7C8D67BBE3CDC0C877C4A8FA2679C','Essentials','1');
INSERT INTO `categories` (`id`,`name`,`active`) VALUES ('CAT-AB6786443912EEB27D38468616F32680','Snacks','1');
INSERT INTO `categories` (`id`,`name`,`active`) VALUES ('CAT-E36FA0296354A130A21D70EBDA791B7A','Drinks','1');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-0D69D37971E53BF869F76A386DB68C9C','CAT-AB6786443912EEB27D38468616F32680','2026-12-14 06:22:26.530433','SNK-002','SkyFlakes Crackers','25 g · pack','900','36','5','1','bag','#6C8596','SkyFlakes');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-23BCC36CB2E2B05DBEA7A9F602636304','CAT-AB6786443912EEB27D38468616F32680','2026-12-14 06:22:26.529331','SNK-001','Piattos Cheese','40 g · pack','3000','24','5','1','bag','#B67F3B','Piattos');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-27ED8A54ECBF619A0F6D9BFE6FCB33CB','CAT-E36FA0296354A130A21D70EBDA791B7A','2026-12-14 06:22:26.530172','BEV-003','C2 Green Tea','500 mL · apple','3200','18','5','1','bottle','#84975D','C2');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-321C111170CF9B014BF5A082838D5EC6','CAT-95E7C8D67BBE3CDC0C877C4A8FA2679C','2026-12-14 06:22:26.531494','ESS-001','Safeguard Pure White','60 g · bar','2500','15','5','1','box','#719A8D','Safeguard');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-512D89574C96E4506086781489D79679','CAT-AB6786443912EEB27D38468616F32680','2026-12-14 06:22:26.530861','SNK-003','Oishi Prawn Crackers','60 g · pack','2500','20','5','1','bag','#B85F48','Oishi');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-6702ACEFD4A0148347F8B23621B9669C','CAT-95E7C8D67BBE3CDC0C877C4A8FA2679C','2026-12-14 06:22:26.531671','ESS-002','Tissue Pocket Pack','10 pulls · 3-ply','1200','0','5','1','box','#AB9980','everyday');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-B38254C2FB659BE8FF4B956C832504AB','CAT-E36FA0296354A130A21D70EBDA791B7A','2026-12-14 06:22:26.530669','BEV-004','Kopiko 3-in-1 Brown','27.5 g · sachet','1000','60','5','1','bag','#7B5140','KOPIKO');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-C6B2A18A4550DBCD217FE76CE949D818','CAT-3E6D190ECB5857C170576378DE329A89','2026-12-14 06:22:26.531245','PAN-003','Gardenia Classic Bread','400 g · loaf','8800','8','5','1','bread','#798D98','Gardenia');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-C6C086A7F4C9EFBA513D4F73341E90E2','CAT-E36FA0296354A130A21D70EBDA791B7A','2026-12-14 06:22:26.528680','BEV-001','Coca-Cola Original','330 mL · can','3500','32','5','1','can','#A95440','Coca-Cola');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-D29C8EEF670BB1544E4E43BF8BD7BAC2','CAT-3E6D190ECB5857C170576378DE329A89','2026-12-14 06:22:26.531060','PAN-002','Century Tuna Flakes','155 g · in oil','4200','16','5','1','tin','#BA9651','CENTURY');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-EA98B9E86F98162925D039921CEC7BA5','CAT-E36FA0296354A130A21D70EBDA791B7A','2026-12-14 06:22:26.529930','BEV-002','Summit Drinking Water','500 mL · bottle','1800','40','5','1','bottle','#5F8394','SUMMIT');
INSERT INTO `products` (`id`,`category_id`,`created_at`,`sku`,`name`,`unit_label`,`price_cents`,`stock_qty`,`low_stock`,`active`,`art_kind`,`art_color`,`art_label`) VALUES ('PRD-EE2D3947F929069210FB1A5B457B41E7','CAT-3E6D190ECB5857C170576378DE329A89','2026-12-14 06:22:26.529713','PAN-001','Lucky Me! Pancit Canton','60 g · original','1700','48','5','1','bag','#D5B84E','Lucky Me!');
INSERT INTO `settings` (`id`,`store_name`,`address`) VALUES ('SET-32BE7B4EA9FF3C374EAA97BFBA6778CF','marto. neighborhood store','Barangay San Antonio · Philippines');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('MOV-10DA60708C8277CAF699F07551D6929A','PRD-321C111170CF9B014BF5A082838D5EC6','USR-C18187A5196DD1C8210DFD673C9A16F7','15','Sample opening stock',NULL,NULL,'2026-12-14 06:22:26');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('MOV-41A8FF3FFC9A27C646AE7F0DE022DD07','PRD-0D69D37971E53BF869F76A386DB68C9C','USR-C18187A5196DD1C8210DFD673C9A16F7','36','Sample opening stock',NULL,NULL,'2026-12-14 06:22:26');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('MOV-5AB7AF8DA1037E1DDE70DDCC84D50E4F','PRD-C6B2A18A4550DBCD217FE76CE949D818','USR-C18187A5196DD1C8210DFD673C9A16F7','8','Sample opening stock',NULL,NULL,'2026-12-14 06:22:26');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('MOV-6F4EB057A14F859A9CF4A44E9C8C3F69','PRD-C6C086A7F4C9EFBA513D4F73341E90E2','USR-C18187A5196DD1C8210DFD673C9A16F7','32','Sample opening stock',NULL,NULL,'2026-12-14 06:22:26');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('MOV-8B853421D40814AD49C727AE3FEDF745','PRD-27ED8A54ECBF619A0F6D9BFE6FCB33CB','USR-C18187A5196DD1C8210DFD673C9A16F7','18','Sample opening stock',NULL,NULL,'2026-12-14 06:22:26');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('MOV-8F5C47AE9C57C12E9B20E890BA42ECD0','PRD-512D89574C96E4506086781489D79679','USR-C18187A5196DD1C8210DFD673C9A16F7','20','Sample opening stock',NULL,NULL,'2026-12-14 06:22:26');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('MOV-9BF27E40E34C8ED6F56F2BFA819C1EBE','PRD-EE2D3947F929069210FB1A5B457B41E7','USR-C18187A5196DD1C8210DFD673C9A16F7','48','Sample opening stock',NULL,NULL,'2026-12-14 06:22:26');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('MOV-9D0DA193005DF84C9D5FBCAB1CE0BD9B','PRD-D29C8EEF670BB1544E4E43BF8BD7BAC2','USR-C18187A5196DD1C8210DFD673C9A16F7','16','Sample opening stock',NULL,NULL,'2026-12-14 06:22:26');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('MOV-A54EA0313A722CC2E9DF5464619C9AC6','PRD-EA98B9E86F98162925D039921CEC7BA5','USR-C18187A5196DD1C8210DFD673C9A16F7','40','Sample opening stock',NULL,NULL,'2026-12-14 06:22:26');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('MOV-A8D9F344A13382BF010DB91A1F37CDB8','PRD-B38254C2FB659BE8FF4B956C832504AB','USR-C18187A5196DD1C8210DFD673C9A16F7','60','Sample opening stock',NULL,NULL,'2026-12-14 06:22:26');
INSERT INTO `stock_movements` (`id`,`product_id`,`actor_id`,`quantity_delta`,`reason`,`sale_item_id`,`return_id`,`created_at`) VALUES ('MOV-FA397A52E8B0242AD25BC98BAB97ED8B','PRD-23BCC36CB2E2B05DBEA7A9F602636304','USR-C18187A5196DD1C8210DFD673C9A16F7','24','Sample opening stock',NULL,NULL,'2026-12-14 06:22:26');
COMMIT;
