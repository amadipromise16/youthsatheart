import fs from 'node:fs';
import path from 'node:path';
import { DatabaseSync } from 'node:sqlite';
import { getConfig } from './config.mjs';
import { hashPassword, isValidEmail, validatePasswordStrength } from './security.mjs';

let dbInstance = null;

const SCHEMA_SQL = `
PRAGMA journal_mode = WAL;
PRAGMA foreign_keys = ON;
PRAGMA busy_timeout = 5000;

-- 1. Administrator Accounts (starts empty; initialized via protected setup/CLI only)
CREATE TABLE IF NOT EXISTS admin_users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'super_admin' CHECK (role IN ('super_admin', 'editor')),
  is_active INTEGER NOT NULL DEFAULT 1,
  session_version INTEGER NOT NULL DEFAULT 1,
  failed_login_attempts INTEGER NOT NULL DEFAULT 0,
  locked_until TEXT DEFAULT NULL,
  last_login_at TEXT DEFAULT NULL,
  password_changed_at TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);

-- 2. Persistent Server-Side Admin Sessions
CREATE TABLE IF NOT EXISTS admin_sessions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  token_hash TEXT NOT NULL UNIQUE,
  csrf_token TEXT NOT NULL,
  admin_user_id INTEGER NOT NULL,
  session_version INTEGER NOT NULL DEFAULT 1,
  ip_hash TEXT DEFAULT NULL,
  user_agent TEXT DEFAULT NULL,
  expires_at TEXT NOT NULL,
  last_active_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_admin_sessions_user ON admin_sessions(admin_user_id);
CREATE INDEX IF NOT EXISTS idx_admin_sessions_exp ON admin_sessions(expires_at);

-- 3. Single-Use Time-Limited Password Reset Tokens (HMAC-SHA256 hashed only)
CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  admin_user_id INTEGER NOT NULL,
  token_hash TEXT NOT NULL UNIQUE,
  expires_at TEXT NOT NULL,
  used_at TEXT DEFAULT NULL,
  requested_ip_hash TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_pwd_reset_user ON password_reset_tokens(admin_user_id);

-- 4. Newsletter Subscribers (starts with 0 records)
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL UNIQUE,
  status TEXT NOT NULL DEFAULT 'subscribed' CHECK (status IN ('pending', 'subscribed', 'unsubscribed')),
  consent_given INTEGER NOT NULL DEFAULT 1,
  consent_ip_hash TEXT DEFAULT NULL,
  confirm_token_hash TEXT DEFAULT NULL,
  confirm_expires_at TEXT DEFAULT NULL,
  unsubscribe_token_hash TEXT NOT NULL,
  confirmed_at TEXT DEFAULT NULL,
  unsubscribed_at TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);
CREATE INDEX IF NOT EXISTS idx_sub_status ON newsletter_subscribers(status);
CREATE INDEX IF NOT EXISTS idx_sub_confirm ON newsletter_subscribers(confirm_token_hash);
CREATE INDEX IF NOT EXISTS idx_sub_unsub ON newsletter_subscribers(unsubscribe_token_hash);

-- 5. Volunteer Applications (preserves all volunteer form fields; starts empty)
CREATE TABLE IF NOT EXISTS volunteer_applications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  reference_code TEXT NOT NULL UNIQUE,
  full_name TEXT NOT NULL,
  email TEXT NOT NULL,
  phone TEXT DEFAULT NULL,
  interest TEXT NOT NULL,
  relevant_experience TEXT DEFAULT NULL,
  availability TEXT DEFAULT NULL,
  message TEXT NOT NULL,
  safeguarding_consent INTEGER NOT NULL DEFAULT 1,
  ip_hash TEXT DEFAULT NULL,
  idempotency_key TEXT DEFAULT NULL UNIQUE,
  status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'under_review', 'approved', 'declined')),
  admin_notes TEXT DEFAULT NULL,
  reviewed_at TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);
CREATE INDEX IF NOT EXISTS idx_vol_status_created ON volunteer_applications(status, created_at);

-- 6. Partnership Inquiries (preserves all partnership form fields; starts empty)
CREATE TABLE IF NOT EXISTS partnership_inquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  reference_code TEXT NOT NULL UNIQUE,
  organization TEXT NOT NULL,
  contact_name TEXT NOT NULL,
  email TEXT NOT NULL,
  organization_type TEXT NOT NULL,
  message TEXT NOT NULL,
  consent_given INTEGER NOT NULL DEFAULT 1,
  ip_hash TEXT DEFAULT NULL,
  idempotency_key TEXT DEFAULT NULL UNIQUE,
  status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'under_review', 'approved', 'declined', 'resolved')),
  admin_notes TEXT DEFAULT NULL,
  reviewed_at TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);
CREATE INDEX IF NOT EXISTS idx_ptr_status_created ON partnership_inquiries(status, created_at);

-- 7. Program Inquiries (preserves all program inquiry fields; starts empty)
CREATE TABLE IF NOT EXISTS program_inquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  reference_code TEXT NOT NULL UNIQUE,
  parent_or_adult_name TEXT NOT NULL,
  email TEXT NOT NULL,
  program_topic TEXT NOT NULL,
  age_group TEXT DEFAULT NULL,
  message TEXT NOT NULL,
  consent_given INTEGER NOT NULL DEFAULT 1,
  ip_hash TEXT DEFAULT NULL,
  idempotency_key TEXT DEFAULT NULL UNIQUE,
  status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'under_review', 'resolved')),
  admin_notes TEXT DEFAULT NULL,
  reviewed_at TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);
CREATE INDEX IF NOT EXISTS idx_prg_status_created ON program_inquiries(status, created_at);

-- 8. Contact Messages (preserves all contact form fields; starts empty)
CREATE TABLE IF NOT EXISTS contact_messages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  reference_code TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  email TEXT NOT NULL,
  topic TEXT NOT NULL,
  message TEXT NOT NULL,
  consent_given INTEGER NOT NULL DEFAULT 1,
  ip_hash TEXT DEFAULT NULL,
  idempotency_key TEXT DEFAULT NULL UNIQUE,
  status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'under_review', 'resolved')),
  admin_notes TEXT DEFAULT NULL,
  reviewed_at TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);
CREATE INDEX IF NOT EXISTS idx_msg_status_created ON contact_messages(status, created_at);

-- 9. Event Inquiries (preserves all event inquiry fields; starts empty)
CREATE TABLE IF NOT EXISTS event_inquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  reference_code TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  email TEXT NOT NULL,
  topic TEXT NOT NULL,
  message TEXT NOT NULL,
  consent_given INTEGER NOT NULL DEFAULT 1,
  ip_hash TEXT DEFAULT NULL,
  idempotency_key TEXT DEFAULT NULL UNIQUE,
  status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'under_review', 'resolved')),
  admin_notes TEXT DEFAULT NULL,
  reviewed_at TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);
CREATE INDEX IF NOT EXISTS idx_evt_status_created ON event_inquiries(status, created_at);

-- 10. Donation Inquiries (preserves all donation inquiry fields; starts empty)
CREATE TABLE IF NOT EXISTS donation_inquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  reference_code TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  email TEXT NOT NULL,
  topic TEXT NOT NULL,
  message TEXT NOT NULL,
  consent_given INTEGER NOT NULL DEFAULT 1,
  ip_hash TEXT DEFAULT NULL,
  idempotency_key TEXT DEFAULT NULL UNIQUE,
  status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'under_review', 'resolved')),
  admin_notes TEXT DEFAULT NULL,
  reviewed_at TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);
CREATE INDEX IF NOT EXISTS idx_don_status_created ON donation_inquiries(status, created_at);

-- 11. Email Notification Delivery Log (records delivery result without secrets)
CREATE TABLE IF NOT EXISTS notification_logs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  event_type TEXT NOT NULL,
  entity_type TEXT DEFAULT NULL,
  entity_id TEXT DEFAULT NULL,
  recipient_email TEXT NOT NULL,
  subject TEXT NOT NULL,
  provider TEXT NOT NULL,
  status TEXT NOT NULL CHECK (status IN ('sent', 'failed', 'unconfigured')),
  error_summary TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);
CREATE INDEX IF NOT EXISTS idx_notif_created ON notification_logs(created_at);

-- 12. Administrative Audit Log
CREATE TABLE IF NOT EXISTS admin_audit_logs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  admin_user_id INTEGER DEFAULT NULL,
  action TEXT NOT NULL,
  entity_type TEXT DEFAULT NULL,
  entity_id TEXT DEFAULT NULL,
  ip_hash TEXT DEFAULT NULL,
  details_json TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
  FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_audit_created ON admin_audit_logs(created_at);

-- 13. Persistent Rate Limiting Table
CREATE TABLE IF NOT EXISTS rate_limits (
  bucket_key TEXT PRIMARY KEY,
  attempts INTEGER NOT NULL DEFAULT 1,
  window_reset_ts INTEGER NOT NULL
);
`;

export function openDatabase(customPath = null) {
  const cfg = getConfig();
  const dbPath = customPath || cfg.dbPath;
  if (dbPath !== ':memory:') {
    fs.mkdirSync(path.dirname(dbPath), { recursive: true });
  }
  const db = new DatabaseSync(dbPath);
  db.exec(SCHEMA_SQL);

  // Optional one-time server bootstrap from private environment variables ONLY if 0 admins exist
  const adminCount = Number(db.prepare('SELECT COUNT(*) AS c FROM admin_users').get().c);
  if (
    adminCount === 0 &&
    cfg.adminBootstrapEmail &&
    cfg.adminBootstrapPassword &&
    isValidEmail(cfg.adminBootstrapEmail)
  ) {
    const check = validatePasswordStrength(cfg.adminBootstrapPassword);
    if (check.ok) {
      db.prepare(
        `INSERT INTO admin_users (name, email, password_hash, role, is_active)
         VALUES (?, ?, ?, 'super_admin', 1)`
      ).run(
        cfg.adminBootstrapName || 'Youths at Heart Administrator',
        cfg.adminBootstrapEmail.toLowerCase(),
        hashPassword(cfg.adminBootstrapPassword)
      );
      console.log(`[bootstrap] Initialized administrator account for ${cfg.adminBootstrapEmail}.`);
    } else {
      console.error('[bootstrap] Skipped ADMIN_BOOTSTRAP_PASSWORD because it did not meet password policy.');
    }
  }

  return db;
}

export function getDb() {
  if (!dbInstance) {
    dbInstance = openDatabase();
  }
  return dbInstance;
}

export function resetDbForTests(db) {
  if (dbInstance && dbInstance !== db) {
    try {
      dbInstance.close();
    } catch {}
  }
  dbInstance = db;
}
