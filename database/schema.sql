-- Vertex Construction & Engineering fresh schema. Import using phpMyAdmin.
CREATE TABLE IF NOT EXISTS admins (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,email VARCHAR(190) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,last_login TIMESTAMP NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Run this once in phpMyAdmin on the existing Vertex database.
CREATE TABLE IF NOT EXISTS team_members (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role VARCHAR(40) NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 last_login TIMESTAMP NULL,
 INDEX idx_team_members_role(role),
 INDEX idx_team_members_active(active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(180) NOT NULL,slug VARCHAR(180) NOT NULL UNIQUE,description TEXT NOT NULL,sort_order INT NOT NULL DEFAULT 0,active TINYINT(1) NOT NULL DEFAULT 1,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS projects (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(200) NOT NULL,slug VARCHAR(200) NOT NULL UNIQUE,category VARCHAR(100) NOT NULL DEFAULT '',location VARCHAR(180) NOT NULL DEFAULT '',description TEXT NOT NULL,cover_image VARCHAR(255) NOT NULL DEFAULT '',media_type ENUM('upload','url','iframe') NOT NULL DEFAULT 'upload',media_url TEXT NULL,status ENUM('draft','published') NOT NULL DEFAULT 'draft',progress_status ENUM('not_started','in_progress','completed') NOT NULL DEFAULT 'not_started',featured TINYINT(1) NOT NULL DEFAULT 0,completion_date DATE NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,INDEX idx_projects_status(status),INDEX idx_projects_featured(featured)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS project_images (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,project_id INT UNSIGNED NOT NULL,image_path VARCHAR(255) NOT NULL,caption VARCHAR(255) NOT NULL DEFAULT '',sort_order INT NOT NULL DEFAULT 0,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,CONSTRAINT fk_project_images_project FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS inquiries (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,contact VARCHAR(180) NOT NULL,project_type VARCHAR(120) NOT NULL DEFAULT '',message TEXT NOT NULL,ip_hash CHAR(64) NULL,status ENUM('new','contacted','closed') NOT NULL DEFAULT 'new',created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX idx_inquiries_status(status),INDEX idx_inquiries_created(created_at),INDEX idx_inquiries_ip_created(ip_hash,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS testimonials (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,client_name VARCHAR(150) NOT NULL,client_role VARCHAR(150) NOT NULL DEFAULT '',quote TEXT NOT NULL,active TINYINT(1) NOT NULL DEFAULT 0,status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',sort_order INT NOT NULL DEFAULT 0,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS settings (setting_key VARCHAR(100) PRIMARY KEY,setting_value TEXT NOT NULL,updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO settings(setting_key,setting_value) VALUES ('company_name','Vertex Construction & Engineering'),('company_email',''),('company_phone',''),('company_address',''),('whatsapp_number','');
