-- Optional photos, saved atomically with product edits. Existing products remain blank.
CREATE TABLE IF NOT EXISTS product_photos (
 product_id INT UNSIGNED PRIMARY KEY,
 image_data MEDIUMBLOB NOT NULL,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;
