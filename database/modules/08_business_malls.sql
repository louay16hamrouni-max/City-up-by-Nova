CREATE TABLE IF NOT EXISTS business_mall_members (
 business_id INT PRIMARY KEY,
 mall_id INT NOT NULL,
 FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
 FOREIGN KEY (mall_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB;
