import crypto from 'node:crypto';
import { getConfig } from './config.mjs';

const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const PHONE_RE = /^[0-9+\-().\s]{7,25}$/;

export function isValidEmail(email) {
  return typeof email === 'string' && email.length <= 254 && EMAIL_RE.test(email.trim());
}

export function isValidPhone(phone) {
  if (!phone) return true;
  return typeof phone === 'string' && PHONE_RE.test(phone.trim());
}

export function cleanText(val, maxLen = 1000) {
  return String(val ?? '')
    .replace(/\u0000/g, '')
    .trim()
    .slice(0, maxLen);
}

export function isAccepted(val) {
  if (val === true || val === 1) return true;
  const s = String(val ?? '').trim().toLowerCase();
  return s === '1' || s === 'true' || s === 'on' || s === 'yes';
}

export function generateToken(bytes = 32) {
  return crypto.randomBytes(bytes).toString('hex');
}

export function hashToken(rawToken) {
  const { appKey } = getConfig();
  return crypto.createHmac('sha256', appKey).update(String(rawToken)).digest('hex');
}

export function hashIp(ip) {
  const { appKey } = getConfig();
  return crypto.createHmac('sha256', appKey).update(String(ip || '0.0.0.0')).digest('hex');
}

export function getClientIp(req) {
  const cfg = getConfig();
  if (cfg.trustProxy) {
    const fwd = req.headers['x-forwarded-for'];
    if (typeof fwd === 'string' && fwd.trim()) {
      return fwd.split(',')[0].trim();
    }
  }
  return req.socket?.remoteAddress || '127.0.0.1';
}

export function isHttpsRequest(req) {
  if (req.socket?.encrypted) return true;
  const proto = String(req.headers['x-forwarded-proto'] || '').toLowerCase();
  return proto === 'https';
}

export function hashPassword(plainPassword) {
  const salt = crypto.randomBytes(16).toString('hex');
  const derived = crypto
    .scryptSync(String(plainPassword), salt, 64, { N: 16384, r: 8, p: 1 })
    .toString('hex');
  return `scrypt$16384$8$1$${salt}$${derived}`;
}

export function verifyPassword(plainPassword, storedHash) {
  if (typeof plainPassword !== 'string' || typeof storedHash !== 'string') return false;
  const parts = storedHash.split('$');
  if (parts.length !== 6 || parts[0] !== 'scrypt') return false;
  const N = Number.parseInt(parts[1], 10);
  const r = Number.parseInt(parts[2], 10);
  const p = Number.parseInt(parts[3], 10);
  const salt = parts[4];
  const expectedHex = parts[5];
  if (!N || !r || !p || !salt || !expectedHex) return false;
  try {
    const derived = crypto.scryptSync(plainPassword, salt, 64, { N, r, p });
    const expected = Buffer.from(expectedHex, 'hex');
    if (derived.length !== expected.length) return false;
    return crypto.timingSafeEqual(derived, expected);
  } catch {
    return false;
  }
}

export function validatePasswordStrength(password) {
  const errors = [];
  const pw = String(password || '');
  if (pw.length < 10) {
    errors.push('Password must be at least 10 characters long.');
  }
  if (pw.length > 128) {
    errors.push('Password must be 128 characters or fewer.');
  }
  if (!/[A-Z]/.test(pw)) {
    errors.push('Password must include at least one uppercase letter.');
  }
  if (!/[a-z]/.test(pw)) {
    errors.push('Password must include at least one lowercase letter.');
  }
  if (!/[0-9]/.test(pw)) {
    errors.push('Password must include at least one number.');
  }
  if (!/[^A-Za-z0-9]/.test(pw)) {
    errors.push('Password must include at least one symbol (e.g. @, #, !, $).');
  }
  const normalized = pw.toLowerCase().replace(/\s+/g, '');
  if (
    normalized === 'youthatheart' ||
    normalized === 'youthsatheart' ||
    normalized === 'password123!' ||
    normalized === 'admin12345!'
  ) {
    errors.push('Password is too predictable. Choose a stronger unique password.');
  }
  return { ok: errors.length === 0, errors };
}

export function timingSafeEqualStr(a, b) {
  const ba = Buffer.from(String(a || ''), 'utf8');
  const bb = Buffer.from(String(b || ''), 'utf8');
  if (ba.length !== bb.length || ba.length === 0) return false;
  return crypto.timingSafeEqual(ba, bb);
}

export function checkRateLimit(db, action, maxAttempts, windowSeconds, identifier) {
  const bucketKey = crypto
    .createHash('sha256')
    .update(`${action}|${hashIp(identifier)}`)
    .digest('hex');
  const nowSec = Math.floor(Date.now() / 1000);
  const row = db
    .prepare('SELECT attempts, window_reset_ts FROM rate_limits WHERE bucket_key = ?')
    .get(bucketKey);

  if (!row || Number(row.window_reset_ts) <= nowSec) {
    db.prepare(
      `INSERT INTO rate_limits (bucket_key, attempts, window_reset_ts)
       VALUES (?, 1, ?)
       ON CONFLICT(bucket_key) DO UPDATE SET attempts = 1, window_reset_ts = excluded.window_reset_ts`
    ).run(bucketKey, nowSec + windowSeconds);
    return { allowed: true, remaining: maxAttempts - 1 };
  }

  const attempts = Number(row.attempts);
  if (attempts >= maxAttempts) {
    return {
      allowed: false,
      remaining: 0,
      retryAfterSec: Math.max(1, Number(row.window_reset_ts) - nowSec),
    };
  }

  db.prepare('UPDATE rate_limits SET attempts = attempts + 1 WHERE bucket_key = ?').run(bucketKey);
  return { allowed: true, remaining: Math.max(0, maxAttempts - attempts - 1) };
}

export function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export function csvCell(value) {
  let s = String(value ?? '').replace(/\r?\n/g, ' ');
  // Prevent CSV formula injection in spreadsheet apps
  if (/^[=+\-@\t\r]/.test(s)) {
    s = "'" + s;
  }
  return `"${s.replace(/"/g, '""')}"`;
}

export function parseCookies(req) {
  const header = req.headers.cookie || '';
  const out = {};
  for (const part of header.split(';')) {
    const idx = part.indexOf('=');
    if (idx <= 0) continue;
    const key = part.slice(0, idx).trim();
    const val = part.slice(idx + 1).trim();
    if (key) out[key] = decodeURIComponent(val);
  }
  return out;
}

export function formatCookie(name, value, opts = {}) {
  const parts = [`${name}=${encodeURIComponent(value)}`];
  parts.push(`Path=${opts.path || '/'}`);
  if (opts.maxAge !== undefined) parts.push(`Max-Age=${Math.floor(opts.maxAge)}`);
  if (opts.httpOnly !== false) parts.push('HttpOnly');
  parts.push(`SameSite=${opts.sameSite || 'Lax'}`);
  if (opts.secure) parts.push('Secure');
  return parts.join('; ');
}

export function applySecurityHeaders(req, res, { isAdmin = false } = {}) {
  res.setHeader('X-Content-Type-Options', 'nosniff');
  res.setHeader('X-Frame-Options', 'DENY');
  res.setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
  res.setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
  res.setHeader(
    'Content-Security-Policy',
    "default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'unsafe-inline'; form-action 'self'; base-uri 'self'; frame-ancestors 'none';"
  );
  if (isHttpsRequest(req)) {
    res.setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
  }
  if (isAdmin) {
    res.setHeader('X-Robots-Tag', 'noindex, nofollow');
    res.setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    res.setHeader('Pragma', 'no-cache');
  }
}

export function applyPublicCors(req, res) {
  const origin = String(req.headers.origin || '').trim().replace(/\/+$/, '');
  if (!origin) return true;
  const cfg = getConfig();
  const isLocal =
    /^http:\/\/(127\.0\.0\.1|localhost)(:\d+)?$/.test(origin) && !cfg.isProd;
  if (cfg.allowedOrigins.includes(origin) || isLocal) {
    res.setHeader('Access-Control-Allow-Origin', origin);
    res.setHeader('Vary', 'Origin');
    res.setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    res.setHeader(
      'Access-Control-Allow-Headers',
      'Content-Type, Accept, X-Idempotency-Key'
    );
    return true;
  }
  return false;
}
