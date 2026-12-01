-- Back up first. Use this to migrate an existing username admin table.
ALTER TABLE admins ADD COLUMN email VARCHAR(190) NULL AFTER id;
-- Set each administrator's actual email address before proceeding. Example for id=1:
UPDATE admins SET email='REPLACE_WITH_REAL_ADMIN_EMAIL' WHERE id=1;
-- Verify all emails are filled and unique, then run:
ALTER TABLE admins MODIFY email VARCHAR(190) NOT NULL;
ALTER TABLE admins ADD UNIQUE KEY uq_admin_email (email);
-- Leave username column in place; new login ignores it.
