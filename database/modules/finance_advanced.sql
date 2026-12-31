CREATE TABLE IF NOT EXISTS promo_codes (
 id INT AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(30) NOT NULL UNIQUE,
 label VARCHAR(80) NOT NULL,
 discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
 value DECIMAL(10,3) NOT NULL,
 min_amount DECIMAL(10,3) NOT NULL DEFAULT 0.000,
 max_uses INT UNSIGNED NOT NULL DEFAULT 0,
 applies_to ENUM('all','subscription','rides','stays') NOT NULL DEFAULT 'all',
 starts_at DATETIME NULL DEFAULT NULL,
 ends_at DATETIME NULL DEFAULT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_promo_active (is_active, ends_at),
 CONSTRAINT chk_promo_value CHECK (value > 0),
 CONSTRAINT chk_promo_percent CHECK (discount_type = 'fixed' OR value <= 90)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS promo_redemptions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 promo_id INT NOT NULL,
 user_id INT NOT NULL,
 payment_id INT NOT NULL,
 amount_off DECIMAL(10,3) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_promo_user (promo_id, user_id),
 UNIQUE KEY uq_promo_payment (payment_id),
 CONSTRAINT fk_redeem_promo FOREIGN KEY (promo_id) REFERENCES promo_codes(id) ON DELETE CASCADE,
 CONSTRAINT fk_redeem_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_redeem_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
) ENGINE=InnoDB;
