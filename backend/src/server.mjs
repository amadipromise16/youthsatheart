import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { getConfig, SITE_ROOT } from './config.mjs';
import { getDb } from './db.mjs';
import {
  applyPublicCors,
  applySecurityHeaders,
  csvCell,
  formatCookie,
  getClientIp,
  isHttpsRequest,
  parseCookies,
  timingSafeEqualStr,
} from './security.mjs';
import {
  SUBMISSION_SECTIONS,
  authenticateSession,
  changeAdminPassword,
  completePasswordReset,
  confirmNewsletterToken,
  deleteSubmissionRecord,
  deleteSubscriber,
  getAdminCount,
  getDashboardOverview,
  listSubmissions,
  listSubscribers,
  loginAdmin,
  logoutSession,
  requestPasswordReset,
  setupInitialAdmin,
  submitInquiry,
  subscribeNewsletter,
  unsubscribeNewsletterToken,
  updateSubmissionRecord,
  updateSubscriberStatus,
  verifyPasswordResetToken,
} from './services.mjs';
import {
  renderAccountPage,
  renderForgotPasswordPage,
  renderLoginPage,
  renderNotificationsPage,
  renderOverviewPage,
  renderPublicStatusPage,
  renderResetPasswordPage,
  renderSetupPage,
  renderSubmissionsPage,
  renderSubscribersPage,
} from './admin-ui.mjs';

const SESSION_COOKIE = 'yah_admin_session';
const MAX_BODY_BYTES = 128 * 1024; // 128 KB max JSON/form payload

const STATIC_MIME = {
  '.html': 'text/html; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.js': 'application/javascript; charset=utf-8',
  '.webp': 'image/webp',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.ico': 'image/x-icon',
  '.svg': 'image/svg+xml',
  '.txt': 'text/plain; charset=utf-8',
  '.xml': 'application/xml; charset=utf-8',
};

function readBody(req) {
  return new Promise((resolve, reject) => {
    let bytes = 0;
    const chunks = [];
    req.on('data', (chunk) => {
      bytes += chunk.length;
      if (bytes > MAX_BODY_BYTES) {
        reject(new Error('PAYLOAD_TOO_LARGE'));
        req.destroy();
        return;
      }
      chunks.push(chunk);
    });
    req.on('end', () => {
      const raw = Buffer.concat(chunks).toString('utf8');
      const ct = String(req.headers['content-type'] || '').toLowerCase();
      if (ct.includes('application/json')) {
        try {
          resolve(raw ? JSON.parse(raw) : {});
        } catch {
          reject(new Error('INVALID_JSON'));
        }
        return;
      }
      if (ct.includes('application/x-www-form-urlencoded')) {
        const params = new URLSearchParams(raw);
        const obj = {};
        for (const [k, v] of params.entries()) obj[k] = v;
        resolve(obj);
        return;
      }
      resolve({});
    });
    req.on('error', reject);
  });
}

function sendJson(res, status, data) {
  res.writeHead(status, { 'Content-Type': 'application/json; charset=utf-8' });
  res.end(JSON.stringify(data));
}

function sendHtml(res, status, html) {
  res.writeHead(status, { 'Content-Type': 'text/html; charset=utf-8' });
  res.end(html);
}

function redirect(res, location) {
  res.writeHead(303, { Location: location });
  res.end();
}

function setSessionCookie(req, res, token) {
  res.setHeader(
    'Set-Cookie',
    formatCookie(SESSION_COOKIE, token, {
      httpOnly: true,
      sameSite: 'Lax',
      secure: isHttpsRequest(req),
      path: '/',
      maxAge: 8 * 3600,
    })
  );
}

function clearSessionCookie(req, res) {
  res.setHeader(
    'Set-Cookie',
    formatCookie(SESSION_COOKIE, '', {
      httpOnly: true,
      sameSite: 'Lax',
      secure: isHttpsRequest(req),
      path: '/',
      maxAge: 0,
    })
  );
}

function verifyAdminCsrf(auth, body) {
  return timingSafeEqualStr(body?._csrf || '', auth.csrfToken);
}

export function createAppServer(customDb = null) {
  return http.createServer(async (req, res) => {
    const db = customDb || getDb();
    const cfg = getConfig();
    const url = new URL(req.url || '/', `http://${req.headers.host || 'localhost'}`);
    const pathname = url.pathname.replace(/\/+$/, '') || '/';
    const method = (req.method || 'GET').toUpperCase();
    const ip = getClientIp(req);
    const isAdminRoute = pathname === '/admin' || pathname.startsWith('/admin/') || pathname.startsWith('/api/admin');

    applySecurityHeaders(req, res, { isAdmin: isAdminRoute });

    try {
      /* ---------------- PUBLIC API (CORS-Enabled for GitHub Pages) ---------------- */
      if (pathname === '/api/health' || pathname === '/api/inquiries' || pathname === '/api/newsletter') {
        applyPublicCors(req, res);
        if (method === 'OPTIONS') {
          res.writeHead(204);
          res.end();
          return;
        }
      }

      if (pathname === '/api/health' && method === 'GET') {
        return sendJson(res, 200, {
          ok: true,
          service: 'youthsatheart-backend',
          database: 'connected',
          mailConfigured: cfg.mail.driver !== 'none',
          timestamp: new Date().toISOString(),
        });
      }

      if (pathname === '/api/inquiries' && method === 'POST') {
        const body = await readBody(req);
        const idemKey = req.headers['x-idempotency-key'] || body.idempotency_key || null;
        const result = await submitInquiry(db, body.inquiry_type, body, { ip, idempotencyKey: idemKey });
        return sendJson(res, result.status || 200, result);
      }

      if (pathname === '/api/newsletter' && method === 'POST') {
        const body = await readBody(req);
        const result = await subscribeNewsletter(db, body, { ip });
        return sendJson(res, result.status || 200, result);
      }

      if (pathname === '/newsletter/confirm' && method === 'GET') {
        const result = confirmNewsletterToken(db, url.searchParams.get('token') || '');
        return sendHtml(res, result.ok ? 200 : 400, renderPublicStatusPage(result));
      }

      if (pathname === '/newsletter/unsubscribe' && method === 'GET') {
        const result = unsubscribeNewsletterToken(db, url.searchParams.get('token') || '');
        return sendHtml(res, result.ok ? 200 : 400, renderPublicStatusPage(result));
      }

      /* ---------------- PRIVATE ADMIN API (Strict Auth, Never Public) ---------------- */
      if (pathname.startsWith('/api/admin')) {
        const cookies = parseCookies(req);
        const auth = authenticateSession(db, cookies[SESSION_COOKIE]);
        if (!auth) {
          return sendJson(res, 401, { ok: false, message: 'Authentication required.' });
        }
        if (pathname === '/api/admin/overview' && method === 'GET') {
          return sendJson(res, 200, { ok: true, ...getDashboardOverview(db) });
        }
        if (pathname === '/api/admin/subscribers' && method === 'GET') {
          return sendJson(
            res,
            200,
            {
              ok: true,
              ...listSubscribers(db, {
                search: url.searchParams.get('search') || '',
                status: url.searchParams.get('status') || '',
                sort: url.searchParams.get('sort') || 'desc',
                page: url.searchParams.get('page') || '1',
              }),
            }
          );
        }
        const mSub = pathname.match(/^\/api\/admin\/(volunteers|partnerships|programs|contacts|events|donations)$/);
        if (mSub && method === 'GET') {
          const data = listSubmissions(db, mSub[1], {
            search: url.searchParams.get('search') || '',
            status: url.searchParams.get('status') || '',
            sort: url.searchParams.get('sort') || 'desc',
            page: url.searchParams.get('page') || '1',
          });
          return sendJson(res, 200, { ok: true, ...data });
        }
        return sendJson(res, 404, { ok: false, message: 'Admin API endpoint not found.' });
      }

      /* ---------------- PRIVATE ADMIN AUTH & RECOVERY ROUTES ---------------- */
      if (pathname === '/admin/setup') {
        if (getAdminCount(db) > 0) {
          return redirect(res, '/admin/login');
        }
        if (method === 'GET') {
          return sendHtml(res, 200, renderSetupPage({ enabled: Boolean(cfg.adminSetupToken) }));
        }
        if (method === 'POST') {
          const body = await readBody(req);
          const result = setupInitialAdmin(db, {
            setupToken: body.setup_token,
            name: body.name,
            email: body.email,
            password: body.password || body.new_password,
            confirmPassword: body.confirm_password,
            ip,
          });
          if (!result.ok) {
            return sendHtml(
              res,
              result.status || 400,
              renderSetupPage({ enabled: Boolean(cfg.adminSetupToken), error: result.message })
            );
          }
          return redirect(res, '/admin/login?notice=setup_complete');
        }
      }

      if (pathname === '/admin/login') {
        const cookies = parseCookies(req);
        if (authenticateSession(db, cookies[SESSION_COOKIE])) {
          return redirect(res, '/admin/dashboard');
        }
        const noticeCode = url.searchParams.get('notice');
        const notice =
          noticeCode === 'setup_complete'
            ? 'Administrator account created. Please sign in.'
            : noticeCode === 'logged_out'
              ? 'You have been signed out securely.'
              : null;

        if (method === 'GET') {
          return sendHtml(res, 200, renderLoginPage({ notice, hasSetup: getAdminCount(db) === 0 }));
        }
        if (method === 'POST') {
          const body = await readBody(req);
          const result = loginAdmin(db, {
            email: body.email,
            password: body.password,
            ip,
            userAgent: req.headers['user-agent'] || '',
          });
          if (!result.ok) {
            return sendHtml(
              res,
              result.status || 401,
              renderLoginPage({ error: result.message, hasSetup: getAdminCount(db) === 0 })
            );
          }
          setSessionCookie(req, res, result.sessionToken);
          return redirect(res, '/admin/dashboard');
        }
      }

      if (pathname === '/admin/forgot-password') {
        if (method === 'GET') {
          return sendHtml(res, 200, renderForgotPasswordPage());
        }
        if (method === 'POST') {
          const body = await readBody(req);
          const result = await requestPasswordReset(db, { email: body.email, ip });
          if (!result.ok) {
            return sendHtml(res, result.status || 422, renderForgotPasswordPage({ error: result.message }));
          }
          return sendHtml(res, 200, renderForgotPasswordPage({ sentMessage: result.message }));
        }
      }

      if (pathname === '/admin/reset-password') {
        if (method === 'GET') {
          const token = url.searchParams.get('token') || '';
          const check = verifyPasswordResetToken(db, token);
          return sendHtml(
            res,
            check.valid ? 200 : 400,
            renderResetPasswordPage({ token, valid: check.valid, error: check.reason || null })
          );
        }
        if (method === 'POST') {
          const body = await readBody(req);
          const token = String(body.token || '');
          const result = await completePasswordReset(db, {
            rawToken: token,
            newPassword: body.new_password,
            confirmPassword: body.confirm_password,
            ip,
          });
          if (!result.ok) {
            const stillValid = verifyPasswordResetToken(db, token).valid;
            return sendHtml(
              res,
              result.status || 400,
              renderResetPasswordPage({ token, valid: stillValid, error: result.message })
            );
          }
          clearSessionCookie(req, res);
          return sendHtml(res, 200, renderResetPasswordPage({ done: true }));
        }
      }

      if (pathname === '/admin/logout' && method === 'POST') {
        const cookies = parseCookies(req);
        const auth = authenticateSession(db, cookies[SESSION_COOKIE]);
        const body = await readBody(req);
        if (auth && verifyAdminCsrf(auth, body)) {
          logoutSession(db, cookies[SESSION_COOKIE], ip);
        }
        clearSessionCookie(req, res);
        return redirect(res, '/admin/login?notice=logged_out');
      }

      /* ---------------- AUTHENTICATED ADMIN DASHBOARD ROUTES ---------------- */
      if (pathname === '/admin' || pathname.startsWith('/admin/')) {
        const cookies = parseCookies(req);
        const auth = authenticateSession(db, cookies[SESSION_COOKIE]);
        if (!auth) {
          return redirect(res, '/admin/login');
        }

        const overview = getDashboardOverview(db);

        if (pathname === '/admin' || pathname === '/admin/dashboard') {
          return sendHtml(res, 200, renderOverviewPage({ auth, overview }));
        }

        // Subscribers section
        if (pathname === '/admin/subscribers' && method === 'GET') {
          const query = {
            search: url.searchParams.get('search') || '',
            status: url.searchParams.get('status') || '',
            sort: url.searchParams.get('sort') || 'desc',
            page: url.searchParams.get('page') || '1',
          };
          const flashText = url.searchParams.get('flash');
          const flash = flashText ? { type: url.searchParams.get('ft') || 'ok', text: flashText } : null;
          const data = listSubscribers(db, query);
          return sendHtml(res, 200, renderSubscribersPage({ auth, overviewCounts: overview.counts, data, query, flash }));
        }

        if (pathname === '/admin/subscribers/export.csv' && method === 'GET') {
          const all = db
            .prepare('SELECT id, email, status, confirmed_at, unsubscribed_at, created_at FROM newsletter_subscribers ORDER BY created_at DESC')
            .all();
          const header = ['id', 'email', 'status', 'confirmed_at', 'unsubscribed_at', 'created_at'];
          const lines = [header.map(csvCell).join(',')];
          for (const r of all) lines.push(header.map((h) => csvCell(r[h])).join(','));
          res.writeHead(200, {
            'Content-Type': 'text/csv; charset=utf-8',
            'Content-Disposition': 'attachment; filename="youthsatheart-subscribers.csv"',
          });
          res.end(lines.join('\r\n'));
          return;
        }

        if (pathname === '/admin/subscribers/update' && method === 'POST') {
          const body = await readBody(req);
          if (!verifyAdminCsrf(auth, body)) return sendJson(res, 403, { ok: false, message: 'Invalid CSRF token.' });
          const r = updateSubscriberStatus(db, Number(body.id), String(body.status || ''), { adminId: auth.admin.id, ip });
          return redirect(res, `/admin/subscribers?ft=${r.ok ? 'ok' : 'err'}&flash=${encodeURIComponent(r.message)}`);
        }

        if (pathname === '/admin/subscribers/delete' && method === 'POST') {
          const body = await readBody(req);
          if (!verifyAdminCsrf(auth, body)) return sendJson(res, 403, { ok: false, message: 'Invalid CSRF token.' });
          const r = deleteSubscriber(db, Number(body.id), { adminId: auth.admin.id, ip });
          return redirect(res, `/admin/subscribers?ft=${r.ok ? 'ok' : 'err'}&flash=${encodeURIComponent(r.message)}`);
        }

        // Dynamic submission sections: volunteers, partnerships, programs, contacts, events, donations
        const secMatch = pathname.match(
          /^\/admin\/(volunteers|partnerships|programs|contacts|events|donations)(?:\/(update|delete|export\.csv))?$/
        );
        if (secMatch) {
          const sectionKey = secMatch[1];
          const action = secMatch[2] || '';
          const section = SUBMISSION_SECTIONS[sectionKey];

          if (action === '' && method === 'GET') {
            const query = {
              search: url.searchParams.get('search') || '',
              status: url.searchParams.get('status') || '',
              sort: url.searchParams.get('sort') || 'desc',
              page: url.searchParams.get('page') || '1',
            };
            const flashText = url.searchParams.get('flash');
            const flash = flashText ? { type: url.searchParams.get('ft') || 'ok', text: flashText } : null;
            const data = listSubmissions(db, sectionKey, query);
            return sendHtml(res, 200, renderSubmissionsPage({ auth, counts: overview.counts, data, query, flash }));
          }

          if (action === 'export.csv' && method === 'GET') {
            const rows = db.prepare(`SELECT * FROM ${section.table} ORDER BY created_at DESC`).all();
            const lines = [section.csvCols.map(csvCell).join(',')];
            for (const r of rows) lines.push(section.csvCols.map((c) => csvCell(r[c])).join(','));
            res.writeHead(200, {
              'Content-Type': 'text/csv; charset=utf-8',
              'Content-Disposition': `attachment; filename="youthsatheart-${sectionKey}.csv"`,
            });
            res.end(lines.join('\r\n'));
            return;
          }

          if (action === 'update' && method === 'POST') {
            const body = await readBody(req);
            if (!verifyAdminCsrf(auth, body)) return sendJson(res, 403, { ok: false, message: 'Invalid CSRF token.' });
            const r = updateSubmissionRecord(db, sectionKey, Number(body.id), {
              status: String(body.status || ''),
              adminNotes: body.admin_notes,
              adminId: auth.admin.id,
              ip,
            });
            return redirect(res, `/admin/${sectionKey}?ft=${r.ok ? 'ok' : 'err'}&flash=${encodeURIComponent(r.message)}`);
          }

          if (action === 'delete' && method === 'POST') {
            const body = await readBody(req);
            if (!verifyAdminCsrf(auth, body)) return sendJson(res, 403, { ok: false, message: 'Invalid CSRF token.' });
            const r = deleteSubmissionRecord(db, sectionKey, Number(body.id), { adminId: auth.admin.id, ip });
            return redirect(res, `/admin/${sectionKey}?ft=${r.ok ? 'ok' : 'err'}&flash=${encodeURIComponent(r.message)}`);
          }
        }

        if (pathname === '/admin/notifications' && method === 'GET') {
          const notifications = db.prepare('SELECT * FROM notification_logs ORDER BY created_at DESC LIMIT 100').all();
          const audits = db.prepare('SELECT * FROM admin_audit_logs ORDER BY created_at DESC LIMIT 100').all();
          return sendHtml(res, 200, renderNotificationsPage({ auth, counts: overview.counts, notifications, audits }));
        }

        if (pathname === '/admin/account' && method === 'GET') {
          const activeSessionCount = Number(
            db.prepare('SELECT COUNT(*) AS c FROM admin_sessions WHERE admin_user_id = ?').get(auth.admin.id).c
          );
          const flashText = url.searchParams.get('flash');
          const flash = flashText ? { type: url.searchParams.get('ft') || 'ok', text: flashText } : null;
          return sendHtml(res, 200, renderAccountPage({ auth, counts: overview.counts, activeSessionCount, flash }));
        }

        if (pathname === '/admin/account/password' && method === 'POST') {
          const body = await readBody(req);
          if (!verifyAdminCsrf(auth, body)) return sendJson(res, 403, { ok: false, message: 'Invalid CSRF token.' });
          const r = await changeAdminPassword(db, {
            auth,
            currentPassword: body.current_password,
            newPassword: body.new_password,
            confirmPassword: body.confirm_password,
            ip,
          });
          if (r.ok && r.newSessionToken) {
            setSessionCookie(req, res, r.newSessionToken);
          }
          const activeSessionCount = Number(
            db.prepare('SELECT COUNT(*) AS c FROM admin_sessions WHERE admin_user_id = ?').get(auth.admin.id).c
          );
          const refreshedAuth = r.ok && r.newCsrf ? { ...auth, csrfToken: r.newCsrf } : auth;
          return sendHtml(
            res,
            r.ok ? 200 : r.status || 422,
            renderAccountPage({
              auth: refreshedAuth,
              counts: overview.counts,
              activeSessionCount,
              flash: { type: r.ok ? 'ok' : 'err', text: r.message },
            })
          );
        }

        return redirect(res, '/admin/dashboard');
      }

      /* ---------------- OPTIONAL LOCAL STATIC SITE SERVING (DEV/TEST ONLY) ---------------- */
      if (cfg.servePublicSite && method === 'GET') {
        const rel = pathname === '/' ? 'index.html' : pathname.replace(/^\/+/, '');
        if (!rel.startsWith('backend') && !rel.startsWith('hostinger-app') && !rel.startsWith('.')) {
          const full = path.resolve(SITE_ROOT, rel);
          if (full.startsWith(SITE_ROOT) && fs.existsSync(full) && fs.statSync(full).isFile()) {
            const ext = path.extname(full).toLowerCase();
            res.writeHead(200, { 'Content-Type': STATIC_MIME[ext] || 'application/octet-stream' });
            fs.createReadStream(full).pipe(res);
            return;
          }
        }
      }

      if (pathname === '/' && method === 'GET') {
        return sendJson(res, 200, {
          ok: true,
          organization: 'Youths at Heart Corporation',
          message: 'API server is running.',
        });
      }

      return sendJson(res, 404, { ok: false, message: 'Not found.' });
    } catch (err) {
      if (err?.message === 'PAYLOAD_TOO_LARGE') {
        return sendJson(res, 413, { ok: false, message: 'Submission payload is too large.' });
      }
      if (err?.message === 'INVALID_JSON') {
        return sendJson(res, 400, { ok: false, message: 'Invalid JSON request body.' });
      }
      console.error('[server error]', err?.message || 'Unexpected error');
      return sendJson(res, 500, { ok: false, message: 'An unexpected server error occurred. Please try again.' });
    }
  });
}

// Direct CLI launch
const isMain = process.argv[1] && path.resolve(process.argv[1]) === path.resolve(fileURLToPath(import.meta.url));
if (isMain) {
  const cfg = getConfig();
  getDb();
  const server = createAppServer();
  server.listen(cfg.port, '0.0.0.0', () => {
    console.log(`Youths at Heart backend listening on http://0.0.0.0:${cfg.port}`);
  });
}
