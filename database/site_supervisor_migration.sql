-- Site Supervisor workspace migration. Import once in phpMyAdmin after the team_members migration.
CREATE TABLE IF NOT EXISTS site_daily_reports (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id INT UNSIGNED NOT NULL,
 supervisor_id INT UNSIGNED NOT NULL,
 work_date DATE NOT NULL,
 workers_present INT UNSIGNED NOT NULL DEFAULT 0,
 work_completed TEXT NOT NULL,
 planned_work TEXT NOT NULL,
 delays TEXT NULL,
 notes TEXT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_site_reports_supervisor_date(supervisor_id, work_date),
 INDEX idx_site_reports_project(project_id),
 CONSTRAINT fk_site_reports_project FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE,
 CONSTRAINT fk_site_reports_supervisor FOREIGN KEY(supervisor_id) REFERENCES team_members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_issues (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id INT UNSIGNED NOT NULL,
 supervisor_id INT UNSIGNED NOT NULL,
 title VARCHAR(180) NOT NULL,
 description TEXT NOT NULL,
 priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
 status ENUM('open','in_progress','resolved') NOT NULL DEFAULT 'open',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_site_issues_supervisor(supervisor_id, status),
 INDEX idx_site_issues_project(project_id),
 CONSTRAINT fk_site_issues_project FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE,
 CONSTRAINT fk_site_issues_supervisor FOREIGN KEY(supervisor_id) REFERENCES team_members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_material_requests (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id INT UNSIGNED NOT NULL,
 supervisor_id INT UNSIGNED NOT NULL,
 item VARCHAR(180) NOT NULL,
 quantity VARCHAR(80) NOT NULL,
 needed_by DATE NULL,
 notes TEXT NULL,
 status ENUM('pending','approved','rejected','delivered') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_site_material_supervisor(supervisor_id, status),
 INDEX idx_site_material_project(project_id),
 CONSTRAINT fk_site_material_project FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE,
 CONSTRAINT fk_site_material_supervisor FOREIGN KEY(supervisor_id) REFERENCES team_members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
