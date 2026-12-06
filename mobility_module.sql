-- Smart Mobility & Transport Management
-- A importer APRES database/schema.sql (la table users doit exister).
USE cityup;

CREATE TABLE IF NOT EXISTS transports (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(80) NOT NULL,
 type ENUM('bus','metro','train','louage','taxi') NOT NULL,
 operator VARCHAR(80) NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transport_routes (
 id INT AUTO_INCREMENT PRIMARY KEY,
 transport_id INT NOT NULL,
 origin VARCHAR(80) NOT NULL,
 destination VARCHAR(80) NOT NULL,
 distance_km DECIMAL(7,1) NOT NULL,
 duration_min SMALLINT UNSIGNED NOT NULL,
 fare DECIMAL(8,3) NOT NULL,
 INDEX idx_route_search (origin, destination),
 CONSTRAINT fk_route_transport FOREIGN KEY (transport_id) REFERENCES transports(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Departures / schedules ("Transportation")
CREATE TABLE IF NOT EXISTS transportations (
 id INT AUTO_INCREMENT PRIMARY KEY,
 route_id INT NOT NULL,
 departure_time TIME NOT NULL,
 days ENUM('daily','weekdays','weekends') NOT NULL DEFAULT 'daily',
 capacity SMALLINT UNSIGNED NOT NULL,
 CONSTRAINT fk_dep_route FOREIGN KEY (route_id) REFERENCES transport_routes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS parkings (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(80) NOT NULL,
 address VARCHAR(150) NOT NULL,
 total_spaces INT UNSIGNED NOT NULL,
 available_spaces INT UNSIGNED NOT NULL,
 hourly_rate DECIMAL(6,3) NOT NULL,
 status ENUM('open','closed') NOT NULL DEFAULT 'open'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mobility_bookings (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 transportation_id INT NOT NULL,
 travel_date DATE NOT NULL,
 seats TINYINT UNSIGNED NOT NULL,
 total_price DECIMAL(10,3) NOT NULL,
 status ENUM('confirmed','cancelled','completed') NOT NULL DEFAULT 'confirmed',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_booking_dep_date (transportation_id, travel_date),
 CONSTRAINT fk_mb_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_mb_dep FOREIGN KEY (transportation_id) REFERENCES transportations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Donnees d'exemple (a modifier depuis le back office : tarifs et horaires fictifs)
INSERT IGNORE INTO transports (id,name,type,operator) VALUES
 (1,'Bus Tunis Centre - Ariana','bus','Bus operator'),
 (2,'Light Metro Line 4','metro','Metro operator'),
 (3,'Louage Tunis - Sousse','louage','Louage station'),
 (4,'City Taxi Tunis','taxi','Taxi union'),
 (5,'TGM Tunis - La Marsa','train','Rail operator');

INSERT IGNORE INTO transport_routes (id,transport_id,origin,destination,distance_km,duration_min,fare) VALUES
 (1,1,'Tunis Marine','Ariana',9.5,35,0.800),
 (2,2,'Tunis Marine','Ben Arous',12.0,30,0.900),
 (3,3,'Tunis','Sousse',140.0,120,14.000),
 (4,4,'Tunis Centre','Tunis-Carthage Airport',8.0,20,9.000),
 (5,5,'Tunis Marine','La Marsa',19.0,35,0.800),
 (6,3,'Tunis','Hammamet',65.0,60,8.000);

INSERT IGNORE INTO transportations (id,route_id,departure_time,days,capacity) VALUES
 (1,1,'07:00:00','daily',50),(2,1,'12:30:00','daily',50),(3,1,'18:00:00','weekdays',50),
 (4,2,'06:30:00','daily',200),(5,2,'14:00:00','daily',200),
 (6,3,'06:00:00','daily',8),(7,3,'10:00:00','daily',8),(8,3,'16:00:00','daily',8),
 (9,4,'08:00:00','daily',4),(10,4,'20:00:00','daily',4),
 (11,5,'07:15:00','daily',300),(12,5,'17:45:00','weekdays',300),
 (13,6,'09:00:00','daily',8),(14,6,'15:00:00','weekends',8);

INSERT IGNORE INTO parkings (id,name,address,total_spaces,available_spaces,hourly_rate) VALUES
 (1,'Parking Habib Bourguiba','Avenue Habib Bourguiba, Tunis',300,112,1.500),
 (2,'Parking Lafayette','Rue de Marseille, Tunis',180,41,1.200),
 (3,'Parking Aeroport Tunis-Carthage','Tunis-Carthage Airport',900,534,2.000),
 (4,'Parking Centre Urbain Nord','Centre Urbain Nord, Tunis',420,0,1.000),
 (5,'Parking La Marsa Plage','La Marsa',250,87,1.000);
