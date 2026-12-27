<?php
declare(strict_types=1);
/** @var array $events */
/** @var string $csrfToken */
$openEvents = array_values(array_filter($events, static fn(array $ev): bool => ($ev['registration_status'] ?? '') === 'open' && (int)($ev['id'] ?? 0) > 0));
?>
<section class="page-hero">
  <div class="wrap">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="./">Home</a><span aria-hidden="true">/</span><span aria-current="page">Events</span></nav>
    <div class="page-hero-inner" data-reveal="fade">
      <div class="eyebrow">Events &amp; community</div>
      <h1>Gatherings that inspire families and youth.</h1>
      <p>From the Annual Youth Award Dinner &amp; Forum to cultural showcases and youth talent stages, our events bring Dallas–Fort Worth neighbors together.</p>
    </div>
  </div>
</section>

<section class="section section-white" id="upcoming">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <div><div class="eyebrow">Event schedule</div><h2>Upcoming &amp; signature gatherings.</h2></div>
      <p>Dates and venues appear below only after official confirmation by Youths at Heart Corporation.</p>
    </div>

    <?php foreach ($events as $idx => $ev): ?>
      <?php if ($idx === 0): ?>
      <article class="feature-event" id="award-dinner" data-reveal="media" style="margin-bottom:28px;">
        <div class="feature-event-media">
          <img
            src="<?= e((string)($ev['image_path'] ?: 'assets/images/event.webp')) ?>"
            srcset="assets/images/event-sm.webp 640w, assets/images/event.webp 1280w"
            sizes="(max-width: 1000px) 100vw, 50vw"
            alt="Young speaker addressing the audience at a Youths at Heart cultural gathering"
            width="1280"
            height="853"
            loading="lazy">
        </div>
        <div class="feature-event-body">
          <div class="eyebrow">Signature event</div>
          <h2><?= e((string)$ev['title']) ?></h2>
          <p><?= e((string)$ev['description']) ?></p>
          <div class="event-facts">
            <div><span>Date</span><strong><?= e((string)($ev['event_date'] ?: 'To be announced')) ?></strong></div>
            <div><span>Time</span><strong><?= e((string)($ev['event_time'] ?: 'To be announced')) ?></strong></div>
            <div><span>Venue</span><strong><?= e((string)$ev['venue']) ?></strong></div>
            <div><span>Registration</span><strong><?= $ev['registration_status'] === 'open' ? 'Open now' : 'Advance inquiries open' ?></strong></div>
          </div>
          <div class="hero-actions">
            <a class="btn btn-gold" href="#event-register" data-scroll-form="event-register"><?= $ev['registration_status'] === 'open' ? 'Register Now' : 'Request Confirmed Dates' ?></a>
            <a class="btn btn-white" href="gallery">Event Photographs</a>
          </div>
        </div>
      </article>
      <?php else: ?>
      <article class="event-card" data-reveal="media">
        <div class="event-card-media">
          <img src="<?= e((string)($ev['image_path'] ?: 'assets/images/event.webp')) ?>" alt="<?= e((string)$ev['title']) ?>" width="1280" height="853" loading="lazy">
        </div>
        <div class="event-card-body">
          <div><span class="status-badge"><?= e(strtoupper((string)$ev['registration_status'])) ?></span></div>
          <h3><?= e((string)$ev['title']) ?></h3>
          <div class="event-card-meta">
            <span><strong>Date:</strong> <?= e((string)($ev['event_date'] ?: 'To be announced')) ?></span>
            <span><strong>Time:</strong> <?= e((string)$ev['event_time']) ?></span>
            <span><strong>Venue:</strong> <?= e((string)$ev['venue']) ?></span>
          </div>
          <p><?= e((string)$ev['summary']) ?></p>
          <?php if (!empty($ev['accessibility_notes'])): ?><p class="form-note">Accessibility: <?= e((string)$ev['accessibility_notes']) ?></p><?php endif; ?>
        </div>
      </article>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="section section-cream">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <div><div class="eyebrow">Throughout the year</div><h2>Community event pillars.</h2></div>
      <p>Parents, youth, volunteers, and community partners are warmly welcomed at every gathering.</p>
    </div>
    <div class="values-grid">
      <article class="value-card" data-reveal data-delay="1"><span class="card-index">01</span><h3>Cultural Showcases</h3><p>Celebrations of Nigerian and African-American heritage through dance, traditional attire, and shared storytelling.</p></article>
      <article class="value-card" data-reveal data-delay="2"><span class="card-index">02</span><h3>Talent Performances</h3><p>Supportive youth stages for vocalists, choirs, dancers, and young speakers sharing their gifts before family and neighbors.</p></article>
      <article class="value-card" data-reveal data-delay="3"><span class="card-index">03</span><h3>Youth Recognition</h3><p>Formal recognition forums honoring contributions to human health and encouraging youth interested in healthcare careers.</p></article>
    </div>

    <div class="cta-band" style="margin-top:48px;" data-reveal>
      <div>
        <div class="eyebrow">Past events &amp; photographs</div>
        <h2>Explore scenes from earlier community gatherings.</h2>
        <p>Visit our photo gallery or browse the verified external event archive.</p>
      </div>
      <div class="cta-actions">
        <a class="btn btn-gold" href="gallery">Open Gallery</a>
        <a class="btn btn-ghost-light" href="https://youthsatheart.org/event-photos/" target="_blank" rel="noopener noreferrer">Past Event Photo Archive</a>
      </div>
    </div>
  </div>
</section>

<section class="section section-white" id="event-register">
  <div class="wrap contact-grid">
    <div class="contact-panel" data-reveal>
      <div class="eyebrow"><?= $openEvents ? 'Event registration' : 'Event announcements' ?></div>
      <h2><?= $openEvents ? 'Reserve your seat online.' : 'Ask about upcoming dates &amp; participation.' ?></h2>
      <p><?= $openEvents ? 'Select an open event below to register. Duplicate registrations for the same email address are automatically prevented.' : 'When dates for the next Annual Youth Award Dinner &amp; Forum or cultural showcase are confirmed, our team shares venue and registration details directly.' ?></p>
      <div class="contact-list">
        <div class="contact-item"><span>Email</span><a href="mailto:info@youthsatheart.org">info@youthsatheart.org</a></div>
        <div class="contact-item"><span>Phone</span><a href="tel:+14693640694">469-364-0694</a></div>
        <div class="contact-item"><span>Accessibility</span><div>Please note any accessibility accommodations in advance so we can plan thoughtfully.</div></div>
      </div>
    </div>

    <?php if ($openEvents): ?>
    <form class="form-card" data-api-form="api/event-register" novalidate data-reveal data-delay="1">
      <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
      <div class="hp-field" aria-hidden="true"><label for="ereg-hp">Leave blank</label><input id="ereg-hp" class="hp-input" name="website_url" type="text" tabindex="-1" autocomplete="off"></div>
      <h3>Online Event Registration</h3>
      <p class="form-intro">Adults or parents/legal guardians may register attendees below.</p>
      <div class="form-grid">
        <div class="field full">
          <label for="ereg-event">Select event *</label>
          <select id="ereg-event" name="event_id" required>
            <?php foreach ($openEvents as $oe): ?>
              <option value="<?= (int)$oe['id'] ?>"><?= e((string)$oe['title']) ?> (<?= e((string)($oe['event_date'] ?: 'TBA')) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="ereg-name">Full name (adult or guardian) *</label><input id="ereg-name" name="attendee_name" required aria-describedby="ereg-name-err"><span class="field-error" id="ereg-name-err" aria-live="polite"></span></div>
        <div class="field"><label for="ereg-email">Email address *</label><input id="ereg-email" name="email" type="email" required aria-describedby="ereg-email-err"><span class="field-error" id="ereg-email-err" aria-live="polite"></span></div>
        <div class="field"><label for="ereg-phone">Phone (optional)</label><input id="ereg-phone" name="phone" type="tel"></div>
        <div class="field"><label for="ereg-size">Number of attendees</label><input id="ereg-size" name="party_size" type="number" min="1" max="10" value="1"></div>
        <div class="field full"><label for="ereg-acc">Accessibility notes (optional)</label><input id="ereg-acc" name="accessibility_needs" placeholder="Optional seating or accommodation notes"></div>
        <div class="field full"><label class="checkbox-field"><input type="checkbox" name="consent" value="1" required aria-describedby="ereg-c-err"><span>I confirm I am an adult (18+) or parent/legal guardian submitting this registration under the <a href="privacy">Privacy Policy</a>. *</span></label><span class="field-error" id="ereg-c-err" aria-live="polite"></span></div>
        <div class="field full"><button class="btn btn-primary" type="submit">Complete Registration</button><div class="form-status" role="status" aria-live="polite"></div></div>
      </div>
    </form>
    <?php else: ?>
    <form class="form-card" data-api-form="api/inquiries" novalidate data-reveal data-delay="1">
      <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="inquiry_type" value="event">
      <div class="hp-field" aria-hidden="true"><label for="ev-hp">Leave blank</label><input id="ev-hp" class="hp-input" name="website_url" type="text" tabindex="-1" autocomplete="off"></div>
      <h3>Event Inquiry &amp; Announcements</h3>
      <p class="form-intro">Receive confirmed date, venue, and registration announcements from Youths at Heart Corporation.</p>
      <div class="form-grid">
        <div class="field"><label for="ev-name">Your name *</label><input id="ev-name" name="full_name" required autocomplete="name" aria-describedby="ev-name-err"><span class="field-error" id="ev-name-err" aria-live="polite"></span></div>
        <div class="field"><label for="ev-email">Email address *</label><input id="ev-email" name="email" type="email" required autocomplete="email" aria-describedby="ev-email-err"><span class="field-error" id="ev-email-err" aria-live="polite"></span></div>
        <div class="field full">
          <label for="ev-topic">Event interest</label>
          <select id="ev-topic" name="topic" data-prefill="topic">
            <option value="Annual Youth Award Dinner &amp; Forum">Annual Youth Award Dinner &amp; Forum</option>
            <option value="Cultural Showcase">Cultural Showcases</option>
            <option value="Talent Performance">Youth Talent Performances</option>
            <option value="Event Sponsorship or Volunteering">Event Sponsorship or Volunteering</option>
          </select>
        </div>
        <div class="field full"><label for="ev-msg">Message *</label><textarea id="ev-msg" name="message" required placeholder="Share your questions or let us know how your family would like to participate." aria-describedby="ev-msg-err"></textarea><span class="field-error" id="ev-msg-err" aria-live="polite"></span></div>
        <div class="field full"><label class="checkbox-field"><input type="checkbox" name="consent" value="1" required aria-describedby="ev-c-err"><span>I confirm I am an adult (18+) or parent/legal guardian submitting this inquiry and have reviewed the <a href="privacy">Privacy Policy</a>. *</span></label><span class="field-error" id="ev-c-err" aria-live="polite"></span></div>
        <div class="field full"><button class="btn btn-primary" type="submit">Submit Event Inquiry</button><div class="form-status" role="status" aria-live="polite"></div></div>
      </div>
    </form>
    <?php endif; ?>
  </div>
</section>
