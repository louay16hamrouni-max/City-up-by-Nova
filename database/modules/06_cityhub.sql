CREATE TABLE IF NOT EXISTS cityhub_favorites (
 user_id INT NOT NULL, item_key VARCHAR(64) NOT NULL,
 PRIMARY KEY(user_id,item_key), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
