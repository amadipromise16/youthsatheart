# Youths at Heart Corporation — Hostinger Deployment & Operations Guide

This guide explains how to deploy the PHP 8.x + MySQL/MariaDB website (`youthsatheart-hostinger-deploy.zip`) onto **Hostinger** (or any cPanel/LiteSpeed PHP 8.1+ hosting account) safely, without disturbing your existing GitHub Pages site until you are ready.

---

## 1. Hosting Requirements

- **PHP:** 8.1, 8.2, or 8.3 (select **PHP 8.3** in Hostinger hPanel → *Advanced* → *PHP Configuration*)
- **PHP Extensions:** `pdo_mysql`, `openssl`, `curl`, `mbstring`, `json` (all enabled by default on Hostinger)
- **Database:** MySQL 8.0+ or MariaDB 10.6+
- **SSL/HTTPS:** Free Let's Encrypt SSL enabled in Hostinger hPanel

---

## 2. Recommended Hostinger Directory Layout (Maximum Security)

Keeping private files (`app/`, `config/`, `database/`, `storage/`, `.env`) **outside `public_html/`** guarantees that no browser can ever access your credentials, logs, or SQL files.

In Hostinger **File Manager** (under `/domains/yourdomain.com/`):

```text
/domains/yourdomain.com/
├── youthsatheart-app/          <-- Upload app/, config/, database/, storage/, tests/, .env here
│   ├── .env                    <-- Created from .env.example with your real secrets
│   ├── app/
│   ├── config/
│   ├── database/
│   ├── storage/
│   └── tests/
└── public_html/                <-- Move EVERYTHING from inside the ZIP's "public/" folder here
    ├── .htaccess
    ├── index.php
    ├── favicon.ico
    ├── robots.txt
    ├── sitemap.xml
    ├── api/
    └── assets/
```

> **Note:** `public_html/index.php` automatically checks both `../` and `../youthsatheart-app/` for `config/bootstrap.php`, so the split layout above works immediately without editing PHP code.

### Quick Upload Steps
1. Open **Hostinger hPanel → Files → File Manager**.
2. Go to `/domains/yourdomain.com/`.
3. Upload `youthsatheart-hostinger-deploy.zip` and extract it into `/domains/yourdomain.com/youthsatheart-app/`.
4. Open `/domains/yourdomain.com/youthsatheart-app/public/`, select all files inside (including hidden `.htaccess` — enable *Show hidden files* in File Manager settings), and **Move** them into `/domains/yourdomain.com/public_html/`.

---

## 3. Create the MySQL / MariaDB Database

1. Open **Hostinger hPanel → Databases → Management**.
2. Create a new database and a dedicated least-privilege database user with a strong 20+ character password (e.g., `u123456789_youthsatheart` and `u123456789_yahuser`).
3. Click **Enter phpMyAdmin** next to your new database.
4. Click the **Import** tab, select `database/migrations/001_initial_schema.sql`, and click **Import**.
5. Verify that all 8 tables were created (`newsletter_subscribers`, `inquiries`, `events`, `event_registrations`, `donations`, `admin_users`, `admin_audit_logs`, `rate_limits`) and the signature event (`Annual Youth Award Dinner & Forum`) appears in `events`.

---

## 4. Configure Environment Variables (`.env`)

1. Copy `/domains/yourdomain.com/youthsatheart-app/.env.example` to `.env`.
2. Edit `.env` with your real Hostinger credentials:
   - `APP_URL=https://yourdomain.com` (no trailing slash)
   - `APP_DEBUG=false`
   - `FORCE_HTTPS=true`
   - `APP_KEY=` — generate a 64-character hex string via SSH (`php -r "echo bin2hex(random_bytes(32));"`)
   - `DB_HOST=127.0.0.1` (or `localhost` as shown in Hostinger hPanel)
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` from Step 3
3. Set file permissions on `.env` to **`600`** (`rw-------`).

---

## 5. Configure Email Delivery & Double Opt-In Newsletter

### Option A: Hostinger Business Email (SMTP)
1. In **Hostinger hPanel → Emails**, create a mailbox such as `no-reply@yourdomain.com`.
2. In `.env`, configure:
   ```ini
   MAIL_DRIVER=smtp
   MAIL_FROM_ADDRESS=no-reply@yourdomain.com
   MAIL_FROM_NAME="Youths at Heart Corporation"
   SMTP_HOST=smtp.hostinger.com
   SMTP_PORT=465
   SMTP_ENCRYPTION=ssl
   SMTP_USERNAME=no-reply@yourdomain.com
   SMTP_PASSWORD=YOUR_MAILBOX_PASSWORD
   NEWSLETTER_DOUBLE_OPT_IN=true
   ```
3. Make sure your domain has valid **SPF** and **DKIM** DNS records (Hostinger configures these automatically for Hostinger Email) so newsletter confirmation emails reach inboxes instead of Spam.

### Option B: Resend API (Alternative Transactional Email)
Set `MAIL_DRIVER=resend` and supply `RESEND_API_KEY` after verifying your sending domain in Resend.

---

## 6. Create Your First Administrator Account

No default administrator password is shipped in the codebase. Connect via **Hostinger SSH** (`Advanced → SSH Access`):

```bash
cd ~/domains/yourdomain.com/youthsatheart-app
php database/setup_admin.php "Emmanuel Onyegbule" "admin@youthsatheart.org" "ChooseA16+CharUniquePassphrase!" super_admin
```

Then sign in at `https://yourdomain.com/admin/login`.

---

## 7. Optional Online Payments (Paystack or Flutterwave)

Online payment checkout is **disabled by default** (`PAYMENTS_ENABLED=false`) so no unverified payment flow is exposed. When Youths at Heart Corporation authorizes an account:

1. In `.env`, set `PAYMENTS_ENABLED=true`, `PAYMENT_PROVIDER=paystack` (or `flutterwave`), and `PAYMENT_CURRENCY=USD` (or `NGN`).
2. Add your live public and secret keys (`PAYSTACK_PUBLIC_KEY` / `PAYSTACK_SECRET_KEY` or `FLUTTERWAVE_*`).
3. Test first with test keys (`sk_test_...`) and verify that `/donate/verify` marks the record `verified` in the `donations` table before switching to live keys.

---

## 8. Enable HTTPS & Verify Production Security

1. In **Hostinger hPanel → Security → SSL**, install Free SSL and turn on **Force HTTPS**.
2. Confirm that visiting `https://yourdomain.com/.env` or `https://yourdomain.com/storage/logs/app.log` returns **403 Forbidden** or **404 Not Found**.
3. Run the automated PHP test suite via SSH to verify all core logic on your Hostinger PHP 8.x runtime:
   ```bash
   cd ~/domains/yourdomain.com/youthsatheart-app
   php tests/run_tests.php
   ```
4. End-to-end production checklist:
   - Subscribe with a real email on the Homepage → verify confirmation email arrives → click Confirm → verify status changes from `pending` to `subscribed` in `/admin/subscribers` → click Unsubscribe → verify status becomes `unsubscribed`.
   - Submit a test Contact inquiry → verify it appears in `/admin/inquiries` AND arrives at `info@youthsatheart.org`.
   - Verify `/admin/login` rejects wrong passwords and locks out after 5 consecutive failures.
   - Verify every public page loads cleanly on iPhone, Android, tablet, and desktop.

---

## 9. Database Backups & Recovery

1. **Automated Backups:** Enable Hostinger's built-in Weekly/Daily Backups in **hPanel → Files → Backups**.
2. **Manual MySQL Backup (via SSH or phpMyAdmin):**
   ```bash
   mysqldump -u u000000000_yahuser -p u000000000_youthsatheart > ~/backups/yah_$(date +%F).sql
   ```
   Store encrypted backups outside `public_html/`.
3. **Recovery:** Import the latest `.sql` backup file via **phpMyAdmin → Import** or `mysql -u USER -p DB < backup.sql`, then verify `/admin/dashboard` counts match expected records.

---

## 10. Troubleshooting

| Symptom | Likely Cause | Fix |
|---|---|---|
| Blank 500 error on first load | Missing `.env` or wrong folder path | Check `storage/logs/php-errors.log` and confirm `youthsatheart-app/config/bootstrap.php` exists. |
| "Service temporarily unavailable" on form submit | Invalid MySQL credentials or schema not imported | Double-check `DB_*` values in `.env` and import `001_initial_schema.sql`. |
| Newsletter returns HTTP 503 ("could not deliver confirmation email") | SMTP credentials/port blocked or incorrect | Verify `SMTP_HOST`, `SMTP_PORT` (`465` with `ssl` or `587` with `tls`), and mailbox password in `.env`. Check `storage/logs/app.log`. |
| Clean URLs (`/about`, `/programs`) show 404 | `.htaccess` missing inside `public_html/` | Ensure hidden file `public/.htaccess` was moved into `public_html/`. |
| Styles/images missing | `assets/` not moved into `public_html/` | Confirm `public_html/assets/css/styles.css` and `public_html/assets/images/logo-mark.webp` exist. |
