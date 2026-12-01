-- Run once in phpMyAdmin after the main schema is installed.
INSERT IGNORE INTO settings(setting_key,setting_value) VALUES ('company_tagline','Built on vision. Engineered to last.');
INSERT INTO services(title,slug,description,sort_order,active) VALUES
('Construction & Civil Works','construction-civil-works','From groundwork and foundations through structural work and finishing, we coordinate construction with attention to safety, quality and schedule.',1,1),
('Architectural Design','architectural-design','Design that considers function, context, detail and the people who will use the space.',2,1),
('Engineering & Planning','engineering-planning','Practical engineering and planning that supports sound decisions from the earliest stage.',3,1),
('Renovation & Fit-outs','renovation-fit-outs','Upgrade, reconfigure and renew spaces with a considered approach to existing conditions.',4,1)
ON DUPLICATE KEY UPDATE title=VALUES(title),description=VALUES(description),sort_order=VALUES(sort_order),active=VALUES(active);
