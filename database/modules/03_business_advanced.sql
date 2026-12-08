CREATE TABLE IF NOT EXISTS business_settings (
 business_id INT PRIMARY KEY, capacity INT NOT NULL DEFAULT 20, opens TIME NOT NULL DEFAULT '09:00:00', closes TIME NOT NULL DEFAULT '18:00:00', latitude DECIMAL(9,6) NULL, longitude DECIMAL(9,6) NULL, discount INT NOT NULL DEFAULT 0, promo_start DATE NULL, promo_end DATE NULL, reservation_type VARCHAR(20) NULL, adult_price INT NOT NULL DEFAULT 15000, child_price INT NOT NULL DEFAULT 10000,
 FOREIGN KEY(business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS business_bookings (
 id INT AUTO_INCREMENT PRIMARY KEY, business_id INT NOT NULL, user_id INT NOT NULL, slot DATETIME NOT NULL, seats INT NOT NULL, adult_count INT NULL, child_count INT NULL, total_millimes INT NULL, reservation_type VARCHAR(20) NULL, adult_price INT NULL, child_price INT NULL, seating VARCHAR(20) NULL, special_requests VARCHAR(500) NULL, discount INT NOT NULL DEFAULT 0, status ENUM('confirmed','waiting','offered','cancelled') NOT NULL, expires_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY booking_unique(business_id,user_id,slot), INDEX booking_queue(business_id,slot,status,id), FOREIGN KEY(business_id) REFERENCES businesses(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS business_notifications (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, message VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
