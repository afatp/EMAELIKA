ALTER TABLE ema_admins ADD COLUMN IF NOT EXISTS role ENUM('super_admin','master') NOT NULL DEFAULT 'super_admin';
UPDATE ema_admins SET role='master' WHERE BINARY LOWER(email)='kofs@daus.com';
