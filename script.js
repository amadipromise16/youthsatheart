/* ==========================================================================
   Youths at Heart Corporation — Site Interactions, Scroll Reveal & Forms
   ========================================================================== */

(() => {
  /*
   * OPTIONAL FORM BACKEND CONFIGURATION (GitHub Pages is static hosting):
   * Leave empty ('') to use honest email-draft delivery via info@youthsatheart.org.
   * When ready to connect an external form processor (e.g., Formspree, Basin, or a
   * serverless worker), paste your public endpoint URL below. Never put secret keys here.
   */
  const SITE_CONFIG = {
    organizationEmail: 'info@youthsatheart.org',
    formEndpoint: '',
    newsletterEndpoint: '',
  };

  const root = document.documentElement;
  root.classList.add('reveal-ready');

  /* 1. Sticky Header Elevation */
  const header = document.querySelector('.site-header');
  if (header) {
    const onScrollHeader = () => {
      header.classList.toggle('is-scrolled', window.scrollY > 12);
    };
    onScrollHeader();
    window.addEventListener('scroll', onScrollHeader, { passive: true });
  }

  /* 2. Desktop Dropdown Keyboard Support */
  const dropdowns = document.querySelectorAll('.nav-dropdown');
  dropdowns.forEach((dd) => {
    dd.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        dd.classList.remove('is-open');
        const trigger = dd.querySelector('.nav-dropdown-trigger');
        if (trigger) trigger.focus();
      }
    });
  });

  /* 3. Compact Accessible Mobile Navigation Drawer (3-line Hamburger) */
  const toggleBtn = document.querySelector('.nav-toggle');
  const drawer = document.getElementById('mobile-drawer');
  const backdrop = document.getElementById('drawer-backdrop');
  const closeBtn = document.querySelector('.drawer-close');

  function setDrawerOpen(isOpen, restoreFocus = false) {
    if (!drawer || !toggleBtn || !backdrop) return;
    drawer.classList.toggle('is-open', isOpen);
    backdrop.classList.toggle('is-open', isOpen);
    document.body.classList.toggle('drawer-open', isOpen);
    toggleBtn.setAttribute('aria-expanded', String(isOpen));
    drawer.setAttribute('aria-hidden', String(!isOpen));

    if (isOpen && closeBtn) {
      closeBtn.focus();
    } else if (!isOpen && restoreFocus) {
      toggleBtn.focus();
    }
  }

  if (toggleBtn && drawer && backdrop) {
    toggleBtn.addEventListener('click', () => {
      const nextState = !drawer.classList.contains('is-open');
      setDrawerOpen(nextState, !nextState);
    });

    if (closeBtn) {
      closeBtn.addEventListener('click', () => setDrawerOpen(false, true));
    }

    backdrop.addEventListener('click', () => setDrawerOpen(false, true));

    drawer.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => setDrawerOpen(false, false));
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && drawer.classList.contains('is-open')) {
        setDrawerOpen(false, true);
      }
    });
  }

  /* 4. Progressive Scroll-Reveal Animations */
  const revealNodes = Array.from(document.querySelectorAll('[data-reveal]'));
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (revealNodes.length > 0) {
    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
      revealNodes.forEach((node) => node.classList.add('is-visible'));
    } else {
      const revealObserver = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-visible');
            } else if (entry.boundingClientRect.top > window.innerHeight * 1.04) {
              entry.target.classList.remove('is-visible');
            }
          });
        },
        {
          threshold: 0.08,
          rootMargin: '0px 0px -28px 0px',
        }
      );

      revealNodes.forEach((node) => revealObserver.observe(node));

      requestAnimationFrame(() => {
        revealNodes.forEach((node) => {
          const rect = node.getBoundingClientRect();
          if (rect.top < window.innerHeight * 0.96 && rect.bottom > 0) {
            node.classList.add('is-visible');
          }
        });
      });
    }
  }

  /* 5. Gallery Filter, Gentle Viewport Entrance & Accessible Cinema Lightbox */
  const filterBtns = document.querySelectorAll('.filter-btn');
  const galleryCards = Array.from(document.querySelectorAll('.gallery-card'));

  if (galleryCards.length > 0) {
    let activeCategory = 'all';

    /* Gentle one-time fade-in for below-the-fold cards (respects reduced motion) */
    if (!prefersReducedMotion && 'IntersectionObserver' in window) {
      const cardObserver = new IntersectionObserver(
        (entries, observer) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.remove('is-card-pending');
              observer.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.05, rootMargin: '0px 0px 40px 0px' }
      );

      galleryCards.forEach((card, index) => {
        if (index < 6) return;
        const rect = card.getBoundingClientRect();
        if (rect.top > window.innerHeight * 1.05) {
          card.classList.add('is-card-pending');
          cardObserver.observe(card);
        }
      });
    }

    function applyGalleryFilter() {
      galleryCards.forEach((card) => {
        const matches = activeCategory === 'all' || card.dataset.category === activeCategory;
        card.classList.toggle('is-hidden', !matches);
        if (matches) {
          card.classList.add('is-visible');
          card.classList.remove('is-card-pending');
        }
      });
    }

    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        activeCategory = btn.dataset.filter || 'all';
        filterBtns.forEach((item) => {
          const active = item === btn;
          item.classList.toggle('is-active', active);
          item.setAttribute('aria-pressed', String(active));
        });
        applyGalleryFilter();
      });
    });

    const lightbox = document.getElementById('lightbox');
    if (lightbox) {
      const lbFrame = lightbox.querySelector('.lightbox-frame');
      const lbImg = document.getElementById('lightbox-img');
      const lbCaption = document.getElementById('lightbox-caption');
      const lbCounter = document.getElementById('lightbox-counter');
      const lbPrev = document.getElementById('lightbox-prev');
      const lbNext = document.getElementById('lightbox-next');
      const lbClose = document.getElementById('lightbox-close');
      const focusables = [lbClose, lbPrev, lbNext].filter(Boolean);
      let currentIndex = 0;
      let lastTrigger = null;
      let touchStartX = null;
      let touchStartY = null;

      function getLightboxCards() {
        return galleryCards.filter((card) => !card.classList.contains('is-hidden'));
      }

      function getFullSrc(card) {
        if (!card) return '';
        if (card.dataset.full) return card.dataset.full;
        const img = card.querySelector('img');
        return img ? img.getAttribute('src') || '' : '';
      }

      function preloadCard(card) {
        const src = getFullSrc(card);
        if (src) {
          const pre = new Image();
          pre.src = src;
        }
      }

      function showLightboxAt(index) {
        const list = getLightboxCards();
        if (list.length === 0) return;
        currentIndex = (index + list.length) % list.length;
        const card = list[currentIndex];
        const img = card.querySelector('img');
        const title = card.querySelector('strong');
        const cat = card.querySelector('.gallery-caption span');
        const wasOpen = lightbox.classList.contains('is-open');

        if (lbImg && img) {
          lbImg.src = getFullSrc(card);
          lbImg.alt = img.getAttribute('alt') || '';
        }
        if (lbCaption && title) {
          lbCaption.textContent = title.textContent;
        }
        if (lbCounter) {
          const catText = cat ? ' \u00b7 ' + cat.textContent : '';
          lbCounter.textContent =
            (currentIndex + 1) + ' of ' + list.length + catText;
        }

        lightbox.classList.add('is-open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.classList.add('lightbox-open');
        if (!wasOpen && lbClose) {
          requestAnimationFrame(() => lbClose.focus());
        }

        if (list.length > 1) {
          preloadCard(list[(currentIndex + 1) % list.length]);
          preloadCard(list[(currentIndex - 1 + list.length) % list.length]);
        }
      }

      function closeLightbox() {
        if (!lightbox.classList.contains('is-open')) return;
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('lightbox-open');
        if (lastTrigger && !lastTrigger.classList.contains('is-hidden')) {
          lastTrigger.focus({ preventScroll: true });
        }
      }

      galleryCards.forEach((card) => {
        card.addEventListener('click', () => {
          lastTrigger = card;
          const list = getLightboxCards();
          const idx = list.indexOf(card);
          showLightboxAt(idx >= 0 ? idx : 0);
        });
      });

      if (lbPrev) lbPrev.addEventListener('click', () => showLightboxAt(currentIndex - 1));
      if (lbNext) lbNext.addEventListener('click', () => showLightboxAt(currentIndex + 1));
      if (lbClose) lbClose.addEventListener('click', closeLightbox);

      lightbox.addEventListener('click', (event) => {
        if (event.target === lightbox || (lbFrame && !lbFrame.contains(event.target))) {
          closeLightbox();
        }
      });

      lightbox.addEventListener(
        'touchstart',
        (event) => {
          if (event.touches && event.touches.length === 1) {
            touchStartX = event.touches[0].clientX;
            touchStartY = event.touches[0].clientY;
          }
        },
        { passive: true }
      );

      lightbox.addEventListener(
        'touchend',
        (event) => {
          if (touchStartX === null || !event.changedTouches || !event.changedTouches.length) {
            return;
          }
          const deltaX = event.changedTouches[0].clientX - touchStartX;
          const deltaY = event.changedTouches[0].clientY - (touchStartY || 0);
          touchStartX = null;
          touchStartY = null;
          if (Math.abs(deltaX) > 45 && Math.abs(deltaX) > Math.abs(deltaY)) {
            showLightboxAt(deltaX < 0 ? currentIndex + 1 : currentIndex - 1);
          }
        },
        { passive: true }
      );

      document.addEventListener('keydown', (event) => {
        if (!lightbox.classList.contains('is-open')) return;
        if (event.key === 'Escape') {
          event.preventDefault();
          closeLightbox();
        } else if (event.key === 'ArrowLeft') {
          event.preventDefault();
          showLightboxAt(currentIndex - 1);
        } else if (event.key === 'ArrowRight') {
          event.preventDefault();
          showLightboxAt(currentIndex + 1);
        } else if (event.key === 'Home') {
          event.preventDefault();
          showLightboxAt(0);
        } else if (event.key === 'End') {
          event.preventDefault();
          showLightboxAt(getLightboxCards().length - 1);
        } else if (event.key === 'Tab' && focusables.length > 0) {
          const first = focusables[0];
          const last = focusables[focusables.length - 1];
          if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
          } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
          }
        }
      });
    }
  }

  /* 6. Pre-fill Inquiry Select via URL Query (?topic=...) or Trigger Buttons */
  const params = new URLSearchParams(window.location.search);
  const requestedTopic = params.get('topic');
  if (requestedTopic) {
    document.querySelectorAll('select[data-prefill="topic"]').forEach((selectEl) => {
      const match = Array.from(selectEl.options).find(
        (opt) => opt.value.toLowerCase() === requestedTopic.toLowerCase()
      );
      if (match) {
        selectEl.value = match.value;
      }
    });
  }

  document.querySelectorAll('[data-scroll-form]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.dataset.scrollForm;
      const targetEl = document.getElementById(targetId);
      if (targetEl) {
        targetEl.scrollIntoView({ behavior: 'smooth' });
        const firstInput = targetEl.querySelector('input:not([type="hidden"]):not(.hp-input), select, textarea');
        if (firstInput) firstInput.focus({ preventScroll: true });
      }
    });
  });

  /* 7. Accessible Validation & Honest Submission Handling for All Site Forms */
  const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  function showFormStatus(form, type, htmlMessage) {
    const box = form.querySelector('.form-status');
    if (!box) return;
    box.className = 'form-status is-visible is-' + type;
    box.innerHTML = htmlMessage;
  }

  function clearFieldError(input) {
    input.removeAttribute('aria-invalid');
    const errId = input.getAttribute('aria-describedby');
    if (errId) {
      const errEl = document.getElementById(errId);
      if (errEl && errEl.classList.contains('field-error')) {
        errEl.textContent = '';
      }
    }
  }

  function setFieldError(input, message) {
    input.setAttribute('aria-invalid', 'true');
    const errId = input.getAttribute('aria-describedby');
    if (errId) {
      const errEl = document.getElementById(errId);
      if (errEl && errEl.classList.contains('field-error')) {
        errEl.textContent = message;
      }
    }
  }

  function validateForm(form) {
    let firstInvalid = null;
    const fields = form.querySelectorAll('input:not(.hp-input), select, textarea');

    fields.forEach((field) => {
      clearFieldError(field);
      const val = field.value.trim();

      if (field.type === 'checkbox') {
        if (field.required && !field.checked) {
          setFieldError(field, 'Please check this box to confirm before continuing.');
          if (!firstInvalid) firstInvalid = field;
        }
        return;
      }

      if (field.required && !val) {
        setFieldError(field, 'This field is required.');
        if (!firstInvalid) firstInvalid = field;
        return;
      }

      if (field.type === 'email' && val && !emailPattern.test(val)) {
        setFieldError(field, 'Please enter a valid email address.');
        if (!firstInvalid) firstInvalid = field;
      }
    });

    if (firstInvalid) {
      firstInvalid.focus();
      return false;
    }
    return true;
  }

  function buildMailtoHref(subject, lines) {
    return (
      'mailto:' +
      SITE_CONFIG.organizationEmail +
      '?subject=' +
      encodeURIComponent(subject) +
      '&body=' +
      encodeURIComponent(lines.join('\n'))
    );
  }

  document.querySelectorAll('form[data-managed-form]').forEach((form) => {
    let isSubmitting = false;

    form.querySelectorAll('input, select, textarea').forEach((field) => {
      field.addEventListener('input', () => clearFieldError(field));
      field.addEventListener('change', () => clearFieldError(field));
    });

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (isSubmitting) return;

      /* Honeypot spam trap */
      const hp = form.querySelector('.hp-input');
      if (hp && hp.value.trim() !== '') {
        return;
      }

      if (!validateForm(form)) {
        showFormStatus(form, 'error', 'Please review the highlighted fields before continuing.');
        return;
      }

      const formType = form.dataset.managedForm;
      const submitBtn = form.querySelector('button[type="submit"]');
      const originalLabel = submitBtn ? submitBtn.textContent : '';
      const data = new FormData(form);
      data.delete('website_url');

      const endpoint =
        formType === 'newsletter' ? SITE_CONFIG.newsletterEndpoint : SITE_CONFIG.formEndpoint;

      /* Real backend submission ONLY if an endpoint has been configured */
      if (endpoint) {
        isSubmitting = true;
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.textContent = 'Sending...';
        }
        try {
          const response = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: data,
          });
          if (!response.ok) {
            throw new Error('HTTP ' + response.status);
          }
          form.reset();
          showFormStatus(
            form,
            'success',
            formType === 'newsletter'
              ? 'Thank you. Your newsletter subscription request has been received.'
              : 'Thank you. Your inquiry has been sent to Youths at Heart Corporation.'
          );
        } catch (_err) {
          showFormStatus(
            form,
            'error',
            'We could not submit the form right now. Please email us directly at <a href="mailto:' +
              SITE_CONFIG.organizationEmail +
              '">' +
              SITE_CONFIG.organizationEmail +
              '</a> or call <a href="tel:+14693640694">469-364-0694</a>.'
          );
        } finally {
          isSubmitting = false;
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = originalLabel;
          }
        }
        return;
      }

      /* Honest static-hosting behavior on GitHub Pages when no backend service is connected */
      if (formType === 'newsletter') {
        const email = String(data.get('email') || '').trim();
        const mailtoUrl = buildMailtoHref('Newsletter & Announcements Request — Youths at Heart', [
          'Hello Youths at Heart Corporation,',
          '',
          'Please add my email address to receive organization news, youth program updates, and event announcements:',
          'Email: ' + email,
        ]);
        showFormStatus(
          form,
          'info',
          'Automated newsletter sign-up is not yet connected to an email service on this static website. To request announcements now, <a href="' +
            mailtoUrl +
            '">click here to open a pre-filled email to ' +
            SITE_CONFIG.organizationEmail +
            '</a>.'
        );
        return;
      }

      const subjectPrefix = form.dataset.emailSubject || 'Website Inquiry';
      const topicVal = data.get('topic') || data.get('subject') || data.get('interest') || '';
      const subject = topicVal
        ? topicVal + ' — Youths at Heart Corporation'
        : subjectPrefix + ' — Youths at Heart Corporation';

      const bodyLines = [];
      for (const [key, value] of data.entries()) {
        if (key === 'consent' || key === 'safeguarding_consent') continue;
        const cleanVal = String(value).trim();
        if (!cleanVal) continue;
        const label = key
          .replace(/_/g, ' ')
          .replace(/\b\w/g, (ch) => ch.toUpperCase());
        bodyLines.push(label + ': ' + cleanVal);
      }

      const mailtoHref = buildMailtoHref(subject, bodyLines);
      window.location.href = mailtoHref;

      showFormStatus(
        form,
        'info',
        'Your email app has been prompted with a pre-filled draft to <strong>' +
          SITE_CONFIG.organizationEmail +
          '</strong>. Please press <strong>Send</strong> inside your email app to deliver your message—nothing is stored on this website. If your email app did not open, <a href="' +
          mailtoHref +
          '">open the draft here</a> or call <a href="tel:+14693640694">469-364-0694</a>.'
      );
    });
  });

  /* 8. Automatic Current Copyright Year */
  const yearEl = document.getElementById('year');
  if (yearEl) {
    yearEl.textContent = new Date().getFullYear();
  }

  /* 9. Smooth Back-to-Top Button */
  document.querySelectorAll('[data-back-to-top]').forEach((btn) => {
    btn.addEventListener('click', (event) => {
      event.preventDefault();
      window.scrollTo({
        top: 0,
        behavior: prefersReducedMotion ? 'auto' : 'smooth',
      });
    });
  });
})();
