<?php
declare(strict_types=1);
/** @var string $csrfToken */
?>
<section class="page-hero">
  <div class="wrap">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="./">Home</a><span aria-hidden="true">/</span><span aria-current="page">Youth Book Club</span></nav>
    <div class="page-hero-inner" data-reveal="fade">
      <div class="eyebrow">Youth book club</div>
      <h1>Open a book. Open a world.</h1>
      <p>Our Book Club invites young readers and families to build steady reading habits, deepen vocabulary, and talk together about gratitude, character, and everyday wisdom.</p>
      <div class="hero-actions" style="margin-top:22px;">
        <a class="btn btn-primary" href="#book-inquiry">Ask About Joining</a>
        <a class="btn btn-outline" href="#featured-books">Featured Titles</a>
      </div>
    </div>
  </div>
</section>

<section class="section section-white">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <div><div class="eyebrow">Benefits of reading</div><h2>Why families make time for books.</h2></div>
      <p>Consistent reading strengthens academic performance while opening natural conversations at home.</p>
    </div>
    <div class="values-grid">
      <article class="value-card" data-reveal data-delay="1"><span class="card-index">01</span><h3>Language &amp; comprehension</h3><p>Regular reading strengthens vocabulary, spelling awareness, writing clarity, and focus in every school subject.</p></article>
      <article class="value-card" data-reveal data-delay="2"><span class="card-index">02</span><h3>Family gratitude &amp; character</h3><p>Stories centered on respect and appreciation give children clear, relatable models of kindness and responsibility.</p></article>
      <article class="value-card" data-reveal data-delay="3"><span class="card-index">03</span><h3>Confident communication</h3><p>Talking about chapters with peers and parents builds the confidence to express ideas thoughtfully.</p></article>
    </div>
  </div>
</section>

<section class="section section-cream" id="featured-books">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <div><div class="eyebrow">Featured books</div><h2>Titles highlighted in our Book Club.</h2></div>
      <p>Illustrative title cards representing the featured Youths at Heart titles. Contact us for book availability and current edition details.</p>
    </div>
    <div class="book-showcase">
      <article class="book-item" data-reveal data-delay="1">
        <div class="book-cover cover-navy" role="img" aria-label="Illustrative title display for I Love Mum"><small>Youth Book Club</small><strong>I Love Mum</strong><small>Youths at Heart</small></div>
        <div><h3>I Love Mum</h3><p>A warm celebration of maternal love, family respect, and everyday gratitude for mothers.</p></div>
      </article>
      <article class="book-item" data-reveal data-delay="2">
        <div class="book-cover cover-gold" role="img" aria-label="Illustrative title display for I Love Dad"><small>Youth Book Club</small><strong>I Love Dad</strong><small>Youths at Heart</small></div>
        <div><h3>I Love Dad</h3><p>Encourages appreciation, open conversation, and respect for fathers and positive mentors.</p></div>
      </article>
      <article class="book-item" data-reveal data-delay="3">
        <div class="book-cover cover-emerald" role="img" aria-label="Illustrative title display for Basic Things You Should Know"><small>Youth Book Club</small><strong>Basic Things You Should Know</strong><small>Youths at Heart</small></div>
        <div><h3>Basic Things You Should Know</h3><p>Practical foundational lessons nurturing curiosity, sound judgment, and everyday readiness for young readers.</p></div>
      </article>
    </div>
  </div>
</section>

<section class="section section-white">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <div><div class="eyebrow">Parent &amp; educator resources</div><h2>Supporting young readers at home.</h2></div>
      <p>Book Club schedules are confirmed directly with parents and caregivers—children are never asked to create online accounts.</p>
    </div>
    <div class="values-grid" style="margin-bottom:32px;">
      <article class="value-card" data-reveal data-delay="1"><span class="card-index">Home Tip 01</span><h3>Read aloud for 15 minutes</h3><p>Taking turns reading pages aloud builds pacing, pronunciation, and shared family enjoyment.</p></article>
      <article class="value-card" data-reveal data-delay="2"><span class="card-index">Home Tip 02</span><h3>Ask reflective questions</h3><p>Invite children to share one lesson they noticed, one new word they learned, and how it applies at home or school.</p></article>
      <article class="value-card" data-reveal data-delay="3"><span class="card-index">Home Tip 03</span><h3>Pair with word challenges</h3><p>Combine book reading with our <a href="programs#program-literacy" style="text-decoration:underline;">Spelling &amp; Literacy</a> activities to build lasting language confidence.</p></article>
    </div>

    <div class="faq-list" data-reveal>
      <details class="faq-item"><summary>How do families obtain the featured Book Club titles?</summary><div class="faq-answer"><p>Submit the parent/guardian inquiry form below or call <a href="tel:+14693640694">469-364-0694</a> to ask about current book availability and upcoming Dallas–Fort Worth reading gatherings.</p></div></details>
      <details class="faq-item"><summary>Do children need to share personal details online?</summary><div class="faq-answer"><p>No. Book Club inquiries are completed by parents, legal guardians, or educators only.</p></div></details>
    </div>
  </div>
</section>

<section class="section section-cream" id="book-inquiry">
  <div class="wrap contact-grid">
    <div class="contact-panel" data-reveal>
      <div class="eyebrow">Join the reading circle</div>
      <h2>Ask about the Youth Book Club.</h2>
      <p>Parents, legal guardians, and teachers can inquire here for featured titles and upcoming session schedules.</p>
      <div class="contact-list">
        <div class="contact-item"><span>Email</span><a href="mailto:info@youthsatheart.org">info@youthsatheart.org</a></div>
        <div class="contact-item"><span>Phone</span><a href="tel:+14693640694">469-364-0694</a></div>
      </div>
    </div>

    <form class="form-card" data-api-form="api/inquiries" novalidate data-reveal data-delay="1">
      <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="inquiry_type" value="book_club">
      <input type="hidden" name="topic" value="Youth Book Club">
      <div class="hp-field" aria-hidden="true"><label for="bc-hp">Leave blank</label><input id="bc-hp" class="hp-input" name="website_url" type="text" tabindex="-1" autocomplete="off"></div>
      <h3>Book Club Inquiry</h3>
      <div class="form-grid">
        <div class="field"><label for="bc-name">Parent, guardian, or educator name *</label><input id="bc-name" name="full_name" required autocomplete="name" aria-describedby="bc-name-err"><span class="field-error" id="bc-name-err" aria-live="polite"></span></div>
        <div class="field"><label for="bc-email">Email address *</label><input id="bc-email" name="email" type="email" required autocomplete="email" aria-describedby="bc-email-err"><span class="field-error" id="bc-email-err" aria-live="polite"></span></div>
        <div class="field full"><label for="bc-msg">Questions or notes *</label><textarea id="bc-msg" name="message" required placeholder="Ask about featured titles, age groups, or upcoming reading sessions." aria-describedby="bc-msg-err"></textarea><span class="field-error" id="bc-msg-err" aria-live="polite"></span></div>
        <div class="field full"><label class="checkbox-field"><input type="checkbox" name="consent" value="1" required aria-describedby="bc-c-err"><span>I confirm I am an adult (18+) or parent/legal guardian submitting this inquiry under the <a href="privacy">Privacy Policy</a>. *</span></label><span class="field-error" id="bc-c-err" aria-live="polite"></span></div>
        <div class="field full"><button class="btn btn-primary" type="submit">Send Book Club Inquiry</button><div class="form-status" role="status" aria-live="polite"></div></div>
      </div>
    </form>
  </div>
</section>
