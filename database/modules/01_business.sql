
CREATE TABLE IF NOT EXISTS business_categories (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(80) NOT NULL UNIQUE,
 description VARCHAR(500) NOT NULL DEFAULT ''
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS businesses (
 id INT AUTO_INCREMENT PRIMARY KEY,
 category_id INT NOT NULL,
 name VARCHAR(100) NOT NULL,
 address VARCHAR(180) NOT NULL,
 description VARCHAR(1000) NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 UNIQUE(name,address),
 FOREIGN KEY(category_id) REFERENCES business_categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

