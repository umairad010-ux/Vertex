-- Run this migration once in phpMyAdmin on your existing Vertex database.
ALTER TABLE projects ADD COLUMN media_type ENUM('upload','url','iframe') NOT NULL DEFAULT 'upload' AFTER cover_image;
ALTER TABLE projects ADD COLUMN media_url TEXT NULL AFTER media_type;
