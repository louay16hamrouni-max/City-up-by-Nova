-- CityUp Events & Activities: isolate activity bookings from the legacy reservations table.
-- Safe to import more than once; does not alter or delete the existing reservations table.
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
