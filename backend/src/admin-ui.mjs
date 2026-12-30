import { escapeHtml } from './security.mjs';
import { SUBMISSION_SECTIONS } from './services.mjs';

const ADMIN_CSS = `
:root{
  --navy:#0f2442;--deep:#09172b;--gold:#c99422;--gold-soft:#ebc367;--gold-text:#855c0e;
  --bg:#f4f6f9;--card:#ffffff;--ink:#162436;--muted:#526377;--line:#dce3ec;
  --ok:#14532d;--ok-bg:#eaf6ee;--warn:#854d0e;--warn-bg:#fef9e7;--err:#991b1b;--err-bg:#fef2f2;--info:#1e3a5f;--info-bg:#edf3fa;
}
*,*::before,*::after{box-sizing:border-box}
body{margin:0;font-family:"Plus Jakarta Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif;background:var(--bg);color:var(--ink);font-size:15px;line-height:1.55}
a{color:var(--navy);text-decoration:none}
a:hover{text-decoration:underline}
button,input,select,textarea{font:inherit}
:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
.adm-shell{min-height:100vh;display:grid;grid-template-columns:260px 1fr}
.adm-sidebar{background:var(--deep);color:#fff;padding:22px 16px;display:flex;flex-direction:column;gap:18px;border-right:1px solid rgba(255,255,255,.08)}
.adm-brand{display:flex;align-items:center;gap:11px;color:#fff;font-weight:800;font-size:.95rem;padding:4px 6px}
.adm-brand:hover{text-decoration:none}
.adm-brand-badge{width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,var(--gold) 0%,var(--gold-soft) 100%);color:var(--deep);display:grid;place-items:center;font-weight:900;font-size:.92rem;flex-shrink:0}
.adm-brand small{display:block;color:var(--gold-soft);font-size:.7rem;letter-spacing:.14em;text-transform:uppercase;font-weight:700;margin-top:2px}
.adm-nav-group{font-size:.68rem;letter-spacing:.15em;text-transform:uppercase;color:rgba(255,255,255,.45);font-weight:700;padding:10px 12px 4px}
.adm-nav{display:flex;flex-direction:column;gap:3px}
.adm-nav a{display:flex;align-items:center;justify-content:space-between;gap:8px;color:rgba(255,255,255,.82);padding:9px 12px;border-radius:9px;font-weight:600;font-size:.9rem;transition:background .16s ease,color .16s ease}
.adm-nav a:hover,.adm-nav a.is-active{background:rgba(255,255,255,.12);color:#fff;text-decoration:none}
.adm-nav a.is-active{border-left:3px solid var(--gold-soft);padding-left:9px}
.adm-pill{background:rgba(235,195,103,.2);color:var(--gold-soft);font-size:.72rem;font-weight:700;padding:2px 8px;border-radius:999px}
.adm-sidebar-foot{margin-top:auto;padding-top:16px;border-top:1px solid rgba(255,255,255,.12);font-size:.83rem;color:rgba(255,255,255,.74)}
.adm-mobile-bar{display:none;background:var(--deep);color:#fff;padding:12px 16px;align-items:center;justify-content:space-between;border-bottom:2px solid var(--gold)}
.adm-main{padding:28px 34px;max-width:1280px;width:100%;min-width:0}
.adm-top{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:22px;flex-wrap:wrap}
.adm-top h1{margin:0;font-size:1.6rem;color:var(--navy);letter-spacing:-.02em}
.adm-sub{margin:4px 0 0;color:var(--muted);font-size:.9rem}
.adm-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:14px;margin-bottom:24px}
.adm-stat{background:var(--card);border:1px solid var(--line);border-top:3px solid var(--gold);border-radius:12px;padding:16px 18px;display:block;transition:transform .16s ease,box-shadow .16s ease}
a.adm-stat:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(15,36,66,.07);text-decoration:none}
.adm-stat span{display:block;font-size:.73rem;text-transform:uppercase;letter-spacing:.09em;color:var(--muted);font-weight:700}
.adm-stat strong{display:block;font-size:1.85rem;color:var(--navy);margin-top:4px;line-height:1.1}
.adm-stat small{display:block;margin-top:6px;font-size:.78rem;color:var(--gold-text);font-weight:600}
.adm-card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px;margin-bottom:20px;box-shadow:0 3px 12px rgba(15,36,66,.04)}
.adm-card h2{margin:0 0 14px;font-size:1.12rem;color:var(--navy)}
.adm-filters{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:16px}
.adm-filters input,.adm-filters select{padding:8px 11px;border:1px solid #c5ceda;border-radius:8px;background:#fcfbf9;font-size:.88rem}
.adm-filters input[type="search"]{min-width:220px;flex:1 1 220px}
.adm-table-wrap{overflow-x:auto}
.adm-table{width:100%;border-collapse:collapse;font-size:.88rem}
.adm-table th,.adm-table td{text-align:left;padding:11px 12px;border-bottom:1px solid var(--line);vertical-align:top}
.adm-table th{font-size:.74rem;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);background:#f9fbfd;white-space:nowrap}
.adm-badge{display:inline-flex;align-items:center;padding:3px 9px;border-radius:999px;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap}
.adm-badge.new,.adm-badge.pending,.adm-badge.unconfigured{background:var(--warn-bg);color:var(--warn)}
.adm-badge.under_review{background:var(--info-bg);color:var(--info)}
.adm-badge.approved,.adm-badge.resolved,.adm-badge.subscribed,.adm-badge.sent{background:var(--ok-bg);color:var(--ok)}
.adm-badge.declined,.adm-badge.unsubscribed,.adm-badge.failed{background:var(--err-bg);color:var(--err)}
.adm-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:38px;padding:8px 15px;border-radius:8px;border:1px solid var(--navy);background:var(--navy);color:#fff;font-weight:600;font-size:.86rem;cursor:pointer;transition:opacity .15s ease,background .15s ease}
.adm-btn:hover{background:var(--deep);text-decoration:none}
.adm-btn:disabled{opacity:.65;cursor:not-allowed}
.adm-btn.secondary{background:#fff;color:var(--navy);border-color:#c5ceda}
.adm-btn.secondary:hover{background:#f3f6fa}
.adm-btn.gold{background:var(--gold);border-color:var(--gold);color:var(--deep);font-weight:700}
.adm-btn.danger{background:#fff;color:var(--err);border-color:#e5b4b4}
.adm-btn.danger:hover{background:var(--err);color:#fff;border-color:var(--err)}
.adm-btn.sm{min-height:32px;padding:5px 10px;font-size:.8rem}
.adm-alert{padding:12px 15px;border-radius:10px;margin-bottom:16px;font-weight:600;font-size:.9rem;border:1px solid transparent}
.adm-alert.ok{background:var(--ok-bg);color:var(--ok);border-color:#b7dec4}
.adm-alert.err{background:var(--err-bg);color:var(--err);border-color:#ecc4c5}
.adm-alert.info{background:var(--info-bg);color:var(--info);border-color:#c8d6e8}
.adm-empty{padding:36px 20px;text-align:center;color:var(--muted);background:#fbfcfe;border:1px dashed var(--line);border-radius:10px}
.adm-empty strong{display:block;color:var(--navy);font-size:1rem;margin-bottom:4px}
.adm-details{margin-top:8px}
.adm-details summary{cursor:pointer;color:var(--navy);font-weight:700;font-size:.82rem}
.adm-detail-box{margin-top:8px;padding:12px 14px;background:#f8fafc;border:1px solid var(--line);border-radius:9px;display:grid;gap:6px;font-size:.85rem}
.adm-detail-box pre{margin:4px 0 0;white-space:pre-wrap;font-family:inherit;color:var(--ink)}
.adm-pager{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:16px;flex-wrap:wrap;font-size:.86rem;color:var(--muted)}
.adm-field{display:flex;flex-direction:column;gap:5px;font-weight:600;font-size:.86rem;color:var(--ink)}
.adm-field input,.adm-field select,.adm-field textarea{width:100%;padding:10px 12px;border:1.5px solid #c5ceda;border-radius:9px;background:#fcfbf9;color:var(--ink)}
.adm-field input:focus,.adm-field select:focus,.adm-field textarea:focus{border-color:var(--navy);background:#fff}
.pw-wrap{position:relative;display:flex;align-items:center}
.pw-wrap input{padding-right:66px}
.pw-toggle{position:absolute;right:8px;border:0;background:transparent;color:var(--navy);font-size:.78rem;font-weight:700;padding:5px 8px;border-radius:6px;cursor:pointer}
.pw-toggle:hover{background:#edf2f8}
.pw-meter{height:6px;border-radius:999px;background:#e2e8f0;overflow:hidden;margin-top:6px}
.pw-meter-bar{height:100%;width:0;transition:width .2s ease,background .2s ease}
.pw-rules{list-style:none;margin:8px 0 0;padding:0;display:grid;grid-template-columns:repeat(2,1fr);gap:4px 10px;font-size:.78rem;color:var(--muted);font-weight:500}
.pw-rules li::before{content:"\\2022 ";font-weight:700}
.pw-rules li.ok{color:var(--ok);font-weight:700}
.pw-rules li.ok::before{content:"\\2713 "}
.adm-auth-wrap{min-height:100vh;display:grid;place-items:center;padding:24px;background:linear-gradient(155deg,#09172b 0%,#153159 100%)}
.adm-auth-card{width:100%;max-width:440px;background:#fff;border-radius:16px;padding:34px 30px;box-shadow:0 24px 60px rgba(0,0,0,.35);border-top:4px solid var(--gold)}
.adm-auth-card h1{margin:14px 0 6px;font-size:1.5rem;color:var(--navy)}
.adm-auth-card .lead{margin:0 0 20px;color:var(--muted);font-size:.92rem}
.adm-auth-links{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:16px;font-size:.86rem;flex-wrap:wrap}
@media(max-width:900px){
  .adm-shell{grid-template-columns:1fr}
  .adm-mobile-bar{display:flex}
  .adm-sidebar{display:none}
  .adm-sidebar.is-open{display:flex}
  .adm-main{padding:18px 16px}
  .pw-rules{grid-template-columns:1fr}
}
`;

const ADMIN_CLIENT_JS = `
(() => {
  // Mobile sidebar drawer toggle
  const menuBtn = document.getElementById('adm-menu-toggle');
  const sidebar = document.getElementById('adm-sidebar');
  if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', () => {
      const open = sidebar.classList.toggle('is-open');
      menuBtn.setAttribute('aria-expanded', String(open));
    });
  }

  // Show/hide password toggles
  document.querySelectorAll('[data-pw-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.pwToggle);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  // Live password strength indicator & policy checklist
  document.querySelectorAll('[data-pw-strength]').forEach((input) => {
    const bar = document.getElementById(input.dataset.pwStrength + '-bar');
    const label = document.getElementById(input.dataset.pwStrength + '-label');
    const rules = {
      len: document.getElementById(input.dataset.pwStrength + '-r-len'),
      up: document.getElementById(input.dataset.pwStrength + '-r-up'),
      lo: document.getElementById(input.dataset.pwStrength + '-r-lo'),
      num: document.getElementById(input.dataset.pwStrength + '-r-num'),
      sym: document.getElementById(input.dataset.pwStrength + '-r-sym'),
    };
    const update = () => {
      const v = input.value || '';
      const checks = {
        len: v.length >= 10,
        up: /[A-Z]/.test(v),
        lo: /[a-z]/.test(v),
        num: /[0-9]/.test(v),
        sym: /[^A-Za-z0-9]/.test(v),
      };
      let score = 0;
      for (const [k, ok] of Object.entries(checks)) {
        if (ok) score++;
        if (rules[k]) rules[k].classList.toggle('ok', ok);
      }
      if (v.length >= 14 && score === 5) score = 6;
      const pct = v.length === 0 ? 0 : Math.min(100, Math.round((score / 6) * 100));
      const palette = ['#dc2626', '#dc2626', '#d97706', '#ca8a04', '#16a34a', '#15803d', '#14532d'];
      const texts = ['', 'Very weak', 'Weak', 'Fair', 'Good', 'Strong', 'Very strong'];
      if (bar) {
        bar.style.width = pct + '%';
        bar.style.background = palette[score] || '#dc2626';
      }
      if (label) label.textContent = v.length ? 'Strength: ' + texts[score] : 'Minimum 10 characters with upper, lower, number, and symbol';
    };
    input.addEventListener('input', update);
    update();
  });

  // Loading button states & destructive confirmations
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!window.confirm(form.dataset.confirm)) {
        e.preventDefault();
      }
    });
  });

  document.querySelectorAll('form[data-loading-btn]').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"]');
      if (btn) {
        btn.disabled = true;
        btn.textContent = form.dataset.loadingBtn || 'Processing...';
      }
    });
  });
})();
`;

function renderDocument(title, bodyHtml) {
  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>${escapeHtml(title)} | Youths at Heart Admin</title>
  <style>${ADMIN_CSS}</style>
</head>
<body>
${bodyHtml}
<script>${ADMIN_CLIENT_JS}</script>
</body>
</html>`;
}

function renderPasswordStrengthFields(prefix, labelNew = 'New Password', labelConfirm = 'Confirm New Password') {
  return `
    <div class="adm-field">
      <label for="${prefix}-new">${escapeHtml(labelNew)}</label>
      <div class="pw-wrap">
        <input id="${prefix}-new" name="new_password" type="password" required minlength="10" autocomplete="new-password" data-pw-strength="${prefix}">
        <button class="pw-toggle" type="button" data-pw-toggle="${prefix}-new" aria-label="Show password">Show</button>
      </div>
      <div class="pw-meter" aria-hidden="true"><div class="pw-meter-bar" id="${prefix}-bar"></div></div>
      <small id="${prefix}-label" style="color:var(--muted);font-weight:500;">Minimum 10 characters with upper, lower, number, and symbol</small>
      <ul class="pw-rules">
        <li id="${prefix}-r-len">10+ characters</li>
        <li id="${prefix}-r-up">Uppercase letter</li>
        <li id="${prefix}-r-lo">Lowercase letter</li>
        <li id="${prefix}-r-num">Number (0-9)</li>
        <li id="${prefix}-r-sym">Symbol (@, #, !, $)</li>
      </ul>
    </div>
    <div class="adm-field">
      <label for="${prefix}-confirm">${escapeHtml(labelConfirm)}</label>
      <div class="pw-wrap">
        <input id="${prefix}-confirm" name="confirm_password" type="password" required minlength="10" autocomplete="new-password">
        <button class="pw-toggle" type="button" data-pw-toggle="${prefix}-confirm" aria-label="Show password">Show</button>
      </div>
    </div>
  `;
}

export function renderLoginPage({ error = null, notice = null, hasSetup = false } = {}) {
  return renderDocument(
    'Administrator Sign In',
    `<div class="adm-auth-wrap">
      <div class="adm-auth-card">
        <div style="display:flex;align-items:center;gap:12px;">
          <div class="adm-brand-badge">YH</div>
          <div><strong style="color:var(--navy);font-size:.95rem;">Youths at Heart Corporation</strong><br><small style="color:var(--gold-text);font-weight:700;letter-spacing:.12em;text-transform:uppercase;">Private Administration</small></div>
        </div>
        <h1>Administrator Sign In</h1>
        <p class="lead">Authorized Youths at Heart Corporation staff only.</p>
        ${error ? `<div class="adm-alert err" role="alert">${escapeHtml(error)}</div>` : ''}
        ${notice ? `<div class="adm-alert ok" role="status">${escapeHtml(notice)}</div>` : ''}
        ${
          hasSetup
            ? `<div class="adm-alert info">No administrator account is initialized yet. Complete <a href="/admin/setup" style="text-decoration:underline;">one-time protected setup</a> or run CLI setup.</div>`
            : ''
        }
        <form method="post" action="/admin/login" style="display:grid;gap:14px;" data-loading-btn="Signing in...">
          <div class="adm-field">
            <label for="adm-email">Administrator Email</label>
            <input id="adm-email" name="email" type="email" required autocomplete="username" placeholder="youthatheart@gmail.com">
          </div>
          <div class="adm-field">
            <label for="adm-pass">Password</label>
            <div class="pw-wrap">
              <input id="adm-pass" name="password" type="password" required autocomplete="current-password">
              <button class="pw-toggle" type="button" data-pw-toggle="adm-pass" aria-label="Show password">Show</button>
            </div>
          </div>
          <button class="adm-btn" type="submit" style="width:100%;min-height:44px;margin-top:4px;">Sign In</button>
        </form>
        <div class="adm-auth-links">
          <a href="/admin/forgot-password">Forgot Password?</a>
          <a href="https://amadipromise16.github.io/youthsatheart/">&larr; Public Website</a>
        </div>
      </div>
    </div>`
  );
}

export function renderSetupPage({ error = null, enabled = false } = {}) {
  return renderDocument(
    'Initial Administrator Setup',
    `<div class="adm-auth-wrap">
      <div class="adm-auth-card">
        <div class="adm-brand-badge">YH</div>
        <h1>One-Time Administrator Setup</h1>
        <p class="lead">Create the first Youths at Heart Corporation administrator account. This page locks permanently once completed.</p>
        ${error ? `<div class="adm-alert err" role="alert">${escapeHtml(error)}</div>` : ''}
        ${
          !enabled
            ? `<div class="adm-alert info">Web setup is disabled because <code>ADMIN_SETUP_TOKEN</code> is not set on the server. Initialize your administrator account securely via CLI (<code>node src/setup-admin.mjs</code>) or set <code>ADMIN_SETUP_TOKEN</code> temporarily in server environment variables.</div><p><a href="/admin/login">&larr; Back to Sign In</a></p>`
            : `<form method="post" action="/admin/setup" style="display:grid;gap:14px;" data-loading-btn="Creating account...">
                <div class="adm-field">
                  <label for="setup-token">Server Setup Authorization Token</label>
                  <input id="setup-token" name="setup_token" type="password" required autocomplete="off">
                </div>
                <div class="adm-field">
                  <label for="setup-name">Administrator Full Name</label>
                  <input id="setup-name" name="name" type="text" required placeholder="Youths at Heart Administrator">
                </div>
                <div class="adm-field">
                  <label for="setup-email">Official Administrator Email</label>
                  <input id="setup-email" name="email" type="email" required value="youthatheart@gmail.com">
                </div>
                ${renderPasswordStrengthFields('setup', 'Choose Administrator Password', 'Confirm Password')}
                <button class="adm-btn" type="submit" style="width:100%;min-height:44px;">Complete Initial Setup</button>
              </form>`
        }
      </div>
    </div>`
  );
}

export function renderForgotPasswordPage({ error = null, sentMessage = null } = {}) {
  return renderDocument(
    'Forgot Password',
    `<div class="adm-auth-wrap">
      <div class="adm-auth-card">
        <div class="adm-brand-badge">YH</div>
        <h1>Forgot Password</h1>
        <p class="lead">Enter the email address associated with your administrator account. We will send a single-use, time-limited password reset link.</p>
        ${error ? `<div class="adm-alert err" role="alert">${escapeHtml(error)}</div>` : ''}
        ${sentMessage ? `<div class="adm-alert ok" role="status">${escapeHtml(sentMessage)}</div>` : ''}
        <form method="post" action="/admin/forgot-password" style="display:grid;gap:14px;" data-loading-btn="Sending reset link...">
          <div class="adm-field">
            <label for="fp-email">Administrator Email Address</label>
            <input id="fp-email" name="email" type="email" required autocomplete="email" placeholder="youthatheart@gmail.com">
          </div>
          <button class="adm-btn" type="submit" style="width:100%;min-height:44px;">Send Reset Link</button>
        </form>
        <div class="adm-auth-links">
          <a href="/admin/login">&larr; Back to Login</a>
        </div>
      </div>
    </div>`
  );
}

export function renderResetPasswordPage({ token = '', valid = false, error = null, done = false } = {}) {
  return renderDocument(
    'Reset Password',
    `<div class="adm-auth-wrap">
      <div class="adm-auth-card">
        <div class="adm-brand-badge">YH</div>
        <h1>Reset Administrator Password</h1>
        ${
          done
            ? `<div class="adm-alert ok" role="status">Your password has been reset securely and all previous sessions were signed out. You can now sign in with your new password.</div>
               <a class="adm-btn" href="/admin/login" style="width:100%;min-height:44px;">Return to Admin Login</a>`
            : !valid
              ? `<div class="adm-alert err" role="alert">${escapeHtml(error || 'This password-reset link is invalid or expired.')}</div>
                 <div class="adm-auth-links">
                   <a href="/admin/forgot-password">Request a new reset link</a>
                   <a href="/admin/login">Back to Login</a>
                 </div>`
              : `<p class="lead">Choose a strong new password for your administrator account.</p>
                 ${error ? `<div class="adm-alert err" role="alert">${escapeHtml(error)}</div>` : ''}
                 <form method="post" action="/admin/reset-password" style="display:grid;gap:14px;" data-loading-btn="Resetting password...">
                   <input type="hidden" name="token" value="${escapeHtml(token)}">
                   ${renderPasswordStrengthFields('reset', 'New Password', 'Confirm New Password')}
                   <button class="adm-btn" type="submit" style="width:100%;min-height:44px;">Reset Password</button>
                 </form>
                 <div class="adm-auth-links">
                   <a href="/admin/login">&larr; Back to Login</a>
                 </div>`
        }
      </div>
    </div>`
  );
}

function renderAdminShell({ title, activeTab, auth, counts = {}, contentHtml }) {
  const navItem = (href, key, label, badge = null) =>
    `<a href="${href}" class="${activeTab === key ? 'is-active' : ''}"><span>${label}</span>${badge > 0 ? `<span class="adm-pill">${badge}</span>` : ''}</a>`;

  return renderDocument(
    title,
    `<div class="adm-mobile-bar">
      <strong>Youths at Heart Admin</strong>
      <button id="adm-menu-toggle" class="adm-btn secondary sm" type="button" aria-expanded="false" aria-controls="adm-sidebar">Menu</button>
    </div>
    <div class="adm-shell">
      <aside class="adm-sidebar" id="adm-sidebar">
        <a class="adm-brand" href="/admin/dashboard">
          <span class="adm-brand-badge">YH</span>
          <span>Youths at Heart<small>Admin Dashboard</small></span>
        </a>
        <div>
          <div class="adm-nav-group">Overview</div>
          <nav class="adm-nav" aria-label="Dashboard sections">
            ${navItem('/admin/dashboard', 'dashboard', 'Overview')}
            ${navItem('/admin/subscribers', 'subscribers', 'Newsletter Subscribers', counts.subscribers || 0)}
          </nav>
          <div class="adm-nav-group">Submissions</div>
          <nav class="adm-nav" aria-label="Submission categories">
            ${navItem('/admin/volunteers', 'volunteers', 'Volunteer Applications', counts.volunteersNew || 0)}
            ${navItem('/admin/partnerships', 'partnerships', 'Partnership Inquiries', counts.partnershipsNew || 0)}
            ${navItem('/admin/programs', 'programs', 'Program Inquiries', counts.programsNew || 0)}
            ${navItem('/admin/contacts', 'contacts', 'Contact Messages', counts.contactsNew || 0)}
            ${navItem('/admin/events', 'events', 'Event Inquiries', counts.eventsNew || 0)}
            ${navItem('/admin/donations', 'donations', 'Donation Inquiries', counts.donationsNew || 0)}
          </nav>
          <div class="adm-nav-group">System &amp; Security</div>
          <nav class="adm-nav" aria-label="System and security">
            ${navItem('/admin/notifications', 'notifications', 'Email &amp; Audit Logs')}
            ${navItem('/admin/account', 'account', 'Account &amp; Password')}
          </nav>
        </div>
        <div class="adm-sidebar-foot">
          <div>Signed in as<br><strong style="color:#fff;">${escapeHtml(auth.admin.name)}</strong></div>
          <div style="margin:2px 0 12px;word-break:break-word;">${escapeHtml(auth.admin.email)}</div>
          <form method="post" action="/admin/logout">
            <input type="hidden" name="_csrf" value="${escapeHtml(auth.csrfToken)}">
            <button class="adm-btn secondary" type="submit" style="width:100%;">Sign Out</button>
          </form>
        </div>
      </aside>
      <main class="adm-main">
        ${contentHtml}
      </main>
    </div>`
  );
}

export function renderOverviewPage({ auth, overview }) {
  const { counts, recent, notifications } = overview;
  const statCard = (href, label, value, sub) =>
    `<a class="adm-stat" href="${href}"><span>${label}</span><strong>${value}</strong><small>${sub}</small></a>`;

  const recentHtml =
    recent.length === 0
      ? `<div class="adm-empty"><strong>No submissions recorded yet</strong>When visitors submit forms on the public website, their genuine records will appear here immediately.</div>`
      : `<div class="adm-table-wrap"><table class="adm-table">
          <thead><tr><th>Ref</th><th>Category</th><th>Submitted By</th><th>Topic</th><th>Status</th><th>Date (UTC)</th></tr></thead>
          <tbody>
            ${recent
              .map(
                (r) => `<tr>
                  <td><a href="/admin/${escapeHtml(r.section)}"><strong>${escapeHtml(r.reference_code)}</strong></a></td>
                  <td>${escapeHtml(r.label)}</td>
                  <td><strong>${escapeHtml(r.sender)}</strong><br><small>${escapeHtml(r.email)}</small></td>
                  <td>${escapeHtml(r.summary)}</td>
                  <td><span class="adm-badge ${escapeHtml(r.status)}">${escapeHtml(r.status.replace('_', ' '))}</span></td>
                  <td><small>${escapeHtml(r.created_at)}</small></td>
                </tr>`
              )
              .join('')}
          </tbody>
        </table></div>`;

  const notifHtml =
    notifications.length === 0
      ? `<div class="adm-empty"><strong>No email notifications logged yet</strong>Delivery status for form alerts and security emails will appear here.</div>`
      : `<div class="adm-table-wrap"><table class="adm-table">
          <thead><tr><th>Time (UTC)</th><th>Event</th><th>Recipient</th><th>Provider</th><th>Status</th></tr></thead>
          <tbody>
            ${notifications
              .map(
                (n) => `<tr>
                  <td><small>${escapeHtml(n.created_at)}</small></td>
                  <td>${escapeHtml(n.event_type)}</td>
                  <td>${escapeHtml(n.recipient_email)}</td>
                  <td>${escapeHtml(n.provider)}</td>
                  <td><span class="adm-badge ${escapeHtml(n.status)}">${escapeHtml(n.status)}</span>${n.error_summary ? `<br><small style="color:var(--muted);">${escapeHtml(n.error_summary)}</small>` : ''}</td>
                </tr>`
              )
              .join('')}
          </tbody>
        </table></div>`;

  return renderAdminShell({
    title: 'Overview Dashboard',
    activeTab: 'dashboard',
    auth,
    counts,
    contentHtml: `
      <div class="adm-top">
        <div>
          <h1>Overview Dashboard</h1>
          <p class="adm-sub">Live database counts across every Youths at Heart Corporation submission form.</p>
        </div>
        <a class="adm-btn secondary" href="/admin/dashboard">Refresh Live Data</a>
      </div>
      <div class="adm-stats">
        ${statCard('/admin/subscribers', 'Newsletter Subscribers', counts.subscribers, `${counts.subscribersTotal} total · ${counts.subscribersPending} pending`)}
        ${statCard('/admin/volunteers', 'Volunteer Applications', counts.volunteers, `${counts.volunteersNew} new`)}
        ${statCard('/admin/partnerships', 'Partnership Inquiries', counts.partnerships, `${counts.partnershipsNew} new`)}
        ${statCard('/admin/programs', 'Program Inquiries', counts.programs, `${counts.programsNew} new`)}
        ${statCard('/admin/contacts', 'Contact Messages', counts.contacts, `${counts.contactsNew} new`)}
        ${statCard('/admin/events', 'Event Inquiries', counts.events, `${counts.eventsNew} new`)}
        ${statCard('/admin/donations', 'Donation Inquiries', counts.donations, `${counts.donationsNew} new`)}
      </div>
      <div class="adm-card">
        <h2>Recent Submissions</h2>
        ${recentHtml}
      </div>
      <div class="adm-card">
        <h2>Recent Email Notification Delivery</h2>
        ${notifHtml}
      </div>
    `,
  });
}

function renderRecordDetails(sectionKey, row) {
  const fields = [];
  if (sectionKey === 'volunteers') {
    fields.push(['Full Name', row.full_name]);
    fields.push(['Email', row.email]);
    if (row.phone) fields.push(['Phone', row.phone]);
    fields.push(['Area of Interest', row.interest]);
    if (row.relevant_experience) fields.push(['Experience', row.relevant_experience]);
    if (row.availability) fields.push(['Availability', row.availability]);
    fields.push(['Safeguarding Consent', row.safeguarding_consent ? 'Confirmed' : 'No']);
  } else if (sectionKey === 'partnerships') {
    fields.push(['Organization', row.organization]);
    fields.push(['Organization Type', row.organization_type]);
    fields.push(['Contact Person', row.contact_name]);
    fields.push(['Email', row.email]);
  } else if (sectionKey === 'programs') {
    fields.push(['Parent / Adult Name', row.parent_or_adult_name]);
    fields.push(['Email', row.email]);
    fields.push(['Program Interest', row.program_topic]);
    if (row.age_group) fields.push(['General Age Group', row.age_group]);
  } else {
    fields.push(['Name', row.name]);
    fields.push(['Email', row.email]);
    fields.push(['Topic', row.topic]);
  }
  fields.push(['Submitted (UTC)', row.created_at]);
  if (row.reviewed_at) fields.push(['Reviewed (UTC)', row.reviewed_at]);

  return `<details class="adm-details">
    <summary>View full submission details</summary>
    <div class="adm-detail-box">
      ${fields.map(([k, v]) => `<div><strong>${escapeHtml(k)}:</strong> ${escapeHtml(v)}</div>`).join('')}
      <div><strong>Message:</strong><pre>${escapeHtml(row.message)}</pre></div>
    </div>
  </details>`;
}

export function renderSubmissionsPage({ auth, counts, data, query, flash = null }) {
  const { section, rows, total, page, totalPages } = data;
  const qVal = query.search || '';
  const stVal = query.status || '';
  const sortVal = query.sort || 'desc';

  const makeUrl = (overrides = {}) => {
    const p = new URLSearchParams({
      search: overrides.search ?? qVal,
      status: overrides.status ?? stVal,
      sort: overrides.sort ?? sortVal,
      page: String(overrides.page ?? page),
    });
    for (const [k, v] of [...p.entries()]) {
      if (!v || (k === 'page' && v === '1') || (k === 'sort' && v === 'desc')) p.delete(k);
    }
    const qs = p.toString();
    return `/admin/${section.key}${qs ? '?' + qs : ''}`;
  };

  const rowsHtml =
    rows.length === 0
      ? `<div class="adm-empty"><strong>No ${escapeHtml(section.title.toLowerCase())} found</strong>${qVal || stVal ? 'Try clearing your search or status filter.' : 'No submissions have been received in this category yet.'}</div>`
      : `<div class="adm-table-wrap"><table class="adm-table">
          <thead><tr><th>Ref &amp; Date</th><th>Sender &amp; Summary</th><th>Status &amp; Review</th></tr></thead>
          <tbody>
            ${rows
              .map((row) => {
                const primaryName =
                  section.key === 'volunteers'
                    ? row.full_name
                    : section.key === 'partnerships'
                      ? `${row.contact_name} — ${row.organization}`
                      : section.key === 'programs'
                        ? row.parent_or_adult_name
                        : row.name;
                const topic =
                  section.key === 'volunteers'
                    ? row.interest
                    : section.key === 'partnerships'
                      ? row.organization_type
                      : section.key === 'programs'
                        ? row.program_topic
                        : row.topic;
                return `<tr>
                  <td style="white-space:nowrap;">
                    <strong>${escapeHtml(row.reference_code)}</strong><br>
                    <small style="color:var(--muted);">${escapeHtml(row.created_at)}</small><br>
                    <span class="adm-badge ${escapeHtml(row.status)}" style="margin-top:6px;">${escapeHtml(section.statusLabels[row.status] || row.status)}</span>
                  </td>
                  <td>
                    <strong>${escapeHtml(primaryName)}</strong> &middot; <a href="mailto:${escapeHtml(row.email)}">${escapeHtml(row.email)}</a><br>
                    <div style="color:var(--muted);font-size:.84rem;margin-top:2px;">${escapeHtml(topic)}</div>
                    <p style="margin:6px 0 0;color:var(--ink);">${escapeHtml(String(row.message).slice(0, 180))}${String(row.message).length > 180 ? '...' : ''}</p>
                    ${renderRecordDetails(section.key, row)}
                  </td>
                  <td style="min-width:220px;">
                    <form method="post" action="/admin/${escapeHtml(section.key)}/update" style="display:grid;gap:7px;">
                      <input type="hidden" name="_csrf" value="${escapeHtml(auth.csrfToken)}">
                      <input type="hidden" name="id" value="${row.id}">
                      <select name="status" aria-label="Status for ${escapeHtml(row.reference_code)}" style="padding:7px;border:1px solid #c5ceda;border-radius:7px;">
                        ${section.statuses
                          .map(
                            (st) =>
                              `<option value="${st}"${row.status === st ? ' selected' : ''}>${escapeHtml(section.statusLabels[st])}</option>`
                          )
                          .join('')}
                      </select>
                      <input name="admin_notes" value="${escapeHtml(row.admin_notes || '')}" placeholder="Internal review note..." style="padding:7px;border:1px solid #c5ceda;border-radius:7px;">
                      <div style="display:flex;gap:6px;">
                        <button class="adm-btn sm" type="submit" style="flex:1;">Save</button>
                      </div>
                    </form>
                    <form method="post" action="/admin/${escapeHtml(section.key)}/delete" style="margin-top:6px;" data-confirm="Permanently delete ${escapeHtml(row.reference_code)}? This cannot be undone.">
                      <input type="hidden" name="_csrf" value="${escapeHtml(auth.csrfToken)}">
                      <input type="hidden" name="id" value="${row.id}">
                      <button class="adm-btn danger sm" type="submit" style="width:100%;">Delete</button>
                    </form>
                  </td>
                </tr>`;
              })
              .join('')}
          </tbody>
        </table></div>`;

  return renderAdminShell({
    title: section.title,
    activeTab: section.key,
    auth,
    counts,
    contentHtml: `
      <div class="adm-top">
        <div>
          <h1>${escapeHtml(section.title)}</h1>
          <p class="adm-sub">${total} ${total === 1 ? 'record' : 'records'} in database</p>
        </div>
        <a class="adm-btn secondary" href="/admin/${escapeHtml(section.key)}/export.csv">Export CSV</a>
      </div>
      ${flash ? `<div class="adm-alert ${escapeHtml(flash.type)}" role="status">${escapeHtml(flash.text)}</div>` : ''}
      <div class="adm-card">
        <form class="adm-filters" method="get" action="/admin/${escapeHtml(section.key)}">
          <input type="search" name="search" value="${escapeHtml(qVal)}" placeholder="Search by reference, name, email, or text..." aria-label="Search records">
          <select name="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            ${section.statuses
              .map((st) => `<option value="${st}"${stVal === st ? ' selected' : ''}>${escapeHtml(section.statusLabels[st])}</option>`)
              .join('')}
          </select>
          <select name="sort" aria-label="Sort order">
            <option value="desc"${sortVal === 'desc' ? ' selected' : ''}>Newest first</option>
            <option value="asc"${sortVal === 'asc' ? ' selected' : ''}>Oldest first</option>
          </select>
          <button class="adm-btn" type="submit">Apply</button>
          ${qVal || stVal || sortVal !== 'desc' ? `<a class="adm-btn secondary" href="/admin/${escapeHtml(section.key)}">Reset</a>` : ''}
        </form>
        ${rowsHtml}
        ${
          totalPages > 1
            ? `<div class="adm-pager">
                <span>Page ${page} of ${totalPages} (${total} total)</span>
                <div style="display:flex;gap:8px;">
                  ${page > 1 ? `<a class="adm-btn secondary sm" href="${makeUrl({ page: page - 1 })}">&larr; Previous</a>` : ''}
                  ${page < totalPages ? `<a class="adm-btn secondary sm" href="${makeUrl({ page: page + 1 })}">Next &rarr;</a>` : ''}
                </div>
              </div>`
            : ''
        }
      </div>
    `,
  });
}

export function renderSubscribersPage({ auth, overviewCounts, data, query, flash = null }) {
  const { rows, total, counts, page, totalPages } = data;
  const qVal = query.search || '';
  const stVal = query.status || '';
  const sortVal = query.sort || 'desc';

  const tableHtml =
    rows.length === 0
      ? `<div class="adm-empty"><strong>No newsletter subscribers yet</strong>When visitors subscribe using the newsletter form on the website, their records appear here immediately.</div>`
      : `<div class="adm-table-wrap"><table class="adm-table">
          <thead><tr><th>Email Address</th><th>Status</th><th>Confirmed (UTC)</th><th>Subscribed (UTC)</th><th>Actions</th></tr></thead>
          <tbody>
            ${rows
              .map(
                (s) => `<tr>
                  <td><strong>${escapeHtml(s.email)}</strong></td>
                  <td><span class="adm-badge ${escapeHtml(s.status)}">${escapeHtml(s.status)}</span></td>
                  <td><small>${escapeHtml(s.confirmed_at || '—')}</small></td>
                  <td><small>${escapeHtml(s.created_at)}</small></td>
                  <td style="white-space:nowrap;">
                    <form method="post" action="/admin/subscribers/update" style="display:inline;">
                      <input type="hidden" name="_csrf" value="${escapeHtml(auth.csrfToken)}">
                      <input type="hidden" name="id" value="${s.id}">
                      <input type="hidden" name="status" value="${s.status === 'unsubscribed' ? 'subscribed' : 'unsubscribed'}">
                      <button class="adm-btn secondary sm" type="submit">${s.status === 'unsubscribed' ? 'Restore' : 'Unsubscribe'}</button>
                    </form>
                    <form method="post" action="/admin/subscribers/delete" style="display:inline;margin-left:4px;" data-confirm="Permanently delete subscriber ${escapeHtml(s.email)}?">
                      <input type="hidden" name="_csrf" value="${escapeHtml(auth.csrfToken)}">
                      <input type="hidden" name="id" value="${s.id}">
                      <button class="adm-btn danger sm" type="submit">Delete</button>
                    </form>
                  </td>
                </tr>`
              )
              .join('')}
          </tbody>
        </table></div>`;

  return renderAdminShell({
    title: 'Newsletter Subscribers',
    activeTab: 'subscribers',
    auth,
    counts: overviewCounts,
    contentHtml: `
      <div class="adm-top">
        <div>
          <h1>Newsletter Subscribers</h1>
          <p class="adm-sub">Verified subscriber records from the public newsletter form.</p>
        </div>
        <a class="adm-btn secondary" href="/admin/subscribers/export.csv">Export CSV</a>
      </div>
      ${flash ? `<div class="adm-alert ${escapeHtml(flash.type)}" role="status">${escapeHtml(flash.text)}</div>` : ''}
      <div class="adm-stats">
        <div class="adm-stat"><span>Active Subscribed</span><strong>${counts.subscribed}</strong></div>
        <div class="adm-stat"><span>Pending Opt-In</span><strong>${counts.pending}</strong></div>
        <div class="adm-stat"><span>Unsubscribed</span><strong>${counts.unsubscribed}</strong></div>
        <div class="adm-stat"><span>Total Records</span><strong>${counts.total}</strong></div>
      </div>
      <div class="adm-card">
        <form class="adm-filters" method="get" action="/admin/subscribers">
          <input type="search" name="search" value="${escapeHtml(qVal)}" placeholder="Search by email address...">
          <select name="status">
            <option value="">All statuses</option>
            <option value="subscribed"${stVal === 'subscribed' ? ' selected' : ''}>Subscribed</option>
            <option value="pending"${stVal === 'pending' ? ' selected' : ''}>Pending</option>
            <option value="unsubscribed"${stVal === 'unsubscribed' ? ' selected' : ''}>Unsubscribed</option>
          </select>
          <select name="sort">
            <option value="desc"${sortVal === 'desc' ? ' selected' : ''}>Newest first</option>
            <option value="asc"${sortVal === 'asc' ? ' selected' : ''}>Oldest first</option>
          </select>
          <button class="adm-btn" type="submit">Apply</button>
        </form>
        ${tableHtml}
        ${totalPages > 1 ? `<div class="adm-pager"><span>Page ${page} of ${totalPages} (${total} total)</span></div>` : ''}
      </div>
    `,
  });
}

export function renderNotificationsPage({ auth, counts, notifications, audits }) {
  return renderAdminShell({
    title: 'Email & Audit Logs',
    activeTab: 'notifications',
    auth,
    counts,
    contentHtml: `
      <div class="adm-top">
        <div>
          <h1>Email Notifications &amp; Security Audit Log</h1>
          <p class="adm-sub">Delivery telemetry and administrative security actions (never logs passwords or secrets).</p>
        </div>
      </div>
      <div class="adm-card">
        <h2>Email Notification Delivery History</h2>
        ${
          notifications.length === 0
            ? `<div class="adm-empty"><strong>No notification events logged yet</strong></div>`
            : `<div class="adm-table-wrap"><table class="adm-table">
                <thead><tr><th>Time (UTC)</th><th>Event</th><th>Recipient</th><th>Subject</th><th>Provider</th><th>Status</th></tr></thead>
                <tbody>
                  ${notifications
                    .map(
                      (n) => `<tr>
                        <td><small>${escapeHtml(n.created_at)}</small></td>
                        <td>${escapeHtml(n.event_type)}</td>
                        <td>${escapeHtml(n.recipient_email)}</td>
                        <td>${escapeHtml(n.subject)}</td>
                        <td>${escapeHtml(n.provider)}</td>
                        <td><span class="adm-badge ${escapeHtml(n.status)}">${escapeHtml(n.status)}</span>${n.error_summary ? `<br><small>${escapeHtml(n.error_summary)}</small>` : ''}</td>
                      </tr>`
                    )
                    .join('')}
                </tbody>
              </table></div>`
        }
      </div>
      <div class="adm-card">
        <h2>Security Audit Trail</h2>
        ${
          audits.length === 0
            ? `<div class="adm-empty"><strong>No audit events yet</strong></div>`
            : `<div class="adm-table-wrap"><table class="adm-table">
                <thead><tr><th>Time (UTC)</th><th>Action</th><th>Entity</th><th>Details</th></tr></thead>
                <tbody>
                  ${audits
                    .map(
                      (a) => `<tr>
                        <td><small>${escapeHtml(a.created_at)}</small></td>
                        <td><strong>${escapeHtml(a.action)}</strong></td>
                        <td>${escapeHtml((a.entity_type || '') + (a.entity_id ? ' #' + a.entity_id : ''))}</td>
                        <td><small>${escapeHtml(a.details_json || '—')}</small></td>
                      </tr>`
                    )
                    .join('')}
                </tbody>
              </table></div>`
        }
      </div>
    `,
  });
}

export function renderAccountPage({ auth, counts, activeSessionCount, flash = null }) {
  return renderAdminShell({
    title: 'Account & Password Security',
    activeTab: 'account',
    auth,
    counts,
    contentHtml: `
      <div class="adm-top">
        <div>
          <h1>Account &amp; Password Security</h1>
          <p class="adm-sub">Manage your administrator password and active sessions.</p>
        </div>
      </div>
      ${flash ? `<div class="adm-alert ${escapeHtml(flash.type)}" role="status">${escapeHtml(flash.text)}</div>` : ''}
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;align-items:start;">
        <div class="adm-card">
          <h2>Change Password</h2>
          <p style="margin:0 0 16px;color:var(--muted);font-size:.88rem;">Changing your password immediately signs out all other active sessions and sends a security alert to your verified administrator email.</p>
          <form method="post" action="/admin/account/password" style="display:grid;gap:14px;" data-loading-btn="Saving changes...">
            <input type="hidden" name="_csrf" value="${escapeHtml(auth.csrfToken)}">
            <div class="adm-field">
              <label for="cur-pw">Current Password</label>
              <div class="pw-wrap">
                <input id="cur-pw" name="current_password" type="password" required autocomplete="current-password">
                <button class="pw-toggle" type="button" data-pw-toggle="cur-pw" aria-label="Show password">Show</button>
              </div>
            </div>
            ${renderPasswordStrengthFields('chg', 'New Password', 'Confirm New Password')}
            <button class="adm-btn" type="submit" style="width:fit-content;min-height:42px;padding:10px 22px;">Save Changes</button>
          </form>
        </div>
        <div class="adm-card">
          <h2>Administrator Session Details</h2>
          <div style="display:grid;gap:10px;font-size:.9rem;">
            <div><strong>Name:</strong> ${escapeHtml(auth.admin.name)}</div>
            <div><strong>Email:</strong> ${escapeHtml(auth.admin.email)}</div>
            <div><strong>Role:</strong> ${escapeHtml(auth.admin.role)}</div>
            <div><strong>Last Sign-In (UTC):</strong> ${escapeHtml(auth.admin.lastLoginAt || 'Current session')}</div>
            <div><strong>Last Password Change:</strong> ${escapeHtml(auth.admin.passwordChangedAt || 'Initial setup')}</div>
            <div><strong>Active Sessions:</strong> ${activeSessionCount}</div>
          </div>
          <hr style="border:0;border-top:1px solid var(--line);margin:18px 0;">
          <form method="post" action="/admin/logout">
            <input type="hidden" name="_csrf" value="${escapeHtml(auth.csrfToken)}">
            <button class="adm-btn secondary" type="submit">Sign Out of Dashboard</button>
          </form>
        </div>
      </div>
    `,
  });
}

export function renderPublicStatusPage({ ok, title, message }) {
  return renderDocument(
    title,
    `<div class="adm-auth-wrap">
      <div class="adm-auth-card">
        <div class="adm-brand-badge">YH</div>
        <h1>${escapeHtml(title)}</h1>
        <div class="adm-alert ${ok ? 'ok' : 'err'}" role="status">${escapeHtml(message)}</div>
        <a class="adm-btn" href="https://amadipromise16.github.io/youthsatheart/" style="width:100%;min-height:44px;">Return to Youths at Heart Website</a>
      </div>
    </div>`
  );
}
