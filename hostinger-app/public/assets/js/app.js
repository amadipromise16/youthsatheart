/* ==========================================================================
   Youths at Heart Corporation — Frontend Interactions & Real API Forms
   ========================================================================== */

(() => {
  const root = document.documentElement;
  root.classList.add('reveal-ready');

  /* 1. Sticky Header Elevation */
  const header = document.querySelector('.site-header');
  if (header) {
    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 12);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* 2. Desktop Dropdown Escape Handling */
  document.querySelectorAll('.nav-dropdown').forEach((dd) => {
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
    if (isOpen && closeBtn) closeBtn.focus();
    else if (!isOpen && restoreFocus) toggleBtn.focus();
  }

  if (toggleBtn && drawer && backdrop) {
    toggleBtn.addEventListener('click', () => {
      const next = !drawer.classList.contains('is-open');
      setDrawerOpen(next, !next);
    });
    if (closeBtn) closeBtn.addEventListener('click', () => setDrawerOpen(false, true));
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
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (revealNodes.length > 0) {
    if (reducedMotion || !('IntersectionObserver' in window)) {
      revealNodes.forEach((n) => n.classList.add('is-visible'));
    } else {
      const obs = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-visible');
            } else if (entry.boundingClientRect.top > window.innerHeight * 1.04) {
              entry.target.classList.remove('is-visible');
            }
          });
        },
        { threshold: 0.08, rootMargin: '0px 0px -28px 0px' }
      );
      revealNodes.forEach((n) => obs.observe(n));
      requestAnimationFrame(() => {
        revealNodes.forEach((n) => {
          const r = n.getBoundingClientRect();
          if (r.top < window.innerHeight * 0.96 && r.bottom > 0) n.classList.add('is-visible');
        });
      });
    }
  }

  /* 5. Gallery Filters, Pagination & Keyboard/Touch-Accessible Lightbox */
  const filterBtns = document.querySelectorAll('.filter-btn');
  const galleryCards = Array.from(document.querySelectorAll('.gallery-card'));
  const galleryStatus = document.getElementById('gallery-status');
  const paginationWrap = document.getElementById('gallery-pagination');
  const paginationNote = document.getElementById('gallery-pagination-note');
  const loadMoreBtn = document.getElementById('gallery-load-more');
  const showAllBtn = document.getElementById('gallery-show-all');

  if (galleryCards.length > 0) {
    const PAGE_SIZE = 24;
    let activeCategory = 'all';
    let visibleLimit = PAGE_SIZE;

    const getMatchingCards = () =>
      galleryCards.filter((card) => activeCategory === 'all' || card.dataset.category === activeCategory);

    function applyGalleryView() {
      const matching = getMatchingCards();
      const totalMatching = matching.length;
      const shownCount = Math.min(visibleLimit, totalMatching);
      const matchingSet = new Set(matching);

      let indexInCategory = 0;
      galleryCards.forEach((card) => {
        const matches = matchingSet.has(card);
        card.classList.toggle('is-hidden', !matches);
        if (!matches) {
          card.classList.remove('is-paginated-hidden');
          return;
        }
        const withinLimit = indexInCategory < shownCount;
        card.classList.toggle('is-paginated-hidden', !withinLimit);
        if (withinLimit) card.classList.add('is-visible');
        indexInCategory += 1;
      });

      if (galleryStatus) {
        galleryStatus.textContent = 'Showing ' + shownCount + ' of ' + totalMatching + ' photos';
      }

      if (paginationWrap) {
        const remaining = totalMatching - shownCount;
        paginationWrap.hidden = remaining <= 0;
        if (remaining > 0) {
          if (paginationNote) {
            paginationNote.textContent = 'Showing ' + shownCount + ' of ' + totalMatching + ' photos';
          }
          if (loadMoreBtn) {
            const nextBatch = Math.min(PAGE_SIZE, remaining);
            loadMoreBtn.textContent =
              remaining <= PAGE_SIZE
                ? 'Load Remaining ' + remaining + ' Photos'
                : 'Load ' + nextBatch + ' More Photos';
          }
          if (showAllBtn) {
            showAllBtn.textContent = 'Show All ' + totalMatching + ' Photos';
          }
        }
      }
    }

    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        activeCategory = btn.dataset.filter || 'all';
        visibleLimit = PAGE_SIZE;
        filterBtns.forEach((b) => {
          const active = b === btn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-pressed', String(active));
        });
        applyGalleryView();
      });
    });

    if (loadMoreBtn) {
      loadMoreBtn.addEventListener('click', () => {
        visibleLimit += PAGE_SIZE;
        applyGalleryView();
      });
    }

    if (showAllBtn) {
      showAllBtn.addEventListener('click', () => {
        visibleLimit = galleryCards.length;
        applyGalleryView();
      });
    }

    applyGalleryView();

    const lightbox = document.getElementById('lightbox');
    if (lightbox) {
      const lbImg = document.getElementById('lightbox-img');
      const lbCaption = document.getElementById('lightbox-caption');
      const lbCounter = document.getElementById('lightbox-counter');
      const lbPrev = document.getElementById('lightbox-prev');
      const lbNext = document.getElementById('lightbox-next');
      const lbClose = document.getElementById('lightbox-close');
      let currentIndex = 0;
      let lastTrigger = null;
      let touchStartX = null;

      const lightboxCards = () => galleryCards.filter((c) => !c.classList.contains('is-hidden'));
      const getFullSrc = (card) => {
        if (!card) return '';
        if (card.dataset.full) return card.dataset.full;
        const img = card.querySelector('img');
        return img ? img.getAttribute('src') || '' : '';
      };
      const preloadCard = (card) => {
        const src = getFullSrc(card);
        if (src) {
          const pre = new Image();
          pre.src = src;
        }
      };

      function showLightbox(index) {
        const list = lightboxCards();
        if (!list.length) return;
        currentIndex = (index + list.length) % list.length;
        const card = list[currentIndex];
        const img = card.querySelector('img');
        const title = card.querySelector('strong');
        const cat = card.querySelector('.gallery-caption span');
        if (lbImg && img) {
          lbImg.src = getFullSrc(card);
          lbImg.alt = img.getAttribute('alt') || '';
        }
        if (lbCaption && title) lbCaption.textContent = title.textContent;
        if (lbCounter) {
          const catText = cat ? ' \u00b7 ' + cat.textContent : '';
          lbCounter.textContent = 'Photo ' + (currentIndex + 1) + ' of ' + list.length + catText;
        }
        lightbox.classList.add('is-open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.classList.add('lightbox-open');
        if (lbClose) lbClose.focus();
        if (list.length > 1) {
          preloadCard(list[(currentIndex + 1) % list.length]);
          preloadCard(list[(currentIndex - 1 + list.length) % list.length]);
        }
      }

      function closeLightbox() {
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('lightbox-open');
        if (lastTrigger && !lastTrigger.classList.contains('is-paginated-hidden')) lastTrigger.focus();
      }

      galleryCards.forEach((card) => {
        card.addEventListener('click', () => {
          lastTrigger = card;
          const idx = lightboxCards().indexOf(card);
          showLightbox(idx >= 0 ? idx : 0);
        });
      });
      if (lbPrev) lbPrev.addEventListener('click', () => showLightbox(currentIndex - 1));
      if (lbNext) lbNext.addEventListener('click', () => showLightbox(currentIndex + 1));
      if (lbClose) lbClose.addEventListener('click', closeLightbox);
      lightbox.addEventListener('click', (e) => { if (e.target === lightbox) closeLightbox(); });
      lightbox.addEventListener(
        'touchstart',
        (e) => { if (e.touches && e.touches.length === 1) touchStartX = e.touches[0].clientX; },
        { passive: true }
      );
      lightbox.addEventListener(
        'touchend',
        (e) => {
          if (touchStartX === null || !e.changedTouches || !e.changedTouches.length) return;
          const dx = e.changedTouches[0].clientX - touchStartX;
          touchStartX = null;
          if (Math.abs(dx) > 45) showLightbox(dx < 0 ? currentIndex + 1 : currentIndex - 1);
        },
        { passive: true }
      );
      document.addEventListener('keydown', (e) => {
        if (!lightbox.classList.contains('is-open')) return;
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowLeft') showLightbox(currentIndex - 1);
        if (e.key === 'ArrowRight') showLightbox(currentIndex + 1);
      });
    }
  }

  /* 6. Topic Prefill & Scroll Helpers */
  const params = new URLSearchParams(window.location.search);
  const reqTopic = params.get('topic');
  if (reqTopic) {
    document.querySelectorAll('select[data-prefill="topic"]').forEach((sel) => {
      const match = Array.from(sel.options).find((o) => o.value.toLowerCase() === reqTopic.toLowerCase());
      if (match) sel.value = match.value;
    });
  }

  document.querySelectorAll('[data-scroll-form]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.scrollForm);
      if (!target) return;
      target.scrollIntoView({ behavior: 'smooth' });
      const first = target.querySelector('input:not([type="hidden"]):not(.hp-input), select, textarea');
      if (first) first.focus({ preventScroll: true });
    });
  });

  /* 7. Real PHP Backend Form Submission with Client + Server Validation */
  const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');

  function clearErr(input) {
    input.removeAttribute('aria-invalid');
    const id = input.getAttribute('aria-describedby');
    if (id) {
      const el = document.getElementById(id);
      if (el && el.classList.contains('field-error')) el.textContent = '';
    }
  }

  function setErr(input, msg) {
    input.setAttribute('aria-invalid', 'true');
    const id = input.getAttribute('aria-describedby');
    if (id) {
      const el = document.getElementById(id);
      if (el && el.classList.contains('field-error')) el.textContent = msg;
    }
  }

  function setStatus(form, type, message) {
    const box = form.querySelector('.form-status');
    if (!box) return;
    box.className = 'form-status is-visible is-' + type;
    box.textContent = message;
  }

  function validateClient(form) {
    let firstBad = null;
    form.querySelectorAll('input:not([type="hidden"]):not(.hp-input), select, textarea').forEach((field) => {
      clearErr(field);
      const val = field.value.trim();
      if (field.type === 'checkbox') {
        if (field.required && !field.checked) {
          setErr(field, 'Please check this box to confirm.');
          if (!firstBad) firstBad = field;
        }
        return;
      }
      if (field.required && !val) {
        setErr(field, 'This field is required.');
        if (!firstBad) firstBad = field;
        return;
      }
      if (field.type === 'email' && val && !emailRe.test(val)) {
        setErr(field, 'Please enter a valid email address.');
        if (!firstBad) firstBad = field;
      }
    });
    if (firstBad) {
      firstBad.focus();
      return false;
    }
    return true;
  }

  document.querySelectorAll('form[data-api-form]').forEach((form) => {
    let locked = false;
    form.querySelectorAll('input, select, textarea').forEach((f) => {
      f.addEventListener('input', () => clearErr(f));
      f.addEventListener('change', () => clearErr(f));
    });

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (locked) return;

      if (!validateClient(form)) {
        setStatus(form, 'error', 'Please review the highlighted fields before submitting.');
        return;
      }

      const endpoint = form.dataset.apiForm;
      const submitBtn = form.querySelector('button[type="submit"]');
      const originalText = submitBtn ? submitBtn.textContent : '';
      const formData = new FormData(form);
      const csrf = (csrfMeta && csrfMeta.getAttribute('content')) || formData.get('_csrf') || '';

      locked = true;
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting...';
      }

      try {
        const resp = await fetch(endpoint, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-CSRF-Token': String(csrf),
          },
          body: formData,
        });

        const payload = await resp.json().catch(() => ({ ok: false, message: 'Unexpected server response.' }));

        if (!resp.ok || !payload.ok) {
          if (payload.errors && typeof payload.errors === 'object') {
            Object.entries(payload.errors).forEach(([key, msg]) => {
              const target =
                form.querySelector(`[name="${key}"]`) ||
                (key === 'name' ? form.querySelector('[name="full_name"],[name="attendee_name"]') : null) ||
                (key === 'consent' ? form.querySelector('[type="checkbox"]') : null);
              if (target) setErr(target, String(msg));
            });
          }
          setStatus(form, 'error', payload.message || 'Could not complete your request right now.');
          return;
        }

        if (payload.authorization_url) {
          setStatus(form, 'info', 'Redirecting to secure payment checkout...');
          window.location.href = payload.authorization_url;
          return;
        }

        form.reset();
        setStatus(form, 'success', payload.message || 'Thank you. Your submission was received.');
      } catch (_err) {
        setStatus(form, 'error', 'Network error while sending your request. Please try again or email info@youthsatheart.org.');
      } finally {
        locked = false;
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = originalText;
        }
      }
    });
  });

  /* 8. Dynamic Copyright Year */
  const y = document.getElementById('year');
  if (y) y.textContent = String(new Date().getFullYear());

  /* 9. Smooth Back-to-Top Button */
  document.querySelectorAll('[data-back-to-top]').forEach((btn) => {
    btn.addEventListener('click', (event) => {
      event.preventDefault();
      window.scrollTo({
        top: 0,
        behavior: reducedMotion ? 'auto' : 'smooth',
      });
    });
  });
})();
