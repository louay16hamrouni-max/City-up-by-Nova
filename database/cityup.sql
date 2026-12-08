
CREATE DATABASE IF NOT EXISTS cityup CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cityup;

CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 email VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('user','moderator','admin') NOT NULL DEFAULT 'user',
 status ENUM('active','blocked') NOT NULL DEFAULT 'active',
 last_login_at DATETIME NULL DEFAULT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_preferences (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL UNIQUE,
 categories VARCHAR(255) NOT NULL DEFAULT '',
 city VARCHAR(100) NOT NULL DEFAULT 'Tunis',
 language VARCHAR(10) NOT NULL DEFAULT 'en',
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_pref_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS favorites (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 place_name VARCHAR(120) NOT NULL,
 place_type VARCHAR(40) NOT NULL DEFAULT 'Place',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_fav_user (user_id),
 CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_reset_user (user_id),
 CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS review_targets (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(90) NOT NULL,
 type ENUM('business','event','place') NOT NULL DEFAULT 'business',
 created_by INT NULL DEFAULT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_target_name_type (name, type),
 CONSTRAINT fk_target_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reviews (
 id INT AUTO_INCREMENT PRIMARY KEY,
 target_id INT NOT NULL,
 user_id INT NOT NULL,
 rating TINYINT UNSIGNED NOT NULL,
 comment TEXT NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 moderated_by INT NULL DEFAULT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_review_user_target (user_id, target_id),
 INDEX idx_review_status (status),
 INDEX idx_review_target (target_id),
 CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5),
 CONSTRAINT fk_review_target FOREIGN KEY (target_id) REFERENCES review_targets(id) ON DELETE CASCADE,
 CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_review_moderator FOREIGN KEY (moderated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS review_reports (
 id INT AUTO_INCREMENT PRIMARY KEY,
 review_id INT NOT NULL,
 user_id INT NOT NULL,
 reason ENUM('spam','offensive','fake','other') NOT NULL DEFAULT 'other',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_report_user_review (user_id, review_id),
 INDEX idx_report_review (review_id),
 CONSTRAINT fk_report_review FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE,
 CONSTRAINT fk_report_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(150) NOT NULL,
 ip VARCHAR(45) NOT NULL,
 attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_attempt_email (email, attempted_at),
 INDEX idx_attempt_ip (ip, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 actor_id INT NULL DEFAULT NULL,
 actor_name VARCHAR(50) NOT NULL DEFAULT 'system',
 action VARCHAR(40) NOT NULL,
 target_type VARCHAR(30) NOT NULL,
 target_id INT NULL DEFAULT NULL,
 details VARCHAR(255) NOT NULL DEFAULT '',
 ip VARCHAR(45) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_audit_created (created_at),
 CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO review_targets (name, type) VALUES
 ('Café de Tunis', 'business'),
 ('Festival de la ville', 'event'),
 ('Avenue Habib Bourguiba', 'place');
