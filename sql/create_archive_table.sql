-- Run this in phpMyAdmin SQL tab
-- This creates the archive table for the Archive feature

USE companyx_pos;

CREATE TABLE IF NOT EXISTS archive (
  archive_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  record_type  ENUM('product','supplier','staff') NOT NULL,
  original_id  INT UNSIGNED NOT NULL,
  record_data  JSON NOT NULL,
  deleted_by   INT UNSIGNED NULL,
  deleted_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (deleted_by) REFERENCES staff(staff_id) ON DELETE SET NULL
);
