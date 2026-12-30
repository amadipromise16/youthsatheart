import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
export const BACKEND_ROOT = path.resolve(__dirname, '..');
export const SITE_ROOT = path.resolve(BACKEND_ROOT, '..');

function loadEnvFile() {
  const envPath = path.join(BACKEND_ROOT, '.env');
  if (!fs.existsSync(envPath)) return;
  const raw = fs.readFileSync(envPath, 'utf8');
  for (const line of raw.split(/\r?\n/)) {
    const trimmed = line.trim();
    if (!trimmed || trimmed.startsWith('#')) continue;
    const eq = trimmed.indexOf('=');
    if (eq <= 0) continue;
    const key = trimmed.slice(0, eq).trim();
    let val = trimmed.slice(eq + 1).trim();
    if (
      (val.startsWith('"') && val.endsWith('"')) ||
      (val.startsWith("'") && val.endsWith("'"))
    ) {
      val = val.slice(1, -1);
    }
    if (key && !(key in process.env)) {
      process.env[key] = val;
    }
  }
}

loadEnvFile();

function parseBool(val, fallback = false) {
  if (val === undefined || val === null || val === '') return fallback;
  return ['1', 'true', 'yes', 'on'].includes(String(val).trim().toLowerCase());
}

let ephemeralKey = null;
function getAppKey() {
  const configured = (process.env.APP_KEY || '').trim();
  if (configured && configured !== 'REPLACE_WITH_64_CHAR_RANDOM_HEX_SECRET') {
    return configured;
  }
  if (!ephemeralKey) {
    ephemeralKey = crypto.randomBytes(32).toString('hex');
  }
  return ephemeralKey;
}

export function getConfig() {
  const port = Number.parseInt(process.env.PORT || '3000', 10) || 3000;
  const nodeEnv = process.env.NODE_ENV || 'development';
  const defaultAppUrl = `http://127.0.0.1:${port}`;
  const rawOrigins = (
    process.env.ALLOWED_ORIGINS ||
    'https://amadipromise16.github.io,https://youthsatheart.org,https://www.youthsatheart.org'
  )
    .split(',')
    .map((s) => s.trim().replace(/\/+$/, ''))
    .filter(Boolean);

  const dbPathRaw = process.env.DB_PATH || path.join(BACKEND_ROOT, 'data', 'youthsatheart.sqlite');
  const dbPath =
    dbPathRaw === ':memory:'
      ? ':memory:'
      : path.isAbsolute(dbPathRaw)
        ? dbPathRaw
        : path.resolve(BACKEND_ROOT, dbPathRaw);

  return {
    nodeEnv,
    isProd: nodeEnv === 'production',
    port,
    trustProxy: parseBool(process.env.TRUST_PROXY, false),
    appName: process.env.APP_NAME || 'Youths at Heart Corporation',
    appUrl: (process.env.APP_URL || defaultAppUrl).replace(/\/+$/, ''),
    allowedOrigins: rawOrigins,
    appKey: getAppKey(),
    hasPersistentAppKey: Boolean(
      (process.env.APP_KEY || '').trim() &&
        process.env.APP_KEY.trim() !== 'REPLACE_WITH_64_CHAR_RANDOM_HEX_SECRET'
    ),
    dbPath,
    adminSetupToken: (process.env.ADMIN_SETUP_TOKEN || '').trim(),
    adminBootstrapName: (process.env.ADMIN_BOOTSTRAP_NAME || '').trim(),
    adminBootstrapEmail: (process.env.ADMIN_BOOTSTRAP_EMAIL || '').trim().toLowerCase(),
    adminBootstrapPassword: process.env.ADMIN_BOOTSTRAP_PASSWORD || '',
    adminNotificationEmail: (
      process.env.ADMIN_NOTIFICATION_EMAIL || 'youthatheart@gmail.com'
    ).trim(),
    orgPublicEmail: (process.env.ORG_PUBLIC_EMAIL || 'info@youthsatheart.org').trim(),
    mail: {
      driver: (process.env.MAIL_DRIVER || 'none').trim().toLowerCase(),
      fromAddress: (process.env.MAIL_FROM_ADDRESS || 'no-reply@youthsatheart.org').trim(),
      fromName: (process.env.MAIL_FROM_NAME || 'Youths at Heart Corporation').trim(),
      smtpHost: (process.env.SMTP_HOST || '').trim(),
      smtpPort: Number.parseInt(process.env.SMTP_PORT || '465', 10) || 465,
      smtpEncryption: (process.env.SMTP_ENCRYPTION || 'ssl').trim().toLowerCase(),
      smtpUsername: (process.env.SMTP_USERNAME || '').trim(),
      smtpPassword: process.env.SMTP_PASSWORD || '',
      resendApiKey: (process.env.RESEND_API_KEY || '').trim(),
      logPath:
        process.env.MAIL_LOG_PATH || path.join(BACKEND_ROOT, 'data', 'mail.log'),
    },
    newsletterDoubleOptIn: parseBool(process.env.NEWSLETTER_DOUBLE_OPT_IN, false),
    newsletterTokenTtlHours: Math.max(
      1,
      Number.parseInt(process.env.NEWSLETTER_TOKEN_TTL_HOURS || '48', 10) || 48
    ),
    servePublicSite: parseBool(process.env.SERVE_PUBLIC_SITE, false),
  };
}
