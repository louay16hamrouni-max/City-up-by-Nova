USE cityup;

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

INSERT IGNORE INTO review_targets (name, type) VALUES
 ('Café de Tunis', 'business'),
 ('Festival de la ville', 'event'),
 ('Avenue Habib Bourguiba', 'place');
