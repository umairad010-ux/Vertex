-- Vertex Construction & Engineering
-- CONSOLIDATED DATABASE UPDATE for an EXISTING installation.
-- Back up your database first. Run this file ONCE in phpMyAdmin > select Vertex DB > SQL.
-- This script checks for existing columns/indexes before adding them.
-- It does NOT create an administrator account or set any passwords.

CREATE TABLE IF NOT EXISTS developers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  last_login DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  caption VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_project_images_project FOREIGN KEY (project_id)
    REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER //
CREATE PROCEDURE vertex_apply_consolidated_updates()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='projects' AND COLUMN_NAME='progress_status'
  ) THEN
    ALTER TABLE projects ADD COLUMN progress_status
      ENUM('not_started','in_progress','completed') NOT NULL DEFAULT 'not_started' AFTER status;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='testimonials' AND COLUMN_NAME='status'
  ) THEN
    ALTER TABLE testimonials ADD COLUMN status
      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER active;
    UPDATE testimonials SET status=CASE WHEN active=1 THEN 'approved' ELSE 'pending' END;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inquiries' AND COLUMN_NAME='ip_hash'
  ) THEN
    ALTER TABLE inquiries ADD COLUMN ip_hash CHAR(64) NULL AFTER message;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inquiries' AND INDEX_NAME='idx_inquiries_ip_created'
  ) THEN
    ALTER TABLE inquiries ADD INDEX idx_inquiries_ip_created (ip_hash, created_at);
  END IF;
END//
DELIMITER ;

CALL vertex_apply_consolidated_updates();
DROP PROCEDURE vertex_apply_consolidated_updates;

-- Central website settings. Existing values are preserved by INSERT IGNORE.
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('company_name','Vertex Construction & Engineering'),
('company_tagline','Built on vision. Engineered to last.'),
('company_logo_url',''),
('company_email',''),
('company_phone',''),
('company_address',''),
('whatsapp_number',''),
('hero_eyebrow',''),
('hero_title_line1',''),
('hero_title_line2',''),
('hero_description',''),
('hero_background_url',''),
('hero_primary_label',''),
('hero_primary_url',''),
('hero_secondary_label',''),
('carousel_1_image',''),
('carousel_1_title',''),
('carousel_1_caption',''),
('carousel_2_image',''),
('carousel_2_title',''),
('carousel_2_caption',''),
('carousel_3_image',''),
('carousel_3_title',''),
('carousel_3_caption',''),
('footer_text',''),
('facebook_url',''),
('instagram_url',''),
('linkedin_url','');

-- Seed the default service catalogue only when those slugs do not already exist.
INSERT IGNORE INTO services (title,slug,description,sort_order,active) VALUES
('Construction & Civil Works','construction-civil-works','From groundwork and foundations through structural work and finishing, we coordinate construction with attention to safety, quality and schedule.',1,1),
('Architectural Design','architectural-design','Design that considers function, context, detail and the people who will use the space.',2,1),
('Engineering & Planning','engineering-planning','Practical engineering and planning that supports sound decisions from the earliest stage.',3,1),
('Renovation & Fit-outs','renovation-fit-outs','Upgrade, reconfigure and renew spaces with a considered approach to existing conditions.',4,1);

-- Note: carousel/hero values are stored here for the settings editor.
-- The public homepage must also read/render these keys before they appear on the live site.
