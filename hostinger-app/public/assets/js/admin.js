/* Youths at Heart Corporation — Admin UI Helpers (CSP-safe, zero inline JS) */
(() => {
  /* Show / hide password toggles */
  document.querySelectorAll('[data-pw-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.getAttribute('data-pw-toggle') || '');
      if (!target) return;
      const show = target.type === 'password';
      target.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-pressed', String(show));
    });
  });

  /* Live password strength meter & 5-rule checklist */
  document.querySelectorAll('[data-pw-strength]').forEach((input) => {
    const meterId = input.getAttribute('data-pw-strength') || '';
    const box = document.getElementById(meterId);
    if (!box) return;
    const bar = box.querySelector('[data-pw-bar]');
    const label = box.querySelector('[data-pw-label]');
    const rules = {
      len: box.querySelector('[data-rule="len"]'),
      upper: box.querySelector('[data-rule="upper"]'),
      lower: box.querySelector('[data-rule="lower"]'),
      num: box.querySelector('[data-rule="num"]'),
      sym: box.querySelector('[data-rule="sym"]'),
    };
    const update = () => {
      const v = input.value || '';
      const checks = {
        len: v.length >= 10,
        upper: /[A-Z]/.test(v),
        lower: /[a-z]/.test(v),
        num: /[0-9]/.test(v),
        sym: /[^A-Za-z0-9]/.test(v),
      };
      let score = 0;
      Object.keys(checks).forEach((k) => {
        if (checks[k]) score++;
        if (rules[k]) rules[k].classList.toggle('is-met', checks[k]);
      });
      if (v.length >= 14 && score === 5) score = 6;
      const pct = v.length === 0 ? 0 : Math.min(100, Math.round((score / 6) * 100));
      const tone = score <= 2 ? 'weak' : score <= 4 ? 'fair' : 'strong';
      const txt =
        v.length === 0
          ? 'Enter a strong password'
          : tone === 'weak'
            ? 'Weak password'
            : tone === 'fair'
              ? 'Moderate — satisfy all rules below'
              : 'Strong password';
      if (bar) {
        bar.style.width = pct + '%';
        bar.setAttribute('data-tone', tone);
      }
      if (label) label.textContent = txt;
    };
    input.addEventListener('input', update);
    update();
  });

  /* Confirm destructive delete actions */
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const msg = form.getAttribute('data-confirm') || 'Are you sure you want to delete this record?';
      if (!window.confirm(msg)) {
        event.preventDefault();
      }
    });
  });

  /* Loading state on auth & password forms */
  document.querySelectorAll('form[data-loading-text]').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.disabled) {
        btn.disabled = true;
        btn.textContent = form.getAttribute('data-loading-text') || 'Please wait...';
      }
    });
  });
})();
