-- Run ONCE in phpMyAdmin against the existing Vertex database.
-- Adds moderation status. Existing published testimonials remain approved.
ALTER TABLE testimonials
  ADD COLUMN status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER active;

UPDATE testimonials
SET status = CASE WHEN active=1 THEN 'approved' ELSE 'pending' END;
