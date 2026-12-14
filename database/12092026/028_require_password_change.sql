ALTER TABLE users ADD COLUMN require_password_change TINYINT(1) NOT NULL DEFAULT 0;
-- Set all existing students with the default password to require a change
UPDATE users SET require_password_change = 1 WHERE user_role = 'student'; 