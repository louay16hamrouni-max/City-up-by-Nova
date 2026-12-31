CREATE TABLE IF NOT EXISTS subscription_packs (
 id INT AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(30) NOT NULL UNIQUE,
 name VARCHAR(60) NOT NULL,
 tagline VARCHAR(140) NOT NULL DEFAULT '',
 tier_rank TINYINT UNSIGNED NOT NULL,
 price_monthly DECIMAL(10,3) NOT NULL DEFAULT 0.000,
 cashback_percent DECIMAL(4,1) NOT NULL DEFAULT 0.0,
 ride_discount_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
 hotel_discount_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
 points_multiplier TINYINT UNSIGNED NOT NULL DEFAULT 1,
 max_cards TINYINT UNSIGNED NOT NULL DEFAULT 2,
 topup_limit DECIMAL(10,3) NOT NULL DEFAULT 200.000,
 daily_limit DECIMAL(10,3) NOT NULL DEFAULT 1000.000,
 perks TEXT NOT NULL,
 accent CHAR(7) NOT NULL DEFAULT '#1667e8',
 icon VARCHAR(40) NOT NULL DEFAULT 'fa-star',
 is_featured TINYINT(1) NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_pack_rank (tier_rank),
 CONSTRAINT chk_pack_price CHECK (price_monthly >= 0),
 CONSTRAINT chk_pack_cashback CHECK (cashback_percent BETWEEN 0 AND 20),
 CONSTRAINT chk_pack_ride CHECK (ride_discount_percent <= 50),
 CONSTRAINT chk_pack_hotel CHECK (hotel_discount_percent <= 50),
 CONSTRAINT chk_pack_daily CHECK (daily_limit >= 50)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_subscriptions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 pack_id INT NOT NULL,
 duration_months TINYINT UNSIGNED NOT NULL,
 price_paid DECIMAL(10,3) NOT NULL DEFAULT 0.000,
 status ENUM('active','cancelled','expired') NOT NULL DEFAULT 'active',
 auto_renew TINYINT(1) NOT NULL DEFAULT 1,
 starts_at DATETIME NOT NULL,
 ends_at DATETIME NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_sub_user (user_id, status),
 INDEX idx_sub_pack (pack_id),
 INDEX idx_sub_end (ends_at),
 CONSTRAINT chk_sub_dates CHECK (ends_at > starts_at),
 CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_sub_pack FOREIGN KEY (pack_id) REFERENCES subscription_packs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_methods (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 brand VARCHAR(20) NOT NULL DEFAULT 'card',
 holder_name VARCHAR(80) NOT NULL,
 last4 CHAR(4) NOT NULL,
 exp_month TINYINT UNSIGNED NOT NULL,
 exp_year SMALLINT UNSIGNED NOT NULL,
 is_default TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_card (user_id, brand, last4, exp_month, exp_year),
 CONSTRAINT chk_card_month CHECK (exp_month BETWEEN 1 AND 12),
 CONSTRAINT fk_card_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallets (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL UNIQUE,
 balance DECIMAL(12,3) NOT NULL DEFAULT 0.000,
 points INT UNSIGNED NOT NULL DEFAULT 0,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT chk_wallet_balance CHECK (balance >= 0),
 CONSTRAINT fk_wallet_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 method_id INT NULL DEFAULT NULL,
 subscription_id INT NULL DEFAULT NULL,
 reference VARCHAR(24) NOT NULL UNIQUE,
 purpose ENUM('subscription','topup','taxi','private_car','hotel','experience') NOT NULL,
 description VARCHAR(220) NOT NULL,
 source ENUM('card','wallet') NOT NULL,
 card_label VARCHAR(40) NOT NULL DEFAULT '',
 subtotal DECIMAL(10,3) NOT NULL,
 discount DECIMAL(10,3) NOT NULL DEFAULT 0.000,
 amount DECIMAL(10,3) NOT NULL,
 cashback DECIMAL(10,3) NOT NULL DEFAULT 0.000,
 points_earned INT UNSIGNED NOT NULL DEFAULT 0,
 currency CHAR(3) NOT NULL DEFAULT 'TND',
 status ENUM('paid','failed','refunded') NOT NULL DEFAULT 'paid',
 failure_reason VARCHAR(120) NOT NULL DEFAULT '',
 promo_code VARCHAR(30) NOT NULL DEFAULT '',
 idem_key CHAR(32) NULL DEFAULT NULL,
 sub_mode ENUM('new','renew','upgrade') NULL DEFAULT NULL,
 sub_months TINYINT UNSIGNED NULL DEFAULT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_pay_idem (idem_key),
 INDEX idx_pay_user (user_id, created_at),
 INDEX idx_pay_status (status),
 INDEX idx_pay_purpose (purpose),
 CONSTRAINT chk_pay_amount CHECK (amount >= 0),
 CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pay_method FOREIGN KEY (method_id) REFERENCES payment_methods(id) ON DELETE SET NULL,
 CONSTRAINT fk_pay_sub FOREIGN KEY (subscription_id) REFERENCES user_subscriptions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallet_transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 wallet_id INT NOT NULL,
 payment_id INT NULL DEFAULT NULL,
 direction ENUM('credit','debit') NOT NULL,
 reason ENUM('topup','cashback','payment','refund','bonus','points') NOT NULL,
 amount DECIMAL(12,3) NOT NULL,
 balance_after DECIMAL(12,3) NOT NULL,
 label VARCHAR(160) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_wtx_wallet (wallet_id, created_at),
 CONSTRAINT fk_wtx_wallet FOREIGN KEY (wallet_id) REFERENCES wallets(id) ON DELETE CASCADE,
 CONSTRAINT fk_wtx_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invoices (
 id INT AUTO_INCREMENT PRIMARY KEY,
 payment_id INT NOT NULL UNIQUE,
 user_id INT NOT NULL,
 number VARCHAR(24) NOT NULL UNIQUE,
 customer_name VARCHAR(50) NOT NULL,
 customer_email VARCHAR(150) NOT NULL,
 subtotal_ht DECIMAL(10,3) NOT NULL,
 vat_rate DECIMAL(4,1) NOT NULL DEFAULT 0.0,
 vat_amount DECIMAL(10,3) NOT NULL DEFAULT 0.000,
 total DECIMAL(10,3) NOT NULL,
 status ENUM('issued','void') NOT NULL DEFAULT 'issued',
 issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_inv_user (user_id, issued_at),
 CONSTRAINT fk_inv_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
 CONSTRAINT fk_inv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
