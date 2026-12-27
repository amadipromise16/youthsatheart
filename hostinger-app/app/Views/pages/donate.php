<?php
declare(strict_types=1);
/** @var bool $paymentsEnabled */
/** @var string $csrfToken */
?>
<section class="page-hero">
  <div class="wrap">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="./">Home</a><span aria-hidden="true">/</span><span aria-current="page">Donate</span></nav>
    <div class="page-hero-inner" data-reveal="fade">
      <div class="eyebrow">Why support us</div>
      <h1>Support Youths at Heart Corporation.</h1>
      <p>Community generosity sustains welcoming youth programs, cultural showcases, reading resources, and mentorship across Dallas–Fort Worth.</p>
    </div>
  </div>
</section>

<section class="section section-white">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <div><div class="eyebrow">Program support</div><h2>How your support helps young people.</h2></div>
      <p>Supporters may direct inquiries toward general community support or specific youth programs.</p>
    </div>
    <div class="impact-grid">
      <article class="impact-item" data-reveal data-delay="1"><span class="card-index">01</span><h3>Performing arts &amp; creative workshops</h3><p>Supports music, singing, dance rehearsals, and safe spaces where students build creative confidence.</p></article>
      <article class="impact-item" data-reveal data-delay="2"><span class="card-index">02</span><h3>Cultural heritage showcases</h3><p>Helps fund community presentations honoring Nigerian and African-American traditions for local families.</p></article>
      <article class="impact-item" data-reveal data-delay="1"><span class="card-index">03</span><h3>Book Club &amp; literacy resources</h3><p>Assists with featured reading materials and spelling and word challenges for young learners.</p></article>
      <article class="impact-item" data-reveal data-delay="2"><span class="card-index">04</span><h3>Annual Youth Award Dinner &amp; Forum</h3><p>Sustains our annual gathering recognizing community health contributions and encouraging medical career exploration.</p></article>
    </div>
  </div>
</section>

<section class="section section-cream" id="sponsorship">
  <div class="wrap">
    <?php if (!$paymentsEnabled): ?>
    <div class="notice-box" data-reveal>
      <strong>Giving &amp; Payment Security Notice</strong>
      <p>Online payment processing has not yet been activated on this server, and this website never collects raw credit card numbers or banking credentials. Submit the verified giving inquiry below or contact Youths at Heart Corporation directly to confirm official donation instructions.</p>
    </div>
    <?php endif; ?>

    <div class="contact-grid">
      <div class="contact-panel" data-reveal>
        <div class="eyebrow">Giving &amp; sponsorship</div>
        <h2>Connect directly for verified giving methods.</h2>
        <p>Individuals, families, churches, and corporate sponsors can contact our Dallas office directly for official giving options and sponsorship details.</p>
        <div class="contact-list">
          <div class="contact-item"><span>Telephone</span><a href="tel:+14693640694">469-364-0694</a></div>
          <div class="contact-item"><span>Email</span><a href="mailto:info@youthsatheart.org">info@youthsatheart.org</a></div>
          <div class="contact-item"><span>Mailing Address</span><div>Youths at Heart Corporation<br>P.O. Box 550221<br>Dallas, TX 75355-0221</div></div>
        </div>
      </div>

      <?php if ($paymentsEnabled): ?>
      <form class="form-card" data-api-form="api/donate-init" novalidate data-reveal data-delay="1">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <h3>Secure Online Contribution</h3>
        <p class="form-intro">You will be redirected to our verified payment provider's hosted checkout page. Card details are never entered on this site.</p>
        <div class="form-grid">
          <div class="field"><label for="pay-name">Full name *</label><input id="pay-name" name="name" required autocomplete="name" aria-describedby="pay-name-err"><span class="field-error" id="pay-name-err" aria-live="polite"></span></div>
          <div class="field"><label for="pay-email">Email address *</label><input id="pay-email" name="email" type="email" required autocomplete="email" aria-describedby="pay-email-err"><span class="field-error" id="pay-email-err" aria-live="polite"></span></div>
          <div class="field full"><label for="pay-amount">Contribution amount (<?= e(strtoupper((string)config('payments.currency', 'USD'))) ?>) *</label><input id="pay-amount" name="amount" type="number" min="5" step="1" required placeholder="50" aria-describedby="pay-amt-err"><span class="field-error" id="pay-amt-err" aria-live="polite"></span></div>
          <div class="field full"><button class="btn btn-gold" type="submit">Continue to Secure Checkout</button><div class="form-status" role="status" aria-live="polite"></div></div>
        </div>
      </form>
      <?php else: ?>
      <form class="form-card" data-api-form="api/inquiries" novalidate data-reveal data-delay="1">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="inquiry_type" value="donation">
        <div class="hp-field" aria-hidden="true"><label for="don-hp">Leave blank</label><input id="don-hp" class="hp-input" name="website_url" type="text" tabindex="-1" autocomplete="off"></div>
        <h3>Donation &amp; Sponsorship Inquiry</h3>
        <p class="form-intro">Request verified giving methods or corporate sponsorship details. Never include card or bank account numbers in this form.</p>
        <div class="form-grid">
          <div class="field"><label for="don-name">Full name *</label><input id="don-name" name="full_name" required autocomplete="name" aria-describedby="don-name-err"><span class="field-error" id="don-name-err" aria-live="polite"></span></div>
          <div class="field"><label for="don-email">Email address *</label><input id="don-email" name="email" type="email" required autocomplete="email" aria-describedby="don-email-err"><span class="field-error" id="don-email-err" aria-live="polite"></span></div>
          <div class="field full"><label for="don-focus">Giving focus</label><select id="don-focus" name="topic">
            <option value="Donation information">General support</option>
            <option value="Youth programs support">Youth workshops &amp; cultural programs</option>
            <option value="Book club support">Youth Book Club &amp; literacy</option>
            <option value="Annual Youth Award Dinner sponsorship">Annual Youth Award Dinner sponsorship</option>
            <option value="Corporate or church sponsorship">Corporate or church sponsorship</option>
          </select></div>
          <div class="field full"><label for="don-msg">Message *</label><textarea id="don-msg" name="message" required placeholder="Let us know how you would like to support Youths at Heart." aria-describedby="don-msg-err"></textarea><span class="field-error" id="don-msg-err" aria-live="polite"></span></div>
          <div class="field full"><label class="checkbox-field"><input type="checkbox" name="consent" value="1" required aria-describedby="don-c-err"><span>I have reviewed the <a href="privacy">Privacy Policy</a> and understand this form sends a giving inquiry rather than charging a card. *</span></label><span class="field-error" id="don-c-err" aria-live="polite"></span></div>
          <div class="field full"><button class="btn btn-gold" type="submit">Submit Giving Inquiry</button><div class="form-status" role="status" aria-live="polite"></div></div>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section section-white">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <div><div class="eyebrow">Donor questions</div><h2>Transparency &amp; stewardship.</h2></div>
      <p>Honest answers before you contribute.</p>
    </div>
    <div class="faq-list" data-reveal>
      <details class="faq-item"><summary>Are contributions tax-deductible?</summary><div class="faq-answer"><p>Please contact Youths at Heart Corporation directly at <a href="mailto:info@youthsatheart.org">info@youthsatheart.org</a> or <a href="tel:+14693640694">469-364-0694</a> to confirm current tax-exempt status and receipt documentation before contributing, and consult your tax advisor regarding deductibility.</p></div></details>
      <details class="faq-item"><summary>How is payment security handled?</summary><div class="faq-answer"><p>This website never collects or stores credit card numbers, CVVs, or bank logins. When online payments are enabled by the organization, transactions run exclusively through an approved hosted payment gateway with server-side verification.</p></div></details>
      <details class="faq-item"><summary>Where can I find financial reports?</summary><div class="faq-answer"><p>Published financial reports are not yet posted online. Supporters are welcome to contact our Dallas office with stewardship questions or check our <a href="impact">Impact &amp; Goals</a> page for future updates.</p></div></details>
    </div>
  </div>
</section>
