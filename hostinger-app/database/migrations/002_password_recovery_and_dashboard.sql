-- ============================================================================
-- Youths at Heart Corporation — MySQL / MariaDB Migration 002
-- Adds password recovery tokens, session revocation, notification logs,
-- and extended inquiry workflow statuses.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- 1. Add session revocation version & password change timestamp to admin_users
ALTER TABLE admin_users
  ADD COLUMN IF NOT EXISTS session_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER is_active,
  ADD COLUMN IF NOT EXISTS password_changed_at DATETIME DEFAULT NULL AFTER last_login_at;

-- 2. Extend inquiry statuses for full workflow (New, Under Review, Approved, Declined, Resolved)
ALTER TABLE inquiries
  MODIFY COLUMN status ENUM('new', 'under_review', 'approved', 'declined', 'resolved', 'reviewed', 'responded', 'archived') NOT NULL DEFAULT 'new';

-- 3. Single-use, time-limited password reset tokens (stored hashed only)
CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME DEFAULT NULL,
  ip_hash CHAR(64) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reset_token_hash (token_hash),
  KEY idx_reset_admin_exp (admin_user_id, expires_at),
  CONSTRAINT fk_reset_admin_user
    FOREIGN KEY (admin_user_id) REFERENCES admin_users (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Email notification delivery log (never stores passwords or reset tokens)
CREATE TABLE IF NOT EXISTS notification_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_type VARCHAR(80) NOT NULL,
  recipient_email VARCHAR(254) NOT NULL,
  subject VARCHAR(220) NOT NULL,
  entity_type VARCHAR(80) DEFAULT NULL,
  entity_id VARCHAR(64) DEFAULT NULL,
  status ENUM('sent', 'failed', 'unconfigured') NOT NULL DEFAULT 'sent',
  error_summary VARCHAR(255) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notif_created (created_at),
  KEY idx_notif_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
