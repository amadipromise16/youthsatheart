-- ============================================================================
-- Youths at Heart Corporation — MySQL / MariaDB Database Schema (Migration 001)
-- Compatible with MySQL 8.0+ and MariaDB 10.6+ (Hostinger Shared/Cloud Hosting)
-- Run via phpMyAdmin Import or mysql CLI after creating your database.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- 1. Newsletter Subscribers (Supports Double Opt-In & Hashed Unsubscribe Tokens)
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(254) NOT NULL,
  status ENUM('pending', 'subscribed', 'unsubscribed') NOT NULL DEFAULT 'pending',
  consent_given TINYINT(1) NOT NULL DEFAULT 0,
  consent_ip_hash CHAR(64) DEFAULT NULL,
  confirm_token_hash CHAR(64) DEFAULT NULL,
  confirm_expires_at DATETIME DEFAULT NULL,
  unsubscribe_token_hash CHAR(64) NOT NULL,
  confirmed_at DATETIME DEFAULT NULL,
  unsubscribed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_newsletter_email (email),
  KEY idx_newsletter_status (status),
  KEY idx_newsletter_confirm_token (confirm_token_hash),
  KEY idx_newsletter_unsub_token (unsubscribe_token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Inquiries (Contact, Programs, Volunteer, Partnership, Events, Book Club, Donations)
CREATE TABLE IF NOT EXISTS inquiries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  inquiry_type ENUM('contact', 'program', 'volunteer', 'partnership', 'event', 'donation', 'book_club') NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(254) NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  organization VARCHAR(180) DEFAULT NULL,
  subject VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  metadata_json JSON DEFAULT NULL,
  consent_given TINYINT(1) NOT NULL DEFAULT 0,
  ip_hash CHAR(64) DEFAULT NULL,
  status ENUM('new', 'reviewed', 'responded', 'archived') NOT NULL DEFAULT 'new',
  admin_notes TEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_inquiries_type_status (inquiry_type, status),
  KEY idx_inquiries_created (created_at),
  KEY idx_inquiries_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Community Events (Admin-Managed Verified Schedule)
CREATE TABLE IF NOT EXISTS events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(140) NOT NULL,
  title VARCHAR(200) NOT NULL,
  summary VARCHAR(320) NOT NULL,
  description TEXT NOT NULL,
  event_date DATE DEFAULT NULL,
  event_time VARCHAR(80) DEFAULT NULL,
  venue VARCHAR(220) NOT NULL DEFAULT 'Dallas–Fort Worth, Texas (Confirmed upon announcement)',
  accessibility_notes VARCHAR(300) DEFAULT 'Contact us in advance for accommodation requests.',
  image_path VARCHAR(255) DEFAULT 'assets/images/event.webp',
  capacity INT UNSIGNED DEFAULT NULL,
  registration_status ENUM('tba', 'open', 'closed', 'completed') NOT NULL DEFAULT 'tba',
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_events_slug (slug),
  KEY idx_events_published_status (is_published, registration_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Event Registrations (Linked to Confirmed Events, Prevents Duplicate Emails Per Event)
CREATE TABLE IF NOT EXISTS event_registrations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_id BIGINT UNSIGNED NOT NULL,
  attendee_name VARCHAR(150) NOT NULL,
  email VARCHAR(254) NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  party_size TINYINT UNSIGNED NOT NULL DEFAULT 1,
  is_guardian_submission TINYINT(1) NOT NULL DEFAULT 1,
  accessibility_needs VARCHAR(300) DEFAULT NULL,
  status ENUM('confirmed', 'waitlisted', 'cancelled') NOT NULL DEFAULT 'confirmed',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_event_reg_email (event_id, email),
  KEY idx_event_reg_status (event_id, status),
  CONSTRAINT fk_event_registrations_event
    FOREIGN KEY (event_id) REFERENCES events (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Verified Donation Transactions (Only Populated When Payment Provider Is Configured)
-- NOTE: Never stores raw card numbers, CVVs, or sensitive payment credentials.
CREATE TABLE IF NOT EXISTS donations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  provider ENUM('paystack', 'flutterwave') NOT NULL,
  reference VARCHAR(120) NOT NULL,
  donor_name VARCHAR(150) NOT NULL,
  donor_email VARCHAR(254) NOT NULL,
  amount_minor BIGINT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  status ENUM('initialized', 'verified', 'failed') NOT NULL DEFAULT 'initialized',
  verified_at DATETIME DEFAULT NULL,
  provider_payload_json JSON DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_donations_reference (reference),
  KEY idx_donations_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Authenticated Administrator Accounts (No Hardcoded Passwords)
CREATE TABLE IF NOT EXISTS admin_users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('super_admin', 'editor') NOT NULL DEFAULT 'editor',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  failed_login_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME DEFAULT NULL,
  last_login_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Administrative Audit Logs
CREATE TABLE IF NOT EXISTS admin_audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_user_id BIGINT UNSIGNED DEFAULT NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(80) DEFAULT NULL,
  entity_id BIGINT UNSIGNED DEFAULT NULL,
  ip_hash CHAR(64) DEFAULT NULL,
  details_json JSON DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_created (created_at),
  KEY idx_audit_admin (admin_user_id),
  CONSTRAINT fk_audit_admin_user
    FOREIGN KEY (admin_user_id) REFERENCES admin_users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Persistent Rate Limiting Table
CREATE TABLE IF NOT EXISTS rate_limits (
  bucket_key CHAR(64) NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 1,
  window_reset_at DATETIME NOT NULL,
  PRIMARY KEY (bucket_key),
  KEY idx_rate_window (window_reset_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed the verified signature event (Date/Venue honestly marked TBA until confirmed by leadership)
INSERT IGNORE INTO events
  (slug, title, summary, description, event_date, event_time, venue, accessibility_notes, image_path, capacity, registration_status, is_published)
VALUES
  (
    'annual-youth-award-dinner-forum',
    'Annual Youth Award Dinner & Forum',
    'A community gathering honoring contributions to human health in Dallas–Fort Worth and encouraging young people interested in medical careers.',
    'Youths at Heart Corporation hosts the Annual Youth Award Dinner & Forum to honor individuals making meaningful contributions to human health in Dallas–Fort Worth and to encourage young people considering careers in medicine, leadership, and community service. Confirmed date, venue, and registration windows will be published here once announced by the organization.',
    NULL,
    'To be announced',
    'Dallas–Fort Worth, Texas (Venue confirmed upon announcement)',
    'Contact Youths at Heart Corporation in advance for accessibility or accommodation requests.',
    'assets/images/event.webp',
    NULL,
    'tba',
    1
  );
