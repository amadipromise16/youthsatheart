import assert from 'node:assert/strict';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import crypto from 'node:crypto';
import { createAppServer } from '../src/server.mjs';
import { openDatabase } from '../src/db.mjs';

const tmpDir = fs.mkdtempSync(path.join(os.tmpdir(), 'yah-backend-test-'));
const dbPath = path.join(tmpDir, 'test.sqlite');
const mailLogPath = path.join(tmpDir, 'mail.log');

// Configure isolated test environment (NEVER touches production files or real secrets)
const SETUP_TOKEN = 'test-setup-token-' + crypto.randomBytes(12).toString('hex');
process.env.DB_PATH = dbPath;
process.env.APP_KEY = crypto.randomBytes(32).toString('hex');
process.env.ADMIN_SETUP_TOKEN = SETUP_TOKEN;
process.env.ADMIN_NOTIFICATION_EMAIL = 'youthatheart@gmail.com';
process.env.ALLOWED_ORIGINS = 'https://amadipromise16.github.io';
process.env.MAIL_DRIVER = 'log';
process.env.MAIL_LOG_PATH = mailLogPath;
process.env.NEWSLETTER_DOUBLE_OPT_IN = 'false';

let passed = 0;
let failed = 0;

async function test(name, fn) {
  try {
    await fn();
    passed++;
    console.log(`  [PASS] ${name}`);
  } catch (err) {
    failed++;
    console.error(`  [FAIL] ${name}`);
    console.error('        ', err?.stack || err);
  }
}

function extractCookie(res) {
  const raw = res.headers.get('set-cookie') || '';
  const m = raw.match(/yah_admin_session=([^;]+)/);
  return m ? `yah_admin_session=${m[1]}` : '';
}

function extractCsrf(html) {
  const m = html.match(/name="_csrf"\s+value="([^"]+)"/);
  return m ? m[1] : '';
}

async function startServer(db) {
  const server = createAppServer(db);
  await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
  const { port } = server.address();
  const baseUrl = `http://127.0.0.1:${port}`;
  process.env.APP_URL = baseUrl;
  return { server, baseUrl };
}

async function stopServer(server) {
  await new Promise((resolve) => server.close(resolve));
}

async function formPost(url, fields, cookie = '') {
  const params = new URLSearchParams(fields);
  return fetch(url, {
    method: 'POST',
    redirect: 'manual',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
      ...(cookie ? { Cookie: cookie } : {}),
    },
    body: params.toString(),
  });
}

async function run() {
  console.log('Running Youths at Heart Backend Security & Integration Test Suite...\n');

  let db = openDatabase(dbPath);
  let { server, baseUrl } = await startServer(db);

  const ADMIN_EMAIL = 'youthatheart@gmail.com';
  const PW_INITIAL = 'InitialTest#Pass2026!';
  const PW_CHANGED = 'ChangedTest#Pass2027!';
  const PW_RESET = 'ResetTest#Pass2028!';

  let adminCookieA = '';
  let adminCookieB = '';

  try {
    /* 1. Health & Empty Initial Database State */
    await test('Health endpoint reports database connected', async () => {
      const res = await fetch(`${baseUrl}/api/health`);
      assert.equal(res.status, 200);
      const data = await res.json();
      assert.equal(data.ok, true);
      assert.equal(data.database, 'connected');
    });

    await test('Unauthenticated /admin/dashboard redirects to /admin/login and sets noindex + no-store', async () => {
      const res = await fetch(`${baseUrl}/admin/dashboard`, { redirect: 'manual' });
      assert.equal(res.status, 303);
      assert.equal(res.headers.get('location'), '/admin/login');
      assert.match(res.headers.get('x-robots-tag') || '', /noindex/);
      assert.match(res.headers.get('cache-control') || '', /no-store/);
    });

    await test('Unauthenticated /api/admin/* endpoints return 401 and leak zero data', async () => {
      for (const ep of [
        '/api/admin/overview',
        '/api/admin/subscribers',
        '/api/admin/volunteers',
        '/api/admin/partnerships',
        '/api/admin/programs',
        '/api/admin/contacts',
        '/api/admin/events',
        '/api/admin/donations',
      ]) {
        const res = await fetch(`${baseUrl}${ep}`);
        assert.equal(res.status, 401, `Expected 401 for ${ep}`);
      }
    });

    /* 2. Protected First-Administrator Setup */
    await test('First-admin setup rejects missing/wrong token and weak/predictable passwords', async () => {
      const badToken = await formPost(`${baseUrl}/admin/setup`, {
        setup_token: 'wrong-token',
        name: 'Admin User',
        email: ADMIN_EMAIL,
        new_password: PW_INITIAL,
        confirm_password: PW_INITIAL,
      });
      assert.equal(badToken.status, 403);

      const weakPw = await formPost(`${baseUrl}/admin/setup`, {
        setup_token: SETUP_TOKEN,
        name: 'Admin User',
        email: ADMIN_EMAIL,
        new_password: 'youth at heart',
        confirm_password: 'youth at heart',
      });
      assert.equal(weakPw.status, 422);
    });

    await test('First-admin setup succeeds once and permanently disables /admin/setup afterward', async () => {
      const ok = await formPost(`${baseUrl}/admin/setup`, {
        setup_token: SETUP_TOKEN,
        name: 'Youths at Heart Admin',
        email: ADMIN_EMAIL,
        new_password: PW_INITIAL,
        confirm_password: PW_INITIAL,
      });
      assert.equal(ok.status, 303);
      assert.match(ok.headers.get('location') || '', /setup_complete/);

      // Second setup attempt must be redirected/blocked
      const second = await formPost(`${baseUrl}/admin/setup`, {
        setup_token: SETUP_TOKEN,
        name: 'Attacker',
        email: 'attacker@example.com',
        new_password: PW_INITIAL,
        confirm_password: PW_INITIAL,
      });
      assert.equal(second.status, 303);
      assert.equal(second.headers.get('location'), '/admin/login');
      assert.equal(Number(db.prepare('SELECT COUNT(*) AS c FROM admin_users').get().c), 1);
    });

    await test('Admin login rejects wrong password and succeeds with valid password; fresh DB shows zero across all categories', async () => {
      const bad = await formPost(`${baseUrl}/admin/login`, {
        email: ADMIN_EMAIL,
        password: 'WrongPassword#999',
      });
      assert.equal(bad.status, 401);

      const ok = await formPost(`${baseUrl}/admin/login`, {
        email: ADMIN_EMAIL,
        password: PW_INITIAL,
      });
      assert.equal(ok.status, 303);
      assert.equal(ok.headers.get('location'), '/admin/dashboard');
      adminCookieA = extractCookie(ok);
      assert.ok(adminCookieA.length > 25, 'Session cookie must be issued');

      const ovRes = await fetch(`${baseUrl}/api/admin/overview`, { headers: { Cookie: adminCookieA } });
      assert.equal(ovRes.status, 200);
      const ov = await ovRes.json();
      assert.equal(ov.counts.subscribers, 0);
      assert.equal(ov.counts.subscribersTotal, 0);
      assert.equal(ov.counts.volunteers, 0);
      assert.equal(ov.counts.partnerships, 0);
      assert.equal(ov.counts.programs, 0);
      assert.equal(ov.counts.contacts, 0);
      assert.equal(ov.counts.events, 0);
      assert.equal(ov.counts.donations, 0);
      assert.equal(ov.recent.length, 0);
    });

    /* 3. Strict CORS Allowlist */
    await test('Public API CORS allows configured GitHub Pages origin and denies unknown origins', async () => {
      const allowed = await fetch(`${baseUrl}/api/inquiries`, {
        method: 'OPTIONS',
        headers: { Origin: 'https://amadipromise16.github.io' },
      });
      assert.equal(allowed.status, 204);
      assert.equal(allowed.headers.get('access-control-allow-origin'), 'https://amadipromise16.github.io');

      const denied = await fetch(`${baseUrl}/api/inquiries`, {
        method: 'OPTIONS',
        headers: { Origin: 'https://evil.example' },
      });
      assert.equal(denied.headers.get('access-control-allow-origin'), null);
    });

    /* 4. All 7 Public Forms + Validation + Duplicates + SQLi/XSS Safety */
    await test('Newsletter form saves subscriber, prevents duplicate active records, and supports unsubscribe link', async () => {
      const bad = await fetch(`${baseUrl}/api/newsletter`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email: 'not-an-email', consent: false }),
      });
      assert.equal(bad.status, 422);

      const ok = await fetch(`${baseUrl}/api/newsletter`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email: 'family.member@example.org', consent: true }),
      });
      assert.equal(ok.status, 201);
      const data = await ok.json();
      assert.equal(data.ok, true);

      // Duplicate submission handled gracefully without creating a 2nd row
      const dup = await fetch(`${baseUrl}/api/newsletter`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email: 'FAMILY.MEMBER@example.org', consent: true }),
      });
      assert.equal(dup.status, 200);
      const dupData = await dup.json();
      assert.equal(dupData.already, true);

      const subs = await (await fetch(`${baseUrl}/api/admin/subscribers`, { headers: { Cookie: adminCookieA } })).json();
      assert.equal(subs.total, 1);
      assert.equal(subs.rows[0].email, 'family.member@example.org');
      assert.equal(subs.rows[0].status, 'subscribed');

      // Verify unsubscribe link in logged mail works
      const mailText = fs.readFileSync(mailLogPath, 'utf8');
      const unsubMatch = mailText.match(/\/newsletter\/unsubscribe\?token=([a-f0-9]+)/i);
      assert.ok(unsubMatch, 'Unsubscribe link must be present in welcome email');
      const unsubRes = await fetch(`${baseUrl}/newsletter/unsubscribe?token=${unsubMatch[1]}`);
      assert.equal(unsubRes.status, 200);
      const subsAfter = await (await fetch(`${baseUrl}/api/admin/subscribers`, { headers: { Cookie: adminCookieA } })).json();
      assert.equal(subsAfter.rows[0].status, 'unsubscribed');
    });

    await test('All 6 inquiry forms validate, persist with unique references, deduplicate retries, and resist SQLi/XSS', async () => {
      // Invalid submission rejected
      const badVol = await fetch(`${baseUrl}/api/inquiries`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ inquiry_type: 'volunteer', full_name: '', email: 'bad', message: 'hi', safeguarding_consent: false }),
      });
      assert.equal(badVol.status, 422);

      const idem = 'idem-vol-12345';
      const submissions = [
        {
          headers: { 'X-Idempotency-Key': idem },
          body: {
            inquiry_type: 'volunteer',
            full_name: "Ada Okafor '; DROP TABLE volunteer_applications; --",
            email: 'ada@example.org',
            phone: '469-555-0101',
            interest: 'Youth Mentorship',
            relevant_experience: 'Teaching <script>alert(1)</script>',
            availability: 'Weekends',
            message: 'I would love to mentor students in the Dallas-Fort Worth community.',
            safeguarding_consent: true,
          },
          prefix: 'VOL-',
        },
        {
          body: {
            inquiry_type: 'partnership',
            organization: 'DFW Community Library',
            contact_name: 'Marcus Bell',
            email: 'marcus@library.example',
            organization_type: 'School or Educator',
            message: 'We would like to co-host a summer youth literacy reading workshop.',
            consent: true,
          },
          prefix: 'PTR-',
        },
        {
          body: {
            inquiry_type: 'program-registration',
            parent_or_adult_name: 'Chidinma Eze',
            email: 'chidinma@example.org',
            topic: 'Music & singing',
            age_group: 'Middle school (ages 11–13)',
            message: 'Please share upcoming Saturday rehearsal dates for youth choir.',
            consent: true,
          },
          prefix: 'PRG-',
        },
        {
          body: {
            inquiry_type: 'contact',
            name: 'David Grant',
            email: 'david@example.org',
            topic: 'General inquiry',
            message: 'Hello, I have a question about upcoming Dallas community sessions.',
            consent: true,
          },
          prefix: 'MSG-',
        },
        {
          body: {
            inquiry_type: 'event-inquiry',
            name: 'Grace Nwosu',
            email: 'grace@example.org',
            topic: 'Annual Youth Award Dinner & Forum',
            message: 'Please notify our family when the next Award Dinner date is announced.',
            consent: true,
          },
          prefix: 'EVT-',
        },
        {
          body: {
            inquiry_type: 'donation-inquiry',
            name: 'Samuel Adeyemi',
            email: 'samuel@example.org',
            topic: 'Book club support',
            message: 'We would like to confirm preferred methods to donate Book Club copies.',
            consent: true,
          },
          prefix: 'DON-',
        },
      ];

      for (const s of submissions) {
        const res = await fetch(`${baseUrl}/api/inquiries`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', ...(s.headers || {}) },
          body: JSON.stringify(s.body),
        });
        assert.equal(res.status, 201, `Expected 201 for ${s.body.inquiry_type}`);
        const d = await res.json();
        assert.equal(d.ok, true);
        assert.ok(d.reference.startsWith(s.prefix), `Expected prefix ${s.prefix}, got ${d.reference}`);
      }

      // Retry with same idempotency key does NOT create duplicate
      const retry = await fetch(`${baseUrl}/api/inquiries`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Idempotency-Key': idem },
        body: JSON.stringify(submissions[0].body),
      });
      assert.equal(retry.status, 200);
      const retryData = await retry.json();
      assert.equal(retryData.deduplicated, true);

      const ov = await (await fetch(`${baseUrl}/api/admin/overview`, { headers: { Cookie: adminCookieA } })).json();
      assert.equal(ov.counts.volunteers, 1);
      assert.equal(ov.counts.partnerships, 1);
      assert.equal(ov.counts.programs, 1);
      assert.equal(ov.counts.contacts, 1);
      assert.equal(ov.counts.events, 1);
      assert.equal(ov.counts.donations, 1);

      // Verify XSS payload is HTML-escaped in admin HTML view
      const volHtml = await (await fetch(`${baseUrl}/admin/volunteers`, { headers: { Cookie: adminCookieA } })).text();
      assert.ok(!volHtml.includes('<script>alert(1)</script>'), 'XSS script tag must be escaped');
      assert.ok(volHtml.includes('&lt;script&gt;alert(1)&lt;/script&gt;'), 'Escaped text must render safely');
    });

    /* 5. Persistence Across Full Server & Database Restart */
    await test('Records persist on disk across full server and SQLite restart', async () => {
      await stopServer(server);
      db.close();
      db = openDatabase(dbPath);
      ({ server, baseUrl } = await startServer(db));

      const ov = await (await fetch(`${baseUrl}/api/admin/overview`, { headers: { Cookie: adminCookieA } })).json();
      assert.equal(ov.counts.volunteers, 1);
      assert.equal(ov.counts.partnerships, 1);
      assert.equal(ov.counts.programs, 1);
      assert.equal(ov.counts.contacts, 1);
      assert.equal(ov.counts.events, 1);
      assert.equal(ov.counts.donations, 1);
      assert.equal(ov.counts.subscribersTotal, 1);
    });

    /* 6. Email Delivery Failure Resilience */
    await test('Database submission succeeds and logs notification failure when SMTP server is unreachable', async () => {
      process.env.MAIL_DRIVER = 'smtp';
      process.env.SMTP_HOST = '127.0.0.1';
      process.env.SMTP_PORT = '1';
      process.env.SMTP_ENCRYPTION = 'tls';
      process.env.SMTP_USERNAME = 'test@example.com';
      process.env.SMTP_PASSWORD = 'not-real';

      const res = await fetch(`${baseUrl}/api/inquiries`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          inquiry_type: 'contact',
          name: 'Resilience Test',
          email: 'resilience@example.org',
          topic: 'General inquiry',
          message: 'Ensuring database persistence works even if email fails.',
          consent: true,
        }),
      });
      assert.equal(res.status, 201);
      const data = await res.json();
      assert.equal(data.ok, true);
      assert.equal(data.notification_status, 'failed');

      const failedLog = db
        .prepare("SELECT * FROM notification_logs WHERE status = 'failed' ORDER BY id DESC LIMIT 1")
        .get();
      assert.ok(failedLog, 'Failed notification must be recorded in notification_logs');

      // Restore log driver for subsequent password recovery tests
      process.env.MAIL_DRIVER = 'log';
    });

    /* 7. Admin Status Update, CSRF Enforcement, Search, CSV Export & Delete */
    await test('Admin dashboard enforces CSRF, updates status, searches, exports CSV safely, and deletes records', async () => {
      // Missing CSRF must return 403
      const noCsrf = await formPost(`${baseUrl}/admin/volunteers/update`, { id: '1', status: 'approved' }, adminCookieA);
      assert.equal(noCsrf.status, 403);

      const volPage = await (await fetch(`${baseUrl}/admin/volunteers`, { headers: { Cookie: adminCookieA } })).text();
      const csrf = extractCsrf(volPage);
      assert.ok(csrf.length > 20);

      const upd = await formPost(
        `${baseUrl}/admin/volunteers/update`,
        { _csrf: csrf, id: '1', status: 'approved', admin_notes: 'Background check cleared' },
        adminCookieA
      );
      assert.equal(upd.status, 303);

      const searchRes = await (
        await fetch(`${baseUrl}/api/admin/volunteers?search=Okafor&status=approved`, { headers: { Cookie: adminCookieA } })
      ).json();
      assert.equal(searchRes.total, 1);
      assert.equal(searchRes.rows[0].status, 'approved');

      const csvRes = await fetch(`${baseUrl}/admin/volunteers/export.csv`, { headers: { Cookie: adminCookieA } });
      assert.equal(csvRes.status, 200);
      assert.match(csvRes.headers.get('content-type') || '', /text\/csv/);
      const csvText = await csvRes.text();
      assert.match(csvText, /VOL-0001/);

      // Delete the extra contact record created in test 6
      const del = await formPost(`${baseUrl}/admin/contacts/delete`, { _csrf: csrf, id: '2' }, adminCookieA);
      assert.equal(del.status, 303);
      const contactsAfter = await (await fetch(`${baseUrl}/api/admin/contacts`, { headers: { Cookie: adminCookieA } })).json();
      assert.equal(contactsAfter.total, 1);
    });

    /* 8. Complete Password Management & Account Recovery Lifecycle */
    await test('Change Password rejects wrong current password and mismatched confirmation', async () => {
      // Open a second concurrent session (Session B) to verify session invalidation
      const loginB = await formPost(`${baseUrl}/admin/login`, { email: ADMIN_EMAIL, password: PW_INITIAL });
      assert.equal(loginB.status, 303);
      adminCookieB = extractCookie(loginB);
      assert.ok(adminCookieB.length > 25);

      const accHtml = await (await fetch(`${baseUrl}/admin/account`, { headers: { Cookie: adminCookieA } })).text();
      const csrf = extractCsrf(accHtml);

      const wrongCur = await formPost(
        `${baseUrl}/admin/account/password`,
        { _csrf: csrf, current_password: 'WrongCurrent#123', new_password: PW_CHANGED, confirm_password: PW_CHANGED },
        adminCookieA
      );
      assert.equal(wrongCur.status, 422);

      const mismatch = await formPost(
        `${baseUrl}/admin/account/password`,
        { _csrf: csrf, current_password: PW_INITIAL, new_password: PW_CHANGED, confirm_password: 'Different#Pass999' },
        adminCookieA
      );
      assert.equal(mismatch.status, 422);
    });

    await test('Valid Change Password updates hash, revokes other sessions, blocks old password, and sends safe security email', async () => {
      const mailBeforeLen = fs.existsSync(mailLogPath) ? fs.readFileSync(mailLogPath, 'utf8').length : 0;
      const accHtml = await (await fetch(`${baseUrl}/admin/account`, { headers: { Cookie: adminCookieA } })).text();
      const csrf = extractCsrf(accHtml);

      const ok = await formPost(
        `${baseUrl}/admin/account/password`,
        { _csrf: csrf, current_password: PW_INITIAL, new_password: PW_CHANGED, confirm_password: PW_CHANGED },
        adminCookieA
      );
      assert.equal(ok.status, 200);
      const rotated = extractCookie(ok);
      assert.ok(rotated, 'Session A should receive a rotated session cookie');
      adminCookieA = rotated;

      // Session B must now be invalidated!
      const checkB = await fetch(`${baseUrl}/api/admin/overview`, { headers: { Cookie: adminCookieB } });
      assert.equal(checkB.status, 401, 'Other active sessions must be revoked after password change');

      // Session A still works
      const checkA = await fetch(`${baseUrl}/api/admin/overview`, { headers: { Cookie: adminCookieA } });
      assert.equal(checkA.status, 200);

      // Old password must fail login
      const oldLogin = await formPost(`${baseUrl}/admin/login`, { email: ADMIN_EMAIL, password: PW_INITIAL });
      assert.equal(oldLogin.status, 401);

      // New password must succeed
      const newLogin = await formPost(`${baseUrl}/admin/login`, { email: ADMIN_EMAIL, password: PW_CHANGED });
      assert.equal(newLogin.status, 303);

      // Security alert email logged and NEVER leaks passwords
      const newMail = fs.readFileSync(mailLogPath, 'utf8').slice(mailBeforeLen);
      assert.match(newMail, /admin password was changed/i);
      assert.ok(!newMail.includes(PW_INITIAL), 'Email must never contain old password');
      assert.ok(!newMail.includes(PW_CHANGED), 'Email must never contain new password');
    });

    await test('Forgot Password gives identical generic reply for unknown & known emails and emails a single-use reset token', async () => {
      const mailBeforeLen = fs.readFileSync(mailLogPath, 'utf8').length;

      const unknown = await formPost(`${baseUrl}/admin/forgot-password`, { email: 'nobody@example.org' });
      assert.equal(unknown.status, 200);
      const unknownHtml = await unknown.text();
      assert.match(unknownHtml, /If an account matches the supplied email address/i);
      assert.equal(fs.readFileSync(mailLogPath, 'utf8').length, mailBeforeLen, 'No email should be sent for unknown address');

      const known = await formPost(`${baseUrl}/admin/forgot-password`, { email: ADMIN_EMAIL });
      assert.equal(known.status, 200);
      const knownHtml = await known.text();
      assert.match(knownHtml, /If an account matches the supplied email address/i);

      const newMail = fs.readFileSync(mailLogPath, 'utf8').slice(mailBeforeLen);
      assert.ok(!newMail.includes(PW_CHANGED), 'Reset email must never include existing password');
      const m = newMail.match(/\/admin\/reset-password\?token=([a-f0-9]+)/i);
      assert.ok(m, 'Reset link token must be present in recovery email');

      const rawToken = m[1];

      // Invalid token rejected
      const badTok = await fetch(`${baseUrl}/admin/reset-password?token=00000000000000000000000000000000`);
      assert.equal(badTok.status, 400);

      // Valid token renders reset form
      const getReset = await fetch(`${baseUrl}/admin/reset-password?token=${rawToken}`);
      assert.equal(getReset.status, 200);

      // Complete password reset
      const mailBeforeAlert = fs.readFileSync(mailLogPath, 'utf8').length;
      const doReset = await formPost(`${baseUrl}/admin/reset-password`, {
        token: rawToken,
        new_password: PW_RESET,
        confirm_password: PW_RESET,
      });
      assert.equal(doReset.status, 200);
      const resetDoneHtml = await doReset.text();
      assert.match(resetDoneHtml, /Return to Admin Login/i);

      // Previous active Session A must now be revoked!
      const checkRevoked = await fetch(`${baseUrl}/api/admin/overview`, { headers: { Cookie: adminCookieA } });
      assert.equal(checkRevoked.status, 401, 'All active sessions must be revoked after password reset');

      // Reusing same token MUST be rejected!
      const reuse = await formPost(`${baseUrl}/admin/reset-password`, {
        token: rawToken,
        new_password: 'Another#Strong2029!',
        confirm_password: 'Another#Strong2029!',
      });
      assert.equal(reuse.status, 400);

      // Old password fails, reset password logs in
      assert.equal((await formPost(`${baseUrl}/admin/login`, { email: ADMIN_EMAIL, password: PW_CHANGED })).status, 401);
      const loginAfterReset = await formPost(`${baseUrl}/admin/login`, { email: ADMIN_EMAIL, password: PW_RESET });
      assert.equal(loginAfterReset.status, 303);

      // Security alert email logged and contains NO password and NO token
      const alertMail = fs.readFileSync(mailLogPath, 'utf8').slice(mailBeforeAlert);
      assert.match(alertMail, /admin password was reset/i);
      assert.ok(!alertMail.includes(PW_RESET));
      assert.ok(!alertMail.includes(rawToken));

      // Reset process must never create extra admin accounts
      assert.equal(Number(db.prepare('SELECT COUNT(*) AS c FROM admin_users').get().c), 1);
    });

    await test('Expired password reset tokens are rejected', async () => {
      const mailBefore = fs.readFileSync(mailLogPath, 'utf8').length;
      await formPost(`${baseUrl}/admin/forgot-password`, { email: ADMIN_EMAIL });
      const mailChunk = fs.readFileSync(mailLogPath, 'utf8').slice(mailBefore);
      const m = mailChunk.match(/\/admin\/reset-password\?token=([a-f0-9]+)/i);
      assert.ok(m);

      // Backdate token expiration in DB
      db.prepare('UPDATE password_reset_tokens SET expires_at = ?').run(new Date(Date.now() - 60_000).toISOString());

      const expGet = await fetch(`${baseUrl}/admin/reset-password?token=${m[1]}`);
      assert.equal(expGet.status, 400);
      const expPost = await formPost(`${baseUrl}/admin/reset-password`, {
        token: m[1],
        new_password: 'Expired#ShouldFail2029!',
        confirm_password: 'Expired#ShouldFail2029!',
      });
      assert.equal(expPost.status, 400);
    });

    await test('Admin logout invalidates session immediately', async () => {
      const login = await formPost(`${baseUrl}/admin/login`, { email: ADMIN_EMAIL, password: PW_RESET });
      const cookie = extractCookie(login);
      const dashHtml = await (await fetch(`${baseUrl}/admin/dashboard`, { headers: { Cookie: cookie } })).text();
      const csrf = extractCsrf(dashHtml);

      const out = await formPost(`${baseUrl}/admin/logout`, { _csrf: csrf }, cookie);
      assert.equal(out.status, 303);

      const after = await fetch(`${baseUrl}/api/admin/overview`, { headers: { Cookie: cookie } });
      assert.equal(after.status, 401);
    });
  } finally {
    await stopServer(server);
    db.close();
    fs.rmSync(tmpDir, { recursive: true, force: true });
  }

  console.log(`\nSummary: ${passed} passed, ${failed} failed.`);
  if (failed > 0) process.exit(1);
}

run().catch((err) => {
  console.error(err);
  process.exit(1);
});
