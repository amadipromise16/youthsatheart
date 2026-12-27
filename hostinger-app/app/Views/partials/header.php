<?php
declare(strict_types=1);
$nav = $nav ?? '';
$isAboutGroup = in_array($nav, ['about', 'impact', 'safeguarding', 'faq'], true);
?>
<div class="topbar">
  <div class="wrap">
    <span class="topbar-location">
      <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/>
      </svg>
      Dallas–Fort Worth, Texas
    </span>
    <div class="topbar-links">
      <a class="topbar-phone" href="tel:+14693640694"><?= e((string)config('app.org_phone', '469-364-0694')) ?></a>
    </div>
  </div>
</div>

<header class="site-header">
  <div class="wrap nav-bar">
    <a class="brand" href="./" aria-label="Youths at Heart Corporation Home">
      <picture>
        <source srcset="assets/images/logo-mark.webp" type="image/webp">
        <img class="brand-logo-img" src="assets/images/logo-mark.png" alt="Youths at Heart Corporation logo" width="52" height="46">
      </picture>
      <span class="brand-divider" aria-hidden="true"></span>
      <span class="brand-text">
        <span class="brand-name">Youths at Heart</span>
        <span class="brand-sub">Corporation</span>
      </span>
    </a>

    <nav class="desktop-nav" aria-label="Main navigation">
      <div class="nav-dropdown">
        <a class="nav-link nav-dropdown-trigger" href="about"<?= $isAboutGroup ? ' aria-current="page"' : '' ?>>
          About Us
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 7.5L10 12.5L15 7.5"/>
          </svg>
        </a>
        <div class="nav-dropdown-menu">
          <a href="about"<?= $nav === 'about' ? ' aria-current="page"' : '' ?>>Our Story &amp; Mission</a>
          <a href="impact"<?= $nav === 'impact' ? ' aria-current="page"' : '' ?>>Impact &amp; Goals</a>
          <a href="safeguarding"<?= $nav === 'safeguarding' ? ' aria-current="page"' : '' ?>>Child Safeguarding</a>
          <a href="faq"<?= $nav === 'faq' ? ' aria-current="page"' : '' ?>>Frequently Asked Questions</a>
        </div>
      </div>

      <div class="nav-dropdown">
        <a class="nav-link nav-dropdown-trigger" href="programs"<?= $nav === 'programs' ? ' aria-current="page"' : '' ?>>
          Programs
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 7.5L10 12.5L15 7.5"/>
          </svg>
        </a>
        <div class="nav-dropdown-menu">
          <a href="programs">All Programs</a>
          <a href="programs#culture">Culture &amp; Heritage</a>
          <a href="programs#faith">Faith &amp; Character</a>
          <a href="programs#creativity">Creativity &amp; Arts</a>
          <a href="programs#register">Register Your Interest</a>
        </div>
      </div>

      <a class="nav-link" href="events"<?= $nav === 'events' ? ' aria-current="page"' : '' ?>>Events</a>
      <a class="nav-link" href="book-club"<?= $nav === 'book-club' ? ' aria-current="page"' : '' ?>>Book Club</a>
      <a class="nav-link" href="gallery"<?= $nav === 'gallery' ? ' aria-current="page"' : '' ?>>Gallery</a>
      <a class="nav-link" href="get-involved"<?= $nav === 'get-involved' ? ' aria-current="page"' : '' ?>>Get Involved</a>
      <a class="nav-link" href="contact"<?= $nav === 'contact' ? ' aria-current="page"' : '' ?>>Contact</a>
      <a class="btn-donate" href="donate"<?= $nav === 'donate' ? ' aria-current="page"' : '' ?>>Donate</a>
    </nav>

    <button class="nav-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="mobile-drawer">
      <span class="hamburger-lines" aria-hidden="true">
        <span></span>
        <span></span>
        <span></span>
      </span>
    </button>
  </div>
</header>

<div class="drawer-backdrop" id="drawer-backdrop" aria-hidden="true"></div>
<aside class="mobile-drawer" id="mobile-drawer" aria-label="Mobile navigation" aria-hidden="true">
  <div class="drawer-header">
    <span class="drawer-title">Navigate</span>
    <button class="drawer-close" type="button" aria-label="Close navigation menu">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        <path d="M18 6L6 18M6 6l12 12"/>
      </svg>
    </button>
  </div>
  <nav class="drawer-links" aria-label="Mobile pages">
    <a href="./"<?= $nav === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
    <a href="about"<?= $nav === 'about' ? ' aria-current="page"' : '' ?>>About Us</a>
    <a href="impact"<?= $nav === 'impact' ? ' aria-current="page"' : '' ?>>Our Impact</a>
    <a href="programs"<?= $nav === 'programs' ? ' aria-current="page"' : '' ?>>Programs</a>
    <a href="events"<?= $nav === 'events' ? ' aria-current="page"' : '' ?>>Events</a>
    <a href="book-club"<?= $nav === 'book-club' ? ' aria-current="page"' : '' ?>>Book Club</a>
    <a href="gallery"<?= $nav === 'gallery' ? ' aria-current="page"' : '' ?>>Gallery</a>
    <a href="get-involved"<?= $nav === 'get-involved' ? ' aria-current="page"' : '' ?>>Get Involved</a>
    <a href="contact"<?= $nav === 'contact' ? ' aria-current="page"' : '' ?>>Contact Us</a>
  </nav>
  <div class="drawer-divider" aria-hidden="true"></div>
  <div class="drawer-sublinks">
    <a href="faq">FAQ</a>
    <a href="safeguarding">Child Safeguarding</a>
    <a href="privacy">Privacy</a>
    <a href="terms">Terms</a>
  </div>
  <div class="drawer-cta">
    <a class="btn-donate" href="donate">Donate</a>
  </div>
</aside>
