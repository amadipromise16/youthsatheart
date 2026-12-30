<?php
declare(strict_types=1);
?>
<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <a class="brand" href="./" aria-label="Youths at Heart Corporation Home">
          <span class="footer-logo-badge">
            <picture>
              <source srcset="assets/images/logo-mark.webp" type="image/webp">
              <img class="brand-logo-img" src="assets/images/logo-mark.png" alt="Youths at Heart Corporation emblem" width="44" height="38" loading="lazy">
            </picture>
          </span>
          <span class="brand-divider" aria-hidden="true"></span>
          <span class="brand-text">
            <span class="brand-name">Youths at Heart</span>
            <span class="brand-sub">Corporation</span>
          </span>
        </a>
        <p>Rooted in culture. Rising with purpose. Helping young people in Dallas–Fort Worth celebrate their heritage, grow in faith, and develop their gifts.</p>
      </div>

      <div class="footer-col">
        <h4>Explore</h4>
        <ul>
          <li><a href="./">Home</a></li>
          <li><a href="about">About Us</a></li>
          <li><a href="impact">Impact &amp; Goals</a></li>
          <li><a href="programs">Programs</a></li>
          <li><a href="events">Events</a></li>
          <li><a href="book-club">Book Club</a></li>
          <li><a href="gallery">Gallery</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Community &amp; Policies</h4>
        <ul>
          <li><a href="get-involved">Get Involved</a></li>
          <li><a href="donate">Donate</a></li>
          <li><a href="contact">Contact Us</a></li>
          <li><a href="faq">FAQ</a></li>
          <li><a href="safeguarding">Child Safeguarding</a></li>
          <li><a href="privacy">Privacy Policy</a></li>
          <li><a href="terms">Terms of Use</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Contact</h4>
        <ul>
          <li><a href="mailto:<?= e((string)config('app.org_email', 'info@youthsatheart.org')) ?>"><?= e((string)config('app.org_email', 'info@youthsatheart.org')) ?></a></li>
          <li><a href="tel:+14693640694"><?= e((string)config('app.org_phone', '469-364-0694')) ?></a></li>
          <li>P.O. Box 550221<br>Dallas, TX 75355-0221</li>
          <li>Service area: Dallas–Fort Worth, TX</li>
        </ul>
        <div class="footer-top-action">
          <a class="back-to-top-btn" href="#main" data-back-to-top aria-label="Scroll back to top of page">Back to Top</a>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; <span id="year"><?= date('Y') ?></span> Youths at Heart Corporation. All rights reserved.</span>
      <div class="footer-legal">
        <a href="privacy">Privacy Policy</a>
        <a href="terms">Terms of Use</a>
        <a href="safeguarding">Child Safeguarding</a>
      </div>
    </div>
  </div>
</footer>
