<?php
declare(strict_types=1);
/** @var string $csrfToken */
?>
<section class="page-hero">
  <div class="wrap">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="./">Home</a><span aria-hidden="true">/</span><span aria-current="page">Contact Us</span></nav>
    <div class="page-hero-inner" data-reveal="fade">
      <div class="eyebrow">Contact us</div>
      <h1>Good things start with a conversation.</h1>
      <p>Write to Youths at Heart Corporation with questions about youth programs, Book Club readings, community events, volunteering, partnerships, or giving.</p>
    </div>
  </div>
</section>

<section class="section section-white">
  <div class="wrap contact-grid">
    <div class="contact-panel" data-reveal>
      <div class="eyebrow">Official details</div>
      <h2>Youths at Heart Corporation</h2>
      <p>Serving young people and families across Dallas–Fort Worth, Texas.</p>
      <div class="contact-list">
        <div class="contact-item"><span>Email</span><a href="mailto:info@youthsatheart.org">info@youthsatheart.org</a></div>
        <div class="contact-item"><span>Telephone</span><a href="tel:+14693640694">469-364-0694</a></div>
        <div class="contact-item"><span>Mailing Address</span><div>Youths at Heart Corporation<br>P.O. Box 550221<br>Dallas, TX 75355-0221</div></div>
        <div class="contact-item"><span>Service Area</span><div>Dallas–Fort Worth, Texas</div></div>
        <div class="contact-item"><span>Quick Answers</span><a href="faq">Frequently Asked Questions</a></div>
      </div>
    </div>

    <form class="form-card" id="contact-form" data-api-form="api/inquiries" novalidate data-reveal data-delay="1">
      <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="inquiry_type" value="contact">
      <div class="hp-field" aria-hidden="true"><label for="cnt-hp">Leave blank</label><input id="cnt-hp" class="hp-input" name="website_url" type="text" tabindex="-1" autocomplete="off"></div>
      <h2>Send a Message</h2>
      <p class="form-intro">Inquiries involving a minor should be submitted by a parent or legal guardian.</p>
      <div class="form-grid">
        <div class="field"><label for="cnt-name">Name *</label><input id="cnt-name" name="full_name" required autocomplete="name" aria-describedby="cnt-name-err"><span class="field-error" id="cnt-name-err" aria-live="polite"></span></div>
        <div class="field"><label for="cnt-email">Email *</label><input id="cnt-email" name="email" type="email" required autocomplete="email" aria-describedby="cnt-email-err"><span class="field-error" id="cnt-email-err" aria-live="polite"></span></div>
        <div class="field full">
          <label for="cnt-subject">Subject *</label>
          <select id="cnt-subject" name="topic" data-prefill="topic" required>
            <option value="General inquiry">General inquiry</option>
            <option value="Youth programs">Youth programs</option>
            <option value="Youth Book Club">Youth Book Club</option>
            <option value="Annual Youth Award Dinner &amp; Forum">Annual Youth Award Dinner &amp; Forum</option>
            <option value="Volunteering">Volunteering</option>
            <option value="Community partnership">Community partnership</option>
            <option value="Donation information">Donation information</option>
            <option value="Privacy or Safeguarding question">Privacy or Safeguarding question</option>
          </select>
        </div>
        <div class="field full"><label for="cnt-message">Message *</label><textarea id="cnt-message" name="message" required placeholder="How can we help?" aria-describedby="cnt-msg-err"></textarea><span class="field-error" id="cnt-msg-err" aria-live="polite"></span></div>
        <div class="field full"><label class="checkbox-field"><input type="checkbox" name="consent" value="1" required aria-describedby="cnt-c-err"><span>I confirm I am an adult (18+) or parent/legal guardian submitting this message under the <a href="privacy">Privacy Policy</a>. *</span></label><span class="field-error" id="cnt-c-err" aria-live="polite"></span></div>
        <div class="field full"><button class="btn btn-primary" type="submit">Send Message</button><div class="form-status" role="status" aria-live="polite"></div></div>
      </div>
    </form>
  </div>
</section>
