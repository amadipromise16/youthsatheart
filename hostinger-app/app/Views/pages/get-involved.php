<?php
declare(strict_types=1);
/** @var string $csrfToken */
?>
<section class="page-hero">
  <div class="wrap">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="./">Home</a><span aria-hidden="true">/</span><span aria-current="page">Get Involved</span></nav>
    <div class="page-hero-inner" data-reveal="fade">
      <div class="eyebrow">Get involved</div>
      <h1>Stand with young people across Dallas–Fort Worth.</h1>
      <p>Whether you volunteer your time, partner through a school, church, or business, or support youth programs financially, your involvement creates real encouragement.</p>
      <div class="hero-actions" style="margin-top:22px;">
        <a class="btn btn-primary" href="#volunteer">Volunteer With Us</a>
        <a class="btn btn-outline" href="#partner">Become a Partner</a>
      </div>
    </div>
  </div>
</section>

<section class="section section-white">
  <div class="wrap engage-grid">
    <article class="engage-card" data-reveal data-delay="1"><span class="card-index">01</span><h3>Support Our Mission</h3><p>Learn how individual and corporate contributions sustain youth workshops, reading circles, and annual gatherings.</p><a class="btn btn-gold" href="donate">Visit Donate Page</a></article>
    <article class="engage-card" data-reveal data-delay="2"><span class="card-index">02</span><h3>Join a Program</h3><p>Parents and legal guardians can browse youth programs and submit an enrollment inquiry.</p><a class="btn btn-primary" href="programs">Explore Programs</a></article>
    <article class="engage-card" data-reveal data-delay="3"><span class="card-index">03</span><h3>Contact Us Directly</h3><p>Have a specific question for our Dallas–Fort Worth team? Reach out by email, phone, or mail.</p><a class="btn btn-outline" href="contact">Contact Page</a></article>
  </div>
</section>

<section class="section section-cream" id="volunteer">
  <div class="wrap contact-grid">
    <div class="contact-panel" data-reveal>
      <div class="eyebrow">Volunteer with us</div>
      <h2>Share your skills with the next generation.</h2>
      <p>Caring adults support Youths at Heart across event coordination, Book Club and literacy activities, creative and cultural sessions, mentorship, and administration.</p>
      <div class="contact-list">
        <div class="contact-item"><span>Child Safeguarding</span><div>Because our programs serve minors, references and screening requirements may apply to youth-facing volunteer roles. Review our <a href="safeguarding" style="text-decoration:underline;">Child Safeguarding</a> page.</div></div>
        <div class="contact-item"><span>Questions?</span><a href="tel:+14693640694">469-364-0694</a></div>
      </div>
    </div>

    <form class="form-card" data-api-form="api/inquiries" novalidate data-reveal data-delay="1">
      <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="inquiry_type" value="volunteer">
      <div class="hp-field" aria-hidden="true"><label for="vol-hp">Leave blank</label><input id="vol-hp" class="hp-input" name="website_url" type="text" tabindex="-1" autocomplete="off"></div>
      <h3>Volunteer Application &amp; Inquiry</h3>
      <p class="form-intro">Share your background and availability. Volunteer needs vary seasonally and are confirmed directly by leadership.</p>
      <div class="form-grid">
        <div class="field"><label for="vol-name">Full name *</label><input id="vol-name" name="full_name" required autocomplete="name" aria-describedby="vol-name-err"><span class="field-error" id="vol-name-err" aria-live="polite"></span></div>
        <div class="field"><label for="vol-email">Email address *</label><input id="vol-email" name="email" type="email" required autocomplete="email" aria-describedby="vol-email-err"><span class="field-error" id="vol-email-err" aria-live="polite"></span></div>
        <div class="field"><label for="vol-phone">Phone (optional)</label><input id="vol-phone" name="phone" type="tel" autocomplete="tel"></div>
        <div class="field"><label for="vol-area">Area of interest *</label><select id="vol-area" name="interest" required>
          <option value="Event Support">Event support</option>
          <option value="Literacy &amp; Book Club">Literacy &amp; Book Club</option>
          <option value="Creative &amp; Cultural Programs">Creative &amp; cultural programs</option>
          <option value="Youth Mentorship">Youth mentorship</option>
          <option value="Administration &amp; Outreach">Administration &amp; outreach</option>
        </select></div>
        <div class="field"><label for="vol-exp">Relevant experience (optional)</label><input id="vol-exp" name="relevant_experience" placeholder="e.g., music, teaching, event setup"></div>
        <div class="field"><label for="vol-avail">Availability (optional)</label><input id="vol-avail" name="availability" placeholder="e.g., weekends, annual events"></div>
        <div class="field full"><label for="vol-msg">Message *</label><textarea id="vol-msg" name="message" required placeholder="Tell us how you would like to help." aria-describedby="vol-msg-err"></textarea><span class="field-error" id="vol-msg-err" aria-live="polite"></span></div>
        <div class="field full"><label class="checkbox-field"><input type="checkbox" name="safeguarding_consent" value="1" required aria-describedby="vol-c-err"><span>I understand screening and safeguarding guidelines may apply for roles involving minors, and I have reviewed the <a href="privacy">Privacy Policy</a> and <a href="safeguarding">Child Safeguarding</a> page. *</span></label><span class="field-error" id="vol-c-err" aria-live="polite"></span></div>
        <div class="field full"><button class="btn btn-primary" type="submit">Submit Volunteer Inquiry</button><div class="form-status" role="status" aria-live="polite"></div></div>
      </div>
    </form>
  </div>
</section>

<section class="section section-white" id="partner">
  <div class="wrap contact-grid">
    <div class="editorial-copy" data-reveal>
      <div class="eyebrow">Become a partner</div>
      <h2>Collaborate to open new doors for young people.</h2>
      <p>We welcome conversations with schools, churches, healthcare professionals, cultural groups, and local businesses across Dallas–Fort Worth interested in mentoring youth, co-hosting educational forums, supporting literacy, or sponsoring annual gatherings.</p>
      <div class="hero-actions">
        <a class="btn btn-outline" href="events">Signature Events</a>
        <a class="btn btn-gold" href="donate#sponsorship">Sponsorship Details</a>
      </div>
    </div>

    <form class="form-card" data-api-form="api/inquiries" novalidate data-reveal data-delay="1">
      <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="inquiry_type" value="partnership">
      <div class="hp-field" aria-hidden="true"><label for="part-hp">Leave blank</label><input id="part-hp" class="hp-input" name="website_url" type="text" tabindex="-1" autocomplete="off"></div>
      <h3>Partnership Inquiry</h3>
      <div class="form-grid">
        <div class="field"><label for="part-org">Organization name *</label><input id="part-org" name="organization" required autocomplete="organization" aria-describedby="part-org-err"><span class="field-error" id="part-org-err" aria-live="polite"></span></div>
        <div class="field"><label for="part-name">Contact name *</label><input id="part-name" name="full_name" required autocomplete="name" aria-describedby="part-name-err"><span class="field-error" id="part-name-err" aria-live="polite"></span></div>
        <div class="field"><label for="part-email">Email address *</label><input id="part-email" name="email" type="email" required autocomplete="email" aria-describedby="part-email-err"><span class="field-error" id="part-email-err" aria-live="polite"></span></div>
        <div class="field"><label for="part-type">Organization type</label><select id="part-type" name="organization_type">
          <option value="School or Educator">School or educational group</option>
          <option value="Church or Faith Community">Church or faith community</option>
          <option value="Community or Cultural Group">Community or cultural organization</option>
          <option value="Healthcare Professionals">Healthcare or medical group</option>
          <option value="Local Business or Sponsor">Local business or sponsor</option>
          <option value="Other">Other</option>
        </select></div>
        <div class="field full"><label for="part-msg">Collaboration idea *</label><textarea id="part-msg" name="message" required placeholder="Share how our organizations might work together." aria-describedby="part-msg-err"></textarea><span class="field-error" id="part-msg-err" aria-live="polite"></span></div>
        <div class="field full"><label class="checkbox-field"><input type="checkbox" name="consent" value="1" required aria-describedby="part-c-err"><span>I have reviewed the <a href="privacy">Privacy Policy</a> and agree to share this inquiry with Youths at Heart Corporation. *</span></label><span class="field-error" id="part-c-err" aria-live="polite"></span></div>
        <div class="field full"><button class="btn btn-primary" type="submit">Submit Partnership Inquiry</button><div class="form-status" role="status" aria-live="polite"></div></div>
      </div>
    </form>
  </div>
</section>
