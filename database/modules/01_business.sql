
CREATE TABLE IF NOT EXISTS business_categories (
 id INT AUTO_INCREMENT PRIMARY KEY,
 owner_id INT NULL,
 name VARCHAR(80) NOT NULL UNIQUE,
 description VARCHAR(500) NOT NULL DEFAULT '',
 CONSTRAINT fk_business_category_owner FOREIGN KEY(owner_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS businesses (
 id INT AUTO_INCREMENT PRIMARY KEY,
 owner_id INT NULL,
 category_id INT NOT NULL,
 name VARCHAR(100) NOT NULL,
 address VARCHAR(180) NOT NULL,
 description VARCHAR(1000) NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 UNIQUE(name,address),
 CONSTRAINT fk_business_owner FOREIGN KEY(owner_id) REFERENCES users(id) ON DELETE SET NULL,
 FOREIGN KEY(category_id) REFERENCES business_categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS business_photos (
 business_id INT PRIMARY KEY,
 mime VARCHAR(32) NOT NULL,
 photo MEDIUMBLOB NOT NULL,
 CONSTRAINT fk_business_photo FOREIGN KEY(business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB;
