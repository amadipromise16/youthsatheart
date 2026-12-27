<?php
declare(strict_types=1);
/** @var array $events */
/** @var string $csrfToken */
$jsonLd = json_encode([
    '@context'   => 'https://schema.org',
    '@type'      => 'NGO',
    'name'       => 'Youths at Heart Corporation',
    'slogan'     => 'Rooted in culture. Rising with purpose.',
    'url'        => app_url('/'),
    'email'      => 'mailto:' . config('app.org_email', 'info@youthsatheart.org'),
    'telephone'  => '+1-469-364-0694',
    'founder'    => ['@type' => 'Person', 'name' => 'Emmanuel Ndubuisi Onyegbule'],
    'areaServed' => ['@type' => 'Place', 'name' => 'Dallas–Fort Worth, Texas'],
    'address'    => [
        '@type'               => 'PostalAddress',
        'postOfficeBoxNumber' => '550221',
        'addressLocality'     => 'Dallas',
        'addressRegion'       => 'TX',
        'postalCode'          => '75355-0221',
        'addressCountry'      => 'US',
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$primaryEvent = $events[0] ?? \App\Models\Event::fallbackSignatureEvent();
?>

<section class="home-hero">
  <div class="wrap home-hero-grid">
    <div class="home-hero-copy">
      <div class="hero-slogan" data-reveal="fade">Rooted in culture. Rising with purpose.</div>
      <h1 data-reveal="fade" data-delay="1">Empowering Young People to Grow, Lead, and Thrive.</h1>
      <p class="hero-lead" data-reveal="fade" data-delay="1">Youths at Heart Corporation · Dallas–Fort Worth, Texas</p>
      <p class="hero-intro" data-reveal="fade" data-delay="2">At Youths at Heart Corporation, we help young people—especially Nigerian and African-American youth—take pride in their heritage, uncover their creative talents, build character rooted in faith, and step confidently into adulthood.</p>
      <div class="hero-actions" data-reveal="fade" data-delay="3">
        <a class="btn btn-primary" href="programs">
          Explore Our Programs
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg>
        </a>
        <a class="btn btn-outline" href="get-involved">Get Involved</a>
        <a class="btn btn-gold" href="donate">Support Our Mission</a>
      </div>
    </div>

    <div class="home-hero-visual" data-reveal="media">
      <img
        src="assets/images/hero.webp"
        srcset="assets/images/hero-sm.webp 720w, assets/images/hero.webp 1440w"
        sizes="(max-width: 1000px) 100vw, 50vw"
        alt="Smiling Nigerian-American young people gathered outdoors in Dallas with the city skyline behind them"
        width="1440"
        height="960"
        fetchpriority="high">
      <div class="hero-caption-bar">Every young person carries a gift worth encouraging.</div>
    </div>
  </div>
</section>

<section class="mission-band" aria-labelledby="mission-heading">
  <div class="wrap mission-band-inner" data-reveal="fade">
    <div>
      <h2 id="mission-heading">Our Mission</h2>
      <p>To serve youth in the United States—with a special focus on Nigerian and African-American families in Dallas–Fort Worth—through heritage, faith, literacy, mentorship, and creative expression.</p>
    </div>
    <a class="btn btn-white" href="about">
      About Us
      <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg>
    </a>
  </div>
</section>

<section class="section section-cream" aria-labelledby="pillars-heading">
  <div class="wrap">
    <div class="spark-header" data-reveal>
      <div class="eyebrow">Our core pillars</div>
      <h2 id="pillars-heading">Where heritage, faith, and talent meet.</h2>
      <p>Every activity we host rests on three steady commitments to young people and their families.</p>
    </div>

    <div class="spark-grid">
      <article class="spark-card" data-reveal="media" data-delay="1">
        <div class="spark-photo">
          <img src="assets/images/spark-culture.webp" alt="Young women celebrating Nigerian cultural attire and heritage" width="640" height="211" loading="lazy">
        </div>
        <div class="spark-body">
          <span class="spark-kicker">Pillar 01</span>
          <h3>Culture &amp; Heritage</h3>
          <p>Traditional dance, cultural performances, and youth pageants help students honor their roots while building genuine belonging.</p>
          <a class="inline-link" href="programs#culture">
            Explore cultural programs
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg>
          </a>
        </div>
      </article>

      <article class="spark-card" data-reveal="media" data-delay="2">
        <div class="spark-photo">
          <img src="assets/images/spark-faith.webp" alt="Young man praying alongside supportive youth peers" width="640" height="207" loading="lazy">
        </div>
        <div class="spark-body">
          <span class="spark-kicker">Pillar 02</span>
          <h3>Faith &amp; Character</h3>
          <p>Bible reading circles and caring mentorship encourage gratitude, integrity, and steady moral grounding in everyday life.</p>
          <a class="inline-link" href="programs#faith">
            Explore faith &amp; reading
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg>
          </a>
        </div>
      </article>

      <article class="spark-card" data-reveal="media" data-delay="3">
        <div class="spark-photo">
          <img src="assets/images/spark-creativity.webp" alt="Young artist painting on a canvas easel during a creative session" width="640" height="209" loading="lazy">
        </div>
        <div class="spark-body">
          <span class="spark-kicker">Pillar 03</span>
          <h3>Creativity &amp; Arts</h3>
          <p>Music, singing, stage performance, and literacy challenges give young people the confidence to find and share their own voice.</p>
          <a class="inline-link" href="programs#creativity">
            Explore creative programs
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg>
          </a>
        </div>
      </article>
    </div>
  </div>
</section>

<section class="section section-white" aria-labelledby="featured-programs-heading">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <div>
        <div class="eyebrow">Featured programs</div>
        <h2 id="featured-programs-heading">Practical spaces to discover what you do well.</h2>
      </div>
      <p>From rehearsals and Bible reading to spelling challenges and book discussions, our programs meet young people where their curiosity begins.</p>
    </div>

    <div class="program-grid">
      <article class="program-card" data-reveal data-delay="1">
        <div class="program-meta"><span class="card-index">01</span><span class="program-tag">Cultural Heritage</span></div>
        <h3>Dance &amp; Cultural Performance</h3>
        <p>Traditional Nigerian and contemporary dance ensembles celebrating African and American traditions while building joy, fitness, and teamwork.</p>
        <a class="inline-link" href="programs#program-dance">Learn more <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg></a>
      </article>

      <article class="program-card" data-reveal data-delay="2">
        <div class="program-meta"><span class="card-index">02</span><span class="program-tag">Performing Arts</span></div>
        <h3>Music &amp; Singing</h3>
        <p>Vocal coaching, choir groups, and encouraging stage sessions helping youth develop musical discipline and performance confidence.</p>
        <a class="inline-link" href="programs#program-music">Learn more <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg></a>
      </article>

      <article class="program-card" data-reveal data-delay="3">
        <div class="program-meta"><span class="card-index">03</span><span class="program-tag">Faith &amp; Reading</span></div>
        <h3>Faith &amp; Bible Reading</h3>
        <p>Guided Bible reading where young people ask honest questions, build strong character, and apply timeless principles to daily decisions.</p>
        <a class="inline-link" href="programs#program-faith">Learn more <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg></a>
      </article>

      <article class="program-card" data-reveal data-delay="1">
        <div class="program-meta"><span class="card-index">04</span><span class="program-tag">Literacy</span></div>
        <h3>Youth Book Club</h3>
        <p>Encouraging lifelong reading habits with featured family titles including <em>I Love Mum</em>, <em>I Love Dad</em>, and <em>Basic Things You Should Know</em>.</p>
        <a class="inline-link" href="book-club">Learn more <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg></a>
      </article>

      <article class="program-card" data-reveal data-delay="2">
        <div class="program-meta"><span class="card-index">05</span><span class="program-tag">Communication</span></div>
        <h3>Spelling &amp; Literacy</h3>
        <p>Friendly word challenges that strengthen vocabulary, clear speech, and classroom confidence.</p>
        <a class="inline-link" href="programs#program-literacy">Learn more <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg></a>
      </article>

      <article class="program-card" data-reveal data-delay="3">
        <div class="program-meta"><span class="card-index">06</span><span class="program-tag">Recognition</span></div>
        <h3>Pageant &amp; Youth Recognition</h3>
        <p>Celebrating inner grace, intellect, and cultural pride alongside our Annual Youth Award Dinner &amp; Forum honoring community health.</p>
        <a class="inline-link" href="programs#program-pageant">Learn more <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg></a>
      </article>
    </div>
  </div>
</section>

<section class="section section-cream" aria-labelledby="impact-heading">
  <div class="wrap split-grid">
    <div class="editorial-photo" data-reveal="media">
      <img
        src="assets/images/hero-home.webp"
        srcset="assets/images/hero-home-sm.webp 640w, assets/images/hero-home.webp 1274w"
        sizes="(max-width: 1000px) 100vw, 50vw"
        alt="Smiling Nigerian-American young people celebrating fellowship in Dallas"
        width="1274"
        height="526"
        loading="lazy">
    </div>
    <div class="editorial-copy" data-reveal>
      <div class="eyebrow">Community impact &amp; goals</div>
      <h2 id="impact-heading">Measuring what matters to families.</h2>
      <p>We believe real youth development shows up in steady character, pride in heritage, reading confidence, and the courage to serve others. Rather than publishing estimates, we keep our focus transparent on the goals our programs serve every season.</p>
      <p>Founded in Dallas, Texas by Emmanuel Ndubuisi Onyegbule, Youths at Heart continues expanding opportunities across performing arts, literacy, and youth mentorship.</p>
      <div class="hero-actions">
        <a class="btn btn-primary" href="impact">Read Our Impact &amp; Goals</a>
        <a class="btn btn-outline" href="gallery">Browse Gallery</a>
      </div>
    </div>
  </div>
</section>

<section class="section section-white" aria-labelledby="events-heading">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <div>
        <div class="eyebrow">Featured event</div>
        <h2 id="events-heading">Community gatherings in Dallas–Fort Worth.</h2>
      </div>
      <p>Event dates and venues are posted as soon as leadership confirms them.</p>
    </div>

    <article class="event-card" data-reveal="media">
      <div class="event-card-media">
        <img
          src="assets/images/event.webp"
          srcset="assets/images/event-sm.webp 640w, assets/images/event.webp 1280w"
          sizes="(max-width: 1000px) 100vw, 330px"
          alt="Young speaker addressing the community during a cultural youth showcase"
          width="1280"
          height="853"
          loading="lazy">
      </div>
      <div class="event-card-body">
        <div><span class="status-badge"><?= $primaryEvent['registration_status'] === 'open' ? 'Registration Open' : 'Date &amp; Venue to Be Announced' ?></span></div>
        <h3><?= e((string)$primaryEvent['title']) ?></h3>
        <div class="event-card-meta">
          <span><strong>Date:</strong> <?= e((string)($primaryEvent['event_date'] ?: 'To be announced')) ?></span>
          <span><strong>Time:</strong> <?= e((string)($primaryEvent['event_time'] ?: 'To be announced')) ?></span>
          <span><strong>Location:</strong> <?= e((string)$primaryEvent['venue']) ?></span>
        </div>
        <p><?= e((string)$primaryEvent['summary']) ?></p>
        <div class="hero-actions" style="margin-top:auto;padding-top:6px;">
          <a class="btn btn-primary" href="events">Event Details</a>
          <a class="btn btn-outline" href="events#event-register">Request Announcements</a>
        </div>
      </div>
    </article>
  </div>
</section>

<!--
  APPROVED STORIES & TESTIMONIALS PLACEHOLDER (Hidden until written-permission testimonials are supplied)
-->

<section class="section section-cream" aria-labelledby="involved-heading">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <div>
        <div class="eyebrow">Get involved</div>
        <h2 id="involved-heading">Four ways to walk alongside our youth.</h2>
      </div>
      <p>Parents, mentors, educators, churches, and local supporters all help keep youth programs welcoming and strong.</p>
    </div>

    <div class="highlight-strip">
      <article class="highlight-card" data-reveal data-delay="1">
        <span class="highlight-kicker">01 · Volunteer</span>
        <h3>Share Your Time</h3>
        <p>Assist with literacy sessions, music and cultural rehearsals, youth mentorship, or community events.</p>
        <a class="inline-link" href="get-involved#volunteer">Volunteer inquiry <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg></a>
      </article>

      <article class="highlight-card" data-reveal data-delay="2">
        <span class="highlight-kicker">02 · Families</span>
        <h3>Join a Program</h3>
        <p>Parents and legal guardians can submit a program interest inquiry to receive seasonal schedules.</p>
        <a class="inline-link" href="programs#register">Register interest <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg></a>
      </article>

      <article class="highlight-card" data-reveal data-delay="3">
        <span class="highlight-kicker">03 · Collaborate</span>
        <h3>Become a Partner</h3>
        <p>Schools, churches, healthcare groups, and local businesses can partner with us on workshops and events.</p>
        <a class="inline-link" href="get-involved#partner">Partner with us <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg></a>
      </article>

      <article class="highlight-card" data-reveal data-delay="3">
        <span class="highlight-kicker">04 · Give</span>
        <h3>Support Our Mission</h3>
        <p>Learn how contributions sustain workshops, reading circles, and annual youth recognition.</p>
        <a class="inline-link" href="donate">Giving details <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg></a>
      </article>
    </div>
  </div>
</section>

<section class="section section-white" aria-labelledby="newsletter-heading">
  <div class="wrap">
    <div class="newsletter-card" data-reveal>
      <div>
        <div class="eyebrow">Newsletter</div>
        <h2 id="newsletter-heading">Stay connected with community announcements.</h2>
        <p>Receive verified updates on youth programs, Book Club readings, and confirmed dates for the Annual Youth Award Dinner &amp; Forum. Double opt-in confirmation keeps your inbox protected, and you can unsubscribe with one click anytime.</p>
      </div>

      <form class="newsletter-form" data-api-form="api/newsletter" novalidate>
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <div class="hp-field" aria-hidden="true">
          <label for="nl-hp">Leave blank</label>
          <input id="nl-hp" class="hp-input" name="website_url" type="text" tabindex="-1" autocomplete="off">
        </div>

        <div class="field">
          <label for="nl-email">Email address</label>
          <div class="newsletter-row">
            <input id="nl-email" name="email" type="email" autocomplete="email" required placeholder="you@example.com" aria-describedby="nl-email-err">
            <button class="btn btn-primary" type="submit">Subscribe</button>
          </div>
          <span class="field-error" id="nl-email-err" aria-live="polite"></span>
        </div>

        <div>
          <label class="checkbox-field">
            <input type="checkbox" name="consent" value="1" required aria-describedby="nl-consent-err">
            <span>I am 18 or older (or a parent/guardian) and consent to receive email updates from Youths at Heart Corporation under the <a href="privacy">Privacy Policy</a>.</span>
          </label>
          <span class="field-error" id="nl-consent-err" aria-live="polite"></span>
        </div>

        <div class="form-status" role="status" aria-live="polite"></div>
      </form>
    </div>
  </div>
</section>
