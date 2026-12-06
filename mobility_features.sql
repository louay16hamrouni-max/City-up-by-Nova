-- Smart Mobility : fonctionnalites supplementaires (favoris, avis, alertes)
-- A importer APRES database/mobility_module.sql
USE cityup;

CREATE TABLE IF NOT EXISTS mobility_favorites (
 user_id INT NOT NULL,
 route_id INT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id, route_id),
 CONSTRAINT fk_mf_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_mf_route FOREIGN KEY (route_id) REFERENCES transport_routes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mobility_reviews (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 route_id INT NOT NULL,
 rating TINYINT UNSIGNED NOT NULL,
 comment VARCHAR(500) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_review_user_route (user_id, route_id),
 CONSTRAINT fk_mr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_mr_route FOREIGN KEY (route_id) REFERENCES transport_routes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- transport_id NULL = alerte generale (toutes les lignes)
CREATE TABLE IF NOT EXISTS mobility_alerts (
 id INT AUTO_INCREMENT PRIMARY KEY,
 transport_id INT NULL,
 title VARCHAR(100) NOT NULL,
 message VARCHAR(300) NOT NULL,
 severity ENUM('info','warning','critical') NOT NULL DEFAULT 'info',
 status ENUM('active','resolved') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_ma_transport FOREIGN KEY (transport_id) REFERENCES transports(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO mobility_alerts (id,transport_id,title,message,severity,status) VALUES
 (1,NULL,'Demo alert','Sample general notice: delays are possible during rush hours. Edit or resolve it in the back office.','info','active');
