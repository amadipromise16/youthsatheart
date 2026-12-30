# Youths at Heart Corporation — Production Backend & Private Admin Dashboard

Zero-dependency **Node.js 24+** backend API, persistent **SQLite (WAL mode)** database, **email notification engine** (SMTP STARTTLS/SSL or Resend API), and private **`/admin/`** dashboard with secure password management and email account recovery.

> **Important Security Notice**
> - Never commit `.env`, database files (`data/*.sqlite*`), passwords, SMTP app passwords, or API keys to Git.
> - Production databases start with **0 submissions** across every category. Never insert fake records into production.
> - All private admin pages (`/admin/*`) and endpoints (`/api/admin/*`) enforce server-side session authentication, CSRF tokens, rate limiting, and `Cache-Control: no-store`.

---

## 1. Architecture Overview

| Component | Technology | Why Selected |
|---|---|---|
| Public Website Frontend | Static HTML / CSS / Vanilla JS (GitHub Pages) | Preserves existing Youths at Heart Corporation site, gallery, and GitHub Pages compatibility |
| Backend Runtime & API | Node.js 24 (`node:http`, `node:crypto`, `node:tls`) | Zero third-party npm dependencies, small container footprint, easy deployment on Railway/Render/Fly/VPS |
| Persistent Database | SQLite via built-in `node:sqlite` (`WAL` mode + foreign keys) | Real server-side persistence across sessions & devices with repeatable schema bootstrap, zero external DB service required (mount persistent volume in production) |
| Email Delivery | SMTP (Gmail App Password, Hostinger SMTP, Brevo, Postmark, etc.) or Resend HTTPS API | Works reliably with `youthatheart@gmail.com` or `info@youthsatheart.org`; logs delivery status without losing submissions if mail fails |
| Alternative PHP Hosting | `hostinger-app/` (PHP 8.x + MySQL) | Full feature parity for direct deployment on Hostinger shared hosting (`youthsatheart.org`) |

---

## 2. Database Schema & Migrations

Tables are automatically created and migrated idempotently on server startup (`backend/src/db.mjs`):

1. `admin_users` — administrator accounts (`scrypt` salted password hashes, lockout counters, `session_version`)
2. `admin_sessions` — server-side session tokens (HMAC-SHA256 hashed), per-session CSRF tokens, idle & absolute timeouts
3. `password_reset_tokens` — single-use, 30-minute expiring, HMAC-SHA256 hashed recovery tokens
4. `newsletter_subscribers` — unique email, status (`subscribed` / `pending` / `unsubscribed`), consent timestamp, confirm & unsubscribe token hashes
5. `volunteer_applications` — dedicated table preserving all volunteer fields + safeguarding consent
6. `partnership_inquiries` — dedicated table preserving organization, contact name, organization type, and collaboration details
7. `program_inquiries` — dedicated table preserving parent/adult name, program topic, and optional age group
8. `contact_messages` — dedicated table preserving name, email, subject topic, and message
9. `event_inquiries` — dedicated table preserving event interest inquiries
10. `donation_inquiries` — dedicated table preserving donation & sponsorship inquiries
11. `notification_logs` — email delivery status (`sent` / `failed` / `unconfigured`), never storing passwords or reset tokens
12. `admin_audit_logs` — audit trail of logins, failed logins, password changes/resets, status updates, and deletions
13. `rate_limits` — persistent DB-backed sliding window rate limiting

All submission tables start with **0 records**.

---

## 3. Required Environment Variables

Copy `backend/.env.example` to `backend/.env` (locally) or configure these variables privately in your hosting dashboard (e.g., Railway Variables):

| Variable | Required | Purpose |
|---|---|---|
| `PORT` | Yes (default `3000`) | HTTP listen port |
| `TRUST_PROXY` | Yes (`true` behind Railway/proxy) | Trusts `X-Forwarded-Proto` & `X-Forwarded-For` from reverse proxy |
| `APP_URL` | Yes | Public HTTPS URL of this backend (used in password-reset links & admin links in notification emails), e.g. `https://youthsatheart-api.up.railway.app` |
| `ALLOWED_ORIGINS` | Yes | Comma-separated CORS allowlist for public forms, e.g. `https://amadipromise16.github.io,https://youthsatheart.org` |
| `APP_KEY` | **Yes** | 64-char random hex secret (`node -e "console.log(require('crypto').randomBytes(32).toString('hex'))"`) used for HMAC token/IP hashing |
| `DB_PATH` | Yes | Path to SQLite DB file on persistent storage (e.g. `/data/youthsatheart.sqlite` on a Railway Volume) |
| `ADMIN_NOTIFICATION_EMAIL` | Yes | Verified staff notification recipient (e.g. `youthatheart@gmail.com`) |
| `MAIL_DRIVER` | Yes | `smtp`, `resend`, `none`, or `log` (dev/testing only) |
| `MAIL_FROM_ADDRESS` | Yes (when mail active) | Sender email address (for Gmail SMTP, must match `SMTP_USERNAME`, e.g. `youthatheart@gmail.com`) |
| `MAIL_FROM_NAME` | Optional | Display sender name (`Youths at Heart Corporation`) |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`, `SMTP_USERNAME`, `SMTP_PASSWORD` | When `MAIL_DRIVER=smtp` | SMTP credentials (for Gmail: `smtp.gmail.com`, port `465`, `SMTP_ENCRYPTION=ssl`, `SMTP_USERNAME=youthatheart@gmail.com`, `SMTP_PASSWORD=<16-char Gmail App Password>`) |
| `RESEND_API_KEY` | When `MAIL_DRIVER=resend` | Resend API key (requires verified sending domain) |
| `ADMIN_SETUP_TOKEN` | One-time setup | Random secret token required to unlock `/admin/setup` once; remove after creating the first admin |
| `NEWSLETTER_DOUBLE_OPT_IN` | Optional (`false` default) | Set `true` to require email confirmation clicks before subscribers become active |

---

## 4. Secure Administrator Account Initialization

Never hardcode your administrator password in source code or GitHub. Choose one of these two protected setup methods:

### Method A: Protected One-Time Web Setup (`/admin/setup`)
1. Generate a random setup token and set `ADMIN_SETUP_TOKEN` in your hosting environment variables.
2. Open `https://<your-backend-url>/admin/setup`.
3. Enter your setup token, administrator name, email (`youthatheart@gmail.com`), and choose your strong password directly in the form.
4. Once created, `/admin/setup` is **permanently disabled** automatically. Delete `ADMIN_SETUP_TOKEN` from your environment variables afterward.

### Method B: Server CLI Setup (SSH / Railway Shell)
```bash
node backend/src/setup-admin.mjs --name "Youths at Heart Admin" --email "youthatheart@gmail.com"
```
The CLI prompts interactively for your password without echoing it to the terminal or storing it in shell history.

---

## 5. Connecting the Live GitHub Pages Frontend

After deploying `backend/` to Railway (or any HTTPS Node.js host):
1. Open `script.js` in the repository root.
2. Set `apiBaseUrl` inside `SITE_CONFIG` (or set `<meta name="yah-api-base" content="https://your-backend-url">` in the HTML `<head>`):
   ```js
   apiBaseUrl: (window.YAH_API_BASE || metaApiBase || 'https://your-backend-url').replace(/\/+$/, ''),
   ```
3. Ensure `ALLOWED_ORIGINS` on the backend includes `https://amadipromise16.github.io`.
4. Commit and push `script.js` to GitHub (`main`). All 7 public forms on GitHub Pages will immediately submit directly to your live backend database.

---

## 6. Deploying to Railway (Recommended for GitHub Pages Frontend)

1. Sign in to Railway and create a project connected to this GitHub repository (or deploy the `backend/` folder via `railway up`).
2. Set the service **Root Directory** to `backend` (uses `backend/Dockerfile` with Node.js 24 Alpine).
3. Attach a **Persistent Volume** mounted at `/data` and set `DB_PATH=/data/youthsatheart.sqlite` so records survive restarts and redeployments.
4. Generate a public HTTPS domain in Railway Networking and set `APP_URL=https://<your-service>.up.railway.app`.
5. Configure all environment variables from Section 3 (including `APP_KEY`, `ALLOWED_ORIGINS`, `ADMIN_NOTIFICATION_EMAIL=youthatheart@gmail.com`, and Gmail SMTP or Resend credentials).
6. Initialize your administrator account via `/admin/setup` or CLI.
7. Paste your Railway HTTPS URL into `SITE_CONFIG.apiBaseUrl` in `script.js` and push to GitHub.

---

## 7. Email Notification Setup (Gmail SMTP or Resend)

### Option 1: Gmail SMTP (`youthatheart@gmail.com`)
1. Enable **2-Step Verification** on the Google account `youthatheart@gmail.com`.
2. Create a 16-character **App Password** under Google Account -> Security -> App Passwords.
3. Configure these server environment variables:
   ```env
   MAIL_DRIVER=smtp
   MAIL_FROM_ADDRESS=youthatheart@gmail.com
   MAIL_FROM_NAME=Youths at Heart Corporation
   ADMIN_NOTIFICATION_EMAIL=youthatheart@gmail.com
   SMTP_HOST=smtp.gmail.com
   SMTP_PORT=465
   SMTP_ENCRYPTION=ssl
   SMTP_USERNAME=youthatheart@gmail.com
   SMTP_PASSWORD=<16-character-app-password-no-spaces>
   ```

### Option 2: Resend API (Custom Domain `info@youthsatheart.org`)
1. Verify `youthsatheart.org` DNS records (SPF/DKIM) in Resend.
2. Set `MAIL_DRIVER=resend`, `RESEND_API_KEY=re_...`, `MAIL_FROM_ADDRESS=info@youthsatheart.org`, and `ADMIN_NOTIFICATION_EMAIL=youthatheart@gmail.com`.

---

## 8. Accessing the Admin Dashboard & Password Recovery

- **Private Login URL:** `https://<your-backend-url>/admin/login` (not linked from any public page, footer, or sitemap; marked `noindex, nofollow`).
- **Change Password (authenticated):** `/admin/account` — verifies current password, enforces strength policy, invalidates other active sessions, and sends a security notification email.
- **Forgot Password:** `/admin/forgot-password` — rate-limited, returns a generic response regardless of email existence, emails a single-use 30-minute reset link.
- **Reset Password:** `/admin/reset-password?token=...` — verifies token server-side, rejects expired/reused tokens, revokes all active sessions, sends security notification email.
- **Emergency CLI Password Reset** (if email delivery is unavailable):
  ```bash
  node backend/src/setup-admin.mjs --reset-password --email "youthatheart@gmail.com"
  ```

---

## 9. Backups, Restore & Credential Rotation

- **Backup SQLite safely (online WAL-safe copy):**
  ```bash
  node -e "const {DatabaseSync}=require('node:sqlite'); const db=new DatabaseSync(process.env.DB_PATH||'/data/youthsatheart.sqlite'); db.exec(\"VACUUM INTO '/data/backup-$(date +%F).sqlite'\");"
  ```
  Download the backup file off-server periodically to encrypted private storage.
- **Restore:** Stop the server, replace the target `DB_PATH` file (remove stale `-wal`/`-shm` files), and start the server.
- **Rotate compromised credentials:**
  1. Immediately change the admin password at `/admin/account` or via `--reset-password` (revokes all active sessions).
  2. Rotate `APP_KEY` (invalidates all active sessions & reset tokens immediately).
  3. Revoke and regenerate your Gmail App Password / SMTP password or Resend API key and update hosting env vars.

---

## 10. Running Automated Tests Locally

```bash
cd backend
npm test
```
Tests run against an isolated temporary SQLite database and clean up after themselves so no test data ever enters production.
