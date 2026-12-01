-- Run once in phpMyAdmin to enable contact-form rate limiting on an existing database.
ALTER TABLE inquiries ADD COLUMN ip_hash CHAR(64) NULL AFTER message;
ALTER TABLE inquiries ADD INDEX idx_inquiries_ip_created (ip_hash, created_at);
