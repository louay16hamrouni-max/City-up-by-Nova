-- Module Events & Activities (Chiraz)
-- 1 Event --(N)--> Activity --(N)--> Reservation <--(N)-- User

CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  category ENUM('festival','music','workshop','sport','culture','food','tour','family') NOT NULL DEFAULT 'culture',
  description TEXT NOT NULL,
  venue VARCHAR(120) NOT NULL,
  city VARCHAR(80) NOT NULL DEFAULT 'Tunis',
  address VARCHAR(255) NOT NULL DEFAULT '',
  latitude DECIMAL(10,7) NULL DEFAULT NULL,
  longitude DECIMAL(10,7) NULL DEFAULT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  cover_image VARCHAR(120) NULL DEFAULT NULL,
  status ENUM('draft','published','cancelled') NOT NULL DEFAULT 'published',
  featured TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_events_start (starts_at),
  INDEX idx_events_status (status, category),
  CONSTRAINT fk_events_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  capacity INT NOT NULL DEFAULT 20,
  price DECIMAL(10,3) NOT NULL DEFAULT 0,
  max_per_booking TINYINT NOT NULL DEFAULT 4,
  status ENUM('open','closed','cancelled') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_activities_event (event_id, starts_at),
  CONSTRAINT fk_activities_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Keep event/activity bookings separate from the legacy reservations table
-- used by the seances module (nombre_places, statut, prix_total).
CREATE TABLE IF NOT EXISTS activity_reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(14) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  activity_id INT NOT NULL,
  seats TINYINT NOT NULL DEFAULT 1,
  total_price DECIMAL(10,3) NOT NULL DEFAULT 0,
  status ENUM('confirmed','waitlisted','cancelled','checked_in','no_show') NOT NULL DEFAULT 'confirmed',
  note VARCHAR(200) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_at DATETIME NULL DEFAULT NULL,
  checked_in_at DATETIME NULL DEFAULT NULL,
  INDEX idx_activity_res_user (user_id, status),
  INDEX idx_activity_res_activity (activity_id, status),
  CONSTRAINT fk_activity_res_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_activity_res_activity FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS event_saves (
  user_id INT NOT NULL,
  event_id INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, event_id),
  CONSTRAINT fk_saves_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_saves_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;
