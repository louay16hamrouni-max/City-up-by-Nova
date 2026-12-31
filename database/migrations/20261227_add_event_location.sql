-- CityUp: add precise venue address and optional GPS coordinates to events.
-- Run once in phpMyAdmin after selecting the cityup database.
ALTER TABLE events
  ADD COLUMN address VARCHAR(255) NOT NULL DEFAULT '' AFTER city,
  ADD COLUMN latitude DECIMAL(10,7) NULL DEFAULT NULL AFTER address,
  ADD COLUMN longitude DECIMAL(10,7) NULL DEFAULT NULL AFTER latitude;

-- Preserve useful location text for events that already exist.
UPDATE events
SET address = CONCAT_WS(', ', NULLIF(venue, ''), NULLIF(city, ''))
WHERE address = '';
