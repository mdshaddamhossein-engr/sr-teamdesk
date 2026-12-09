-- Run once if admin_access_migration.sql was already applied before roles were added.
ALTER TABLE `admin_users`
  ADD COLUMN `role` enum('admin','employee') NOT NULL DEFAULT 'admin' AFTER `password_hash`;
