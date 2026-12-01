-- Run once in phpMyAdmin to update the existing Vertex database.
ALTER TABLE projects ADD COLUMN progress_status ENUM('not_started','in_progress','completed') NOT NULL DEFAULT 'not_started';
CREATE TABLE IF NOT EXISTS project_images (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id INT UNSIGNED NOT NULL,
 image_path VARCHAR(255) NOT NULL,
 caption VARCHAR(255) NOT NULL DEFAULT '',
 sort_order INT NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_project_images_project FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
