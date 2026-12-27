<?php
declare(strict_types=1);
?>
<section class="page-hero">
  <div class="wrap">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="./">Home</a><span aria-hidden="true">/</span><span aria-current="page">Gallery</span></nav>
    <div class="page-hero-inner" data-reveal="fade">
      <div class="eyebrow">Community gallery</div>
      <h1>Scenes of heritage, fellowship, and creativity.</h1>
      <p>Select any image to view it larger using mouse, touch, or keyboard controls, or browse the verified historical event archive below.</p>
    </div>
  </div>
</section>

<section class="section section-white">
  <div class="wrap">
    <div class="notice-box" data-reveal>
      <strong>Authenticity &amp; Child Privacy Notice</strong>
      <p>The images below are illustrative concept visuals prepared for the website layout; genuine historical photographs from past gatherings are available in our verified external archive linked below. Written parent or guardian consent is required before publishing identifiable photos of minors, in accordance with our <a href="safeguarding" style="text-decoration:underline;">Child Safeguarding</a> standards.</p>
    </div>

    <div class="filter-bar" role="toolbar" aria-label="Filter gallery photos" data-reveal="fade">
      <button class="filter-btn is-active" type="button" data-filter="all" aria-pressed="true">All Photos</button>
      <button class="filter-btn" type="button" data-filter="community" aria-pressed="false">Community Activities</button>
      <button class="filter-btn" type="button" data-filter="culture" aria-pressed="false">Culture &amp; Heritage</button>
      <button class="filter-btn" type="button" data-filter="faith-arts" aria-pressed="false">Faith &amp; Arts</button>
      <button class="filter-btn" type="button" data-filter="events" aria-pressed="false">Youth Events</button>
    </div>

    <div class="gallery-grid">
      <button class="gallery-card" type="button" data-category="community" data-reveal="media" data-delay="1">
        <div class="gallery-thumb"><img src="assets/images/hero.webp" srcset="assets/images/hero-sm.webp 720w, assets/images/hero.webp 1440w" sizes="(max-width:768px) 100vw, 33vw" alt="Illustrative portrait of Nigerian-American youth smiling outdoors in Dallas" width="1440" height="960" loading="lazy"></div>
        <div class="gallery-caption"><span>Community Activities</span><strong>Dallas–Fort Worth Youth Fellowship (Illustrative)</strong></div>
      </button>

      <button class="gallery-card" type="button" data-category="culture" data-reveal="media" data-delay="2">
        <div class="gallery-thumb"><img src="assets/images/spark-culture.webp" alt="Illustrative scene of young women celebrating Nigerian cultural heritage" width="640" height="211" loading="lazy"></div>
        <div class="gallery-caption"><span>Culture &amp; Heritage</span><strong>Celebrating Cultural Roots (Illustrative)</strong></div>
      </button>

      <button class="gallery-card" type="button" data-category="events" data-reveal="media" data-delay="3">
        <div class="gallery-thumb"><img src="assets/images/event.webp" srcset="assets/images/event-sm.webp 640w, assets/images/event.webp 1280w" sizes="(max-width:768px) 100vw, 33vw" alt="Illustrative youth cultural showcase featuring a young speaker" width="1280" height="853" loading="lazy"></div>
        <div class="gallery-caption"><span>Youth Events</span><strong>Youth Cultural Showcase &amp; Speaking (Illustrative)</strong></div>
      </button>

      <button class="gallery-card" type="button" data-category="faith-arts" data-reveal="media" data-delay="1">
        <div class="gallery-thumb"><img src="assets/images/spark-faith.webp" alt="Illustrative scene of youth in quiet prayer and fellowship" width="640" height="207" loading="lazy"></div>
        <div class="gallery-caption"><span>Faith &amp; Arts</span><strong>Faith &amp; Character Gathering (Illustrative)</strong></div>
      </button>

      <button class="gallery-card" type="button" data-category="faith-arts" data-reveal="media" data-delay="2">
        <div class="gallery-thumb"><img src="assets/images/spark-creativity.webp" alt="Illustrative scene of a young artist painting on a canvas easel" width="640" height="209" loading="lazy"></div>
        <div class="gallery-caption"><span>Faith &amp; Arts</span><strong>Creative Studio &amp; Arts (Illustrative)</strong></div>
      </button>

      <button class="gallery-card" type="button" data-category="community" data-reveal="media" data-delay="3">
        <div class="gallery-thumb"><img src="assets/images/hero-home.webp" srcset="assets/images/hero-home-sm.webp 640w, assets/images/hero-home.webp 1274w" sizes="(max-width:768px) 100vw, 33vw" alt="Illustrative group portrait of smiling youth in Ankara prints in Dallas" width="1274" height="526" loading="lazy"></div>
        <div class="gallery-caption"><span>Community Activities</span><strong>Youth Cultural Pride in Dallas (Illustrative)</strong></div>
      </button>
    </div>

    <div class="cta-band" style="margin-top:52px;" data-reveal>
      <div>
        <div class="eyebrow">Verified historical archive</div>
        <h2>View genuine past event photographs.</h2>
        <p>Browse our external historical photo archive or reach out to submit approved community photographs.</p>
      </div>
      <div class="cta-actions">
        <a class="btn btn-gold" href="https://youthsatheart.org/event-photos/" target="_blank" rel="noopener noreferrer">Past Event Photo Archive</a>
        <a class="btn btn-ghost-light" href="contact">Contact Us</a>
      </div>
    </div>
  </div>
</section>

<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Photograph viewer" aria-hidden="true">
  <div class="lightbox-frame">
    <img id="lightbox-img" src="" alt="">
    <div class="lightbox-bar">
      <p id="lightbox-caption"></p>
      <div class="lightbox-controls">
        <button class="lightbox-btn" id="lightbox-prev" type="button" aria-label="Previous photo"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg></button>
        <button class="lightbox-btn" id="lightbox-next" type="button" aria-label="Next photo"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg></button>
        <button class="lightbox-btn" id="lightbox-close" type="button" aria-label="Close photo viewer"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg></button>
      </div>
    </div>
  </div>
</div>
