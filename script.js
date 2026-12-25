/* ==========================================================================
   Youths at Heart Corporation — Site Interactions & Scroll Reveal
   ========================================================================== */

(() => {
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

  /* 2. Compact Mobile Navigation Drawer (3-line Hamburger) */
  const toggleBtn = document.querySelector('.nav-toggle');
  const drawer = document.getElementById('mobile-drawer');
  const backdrop = document.getElementById('drawer-backdrop');
  const closeBtn = document.querySelector('.drawer-close');

  function setDrawerOpen(isOpen) {
    if (!drawer || !toggleBtn || !backdrop) return;
    drawer.classList.toggle('is-open', isOpen);
    backdrop.classList.toggle('is-open', isOpen);
    document.body.classList.toggle('drawer-open', isOpen);
    toggleBtn.setAttribute('aria-expanded', String(isOpen));
    drawer.setAttribute('aria-hidden', String(!isOpen));
  }

  if (toggleBtn && drawer && backdrop) {
    toggleBtn.addEventListener('click', () => {
      const nextState = !drawer.classList.contains('is-open');
      setDrawerOpen(nextState);
    });

    if (closeBtn) {
      closeBtn.addEventListener('click', () => setDrawerOpen(false));
    }

    backdrop.addEventListener('click', () => setDrawerOpen(false));

    drawer.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => setDrawerOpen(false));
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && drawer.classList.contains('is-open')) {
        setDrawerOpen(false);
        toggleBtn.focus();
      }
    });
  }

  /* 3. Progressive Scroll-Reveal Animations */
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
              /* Reset only items scrolled well below viewport so downward scrolling feels fresh */
              entry.target.classList.remove('is-visible');
            }
          });
        },
        {
          threshold: 0.08,
          rootMargin: '0px 0px -32px 0px',
        }
      );

      revealNodes.forEach((node) => revealObserver.observe(node));

      /* Ensure anything already in view at page load reveals promptly */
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

  /* 4. Gallery Category Filter & Lightbox */
  const filterBtns = document.querySelectorAll('.filter-btn');
  const galleryCards = Array.from(document.querySelectorAll('.gallery-card'));

  if (filterBtns.length > 0 && galleryCards.length > 0) {
    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const category = btn.dataset.filter;
        filterBtns.forEach((item) => item.classList.toggle('is-active', item === btn));

        galleryCards.forEach((card) => {
          const matches = category === 'all' || card.dataset.category === category;
          card.classList.toggle('is-hidden', !matches);
          if (matches) {
            card.classList.add('is-visible');
          }
        });
      });
    });
  }

  const lightbox = document.getElementById('lightbox');
  if (lightbox && galleryCards.length > 0) {
    const lbImg = document.getElementById('lightbox-img');
    const lbCaption = document.getElementById('lightbox-caption');
    const lbPrev = document.getElementById('lightbox-prev');
    const lbNext = document.getElementById('lightbox-next');
    const lbClose = document.getElementById('lightbox-close');
    let currentIndex = 0;

    function getVisibleCards() {
      return galleryCards.filter((card) => !card.classList.contains('is-hidden'));
    }

    function showLightboxAt(index) {
      const visible = getVisibleCards();
      if (visible.length === 0) return;
      currentIndex = (index + visible.length) % visible.length;
      const card = visible[currentIndex];
      const img = card.querySelector('img');
      const title = card.querySelector('strong');
      if (lbImg && img) {
        lbImg.src = img.getAttribute('src') || '';
        lbImg.alt = img.getAttribute('alt') || '';
      }
      if (lbCaption && title) {
        lbCaption.textContent = title.textContent;
      }
      lightbox.classList.add('is-open');
      lightbox.setAttribute('aria-hidden', 'false');
      document.body.classList.add('lightbox-open');
    }

    function closeLightbox() {
      lightbox.classList.remove('is-open');
      lightbox.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('lightbox-open');
    }

    galleryCards.forEach((card) => {
      card.addEventListener('click', () => {
        const visible = getVisibleCards();
        const idx = visible.indexOf(card);
        showLightboxAt(idx >= 0 ? idx : 0);
      });
    });

    if (lbPrev) lbPrev.addEventListener('click', () => showLightboxAt(currentIndex - 1));
    if (lbNext) lbNext.addEventListener('click', () => showLightboxAt(currentIndex + 1));
    if (lbClose) lbClose.addEventListener('click', closeLightbox);

    lightbox.addEventListener('click', (event) => {
      if (event.target === lightbox) closeLightbox();
    });

    document.addEventListener('keydown', (event) => {
      if (!lightbox.classList.contains('is-open')) return;
      if (event.key === 'Escape') closeLightbox();
      if (event.key === 'ArrowLeft') showLightboxAt(currentIndex - 1);
      if (event.key === 'ArrowRight') showLightboxAt(currentIndex + 1);
    });
  }

  /* 5. Inquiry Form Pre-fill via URL Query (?topic=...) & Email Draft Submission */
  const contactForm = document.getElementById('contact-form');
  const topicSelect = document.getElementById('topic');

  if (topicSelect) {
    const params = new URLSearchParams(window.location.search);
    const requestedTopic = params.get('topic');
    if (requestedTopic) {
      const match = Array.from(topicSelect.options).find(
        (opt) => opt.value.toLowerCase() === requestedTopic.toLowerCase()
      );
      if (match) {
        topicSelect.value = match.value;
      }
    }
  }

  document.querySelectorAll('[data-select-topic]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetTopic = btn.dataset.selectTopic;
      if (topicSelect && targetTopic) {
        topicSelect.value = targetTopic;
      }
      const contactSection = document.getElementById('contact');
      if (contactSection) {
        contactSection.scrollIntoView({ behavior: 'smooth' });
        const nameInput = document.querySelector('#contact-form [name="name"]');
        if (nameInput) nameInput.focus({ preventScroll: true });
      }
    });
  });

  if (contactForm) {
    contactForm.addEventListener('submit', (event) => {
      event.preventDefault();
      const data = new FormData(contactForm);
      const topic = data.get('topic') || 'General inquiry';
      const name = data.get('name') || '';
      const email = data.get('email') || '';
      const message = data.get('message') || '';

      window.location.href =
        'mailto:info@youthsatheart.org?subject=' +
        encodeURIComponent(topic + ' — Youths at Heart inquiry') +
        '&body=' +
        encodeURIComponent('Name: ' + name + '\nEmail: ' + email + '\n\n' + message);
    });
  }

  /* 6. Dynamic Footer Year */
  const yearEl = document.getElementById('year');
  if (yearEl) {
    yearEl.textContent = new Date().getFullYear();
  }
})();
