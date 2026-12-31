-- CityUp: add the moderator reference used by review moderation.
-- Run this only if automatic schema preparation is unavailable.
USE cityup;
ALTER TABLE reviews
  ADD COLUMN moderated_by INT NULL DEFAULT NULL AFTER status;
