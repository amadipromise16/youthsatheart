<?php
declare(strict_types=1);
$jsonLd = json_encode([
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    'mainEntity' => [
        ['@type' => 'Question', 'name' => 'What is Youths at Heart Corporation?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Youths at Heart Corporation is a community youth organization in Dallas–Fort Worth, Texas founded by Emmanuel Ndubuisi Onyegbule, empowering Nigerian and African-American youth through heritage, faith, creativity, literacy, and mentorship.']],
        ['@type' => 'Question', 'name' => 'What programs are available?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Listed programs include Dance & Movement, Music & Singing, Faith & Reading, Beauty Pageant, Cultural Performance, Spelling & Literacy, the Youth Book Club, and youth recognition through the Annual Youth Award Dinner & Forum.']],
        ['@type' => 'Question', 'name' => 'How can I contact Youths at Heart Corporation?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Email info@youthsatheart.org, call 469-364-0694, write to P.O. Box 550221, Dallas, TX 75355-0221, or submit the Contact Us form.']],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<section class="page-hero">
  <div class="wrap">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="./">Home</a><span aria-hidden="true">/</span><span aria-current="page">FAQ</span></nav>
    <div class="page-hero-inner" data-reveal="fade">
      <div class="eyebrow">Frequently asked questions</div>
      <h1>Clear answers for families, volunteers, and partners.</h1>
      <p>Verified answers about Youths at Heart Corporation. If you need details not covered here, please reach out directly.</p>
    </div>
  </div>
</section>

<section class="section section-white">
  <div class="wrap">
    <div class="faq-list" data-reveal>
      <details class="faq-item" open><summary>What is Youths at Heart Corporation?</summary><div class="faq-answer"><p>Youths at Heart Corporation is a community youth organization based in Dallas–Fort Worth, Texas and founded by Emmanuel Ndubuisi Onyegbule. We focus on empowering young people in the United States—especially Nigerian and African-American youth—through cultural heritage, faith, creativity, literacy, and mentorship.</p></div></details>
      <details class="faq-item"><summary>Who can participate in its programs?</summary><div class="faq-answer"><p>Programs serve young people and families in the Dallas–Fort Worth community. Because age ranges vary by program, parents or legal guardians should inquire via our <a href="programs#register">Program Interest form</a> for current session eligibility.</p></div></details>
      <details class="faq-item"><summary>What programs are available?</summary><div class="faq-answer"><p>Listed activities include Dance &amp; Movement, Music &amp; Singing, Faith &amp; Reading, Beauty Pageant, Cultural Performance, Spelling &amp; Literacy, the Youth Book Club, and community recognition through the Annual Youth Award Dinner &amp; Forum. See our <a href="programs">Programs directory</a>.</p></div></details>
      <details class="faq-item"><summary>How can a parent register a child?</summary><div class="faq-answer"><p>Parents or legal guardians can complete the <a href="programs#register">Program Interest form</a>, email <a href="mailto:info@youthsatheart.org">info@youthsatheart.org</a>, or call <a href="tel:+14693640694">469-364-0694</a>.</p></div></details>
      <details class="faq-item"><summary>How can I join the Youth Book Club?</summary><div class="faq-answer"><p>Visit our <a href="book-club">Youth Book Club page</a> to review featured titles (<em>I Love Mum</em>, <em>I Love Dad</em>, and <em>Basic Things You Should Know</em>) and submit a parent or educator inquiry.</p></div></details>
      <details class="faq-item"><summary>How can I volunteer?</summary><div class="faq-answer"><p>Submit the <a href="get-involved#volunteer">Volunteer Inquiry form</a> with your interests and availability. Roles involving minors may require references and safeguarding screening.</p></div></details>
      <details class="faq-item"><summary>Does the organization work with schools and community groups?</summary><div class="faq-answer"><p>Yes. Schools, churches, healthcare professionals, cultural groups, and local businesses are warmly welcomed to explore partnerships.</p></div></details>
      <details class="faq-item"><summary>How can my organization become a partner?</summary><div class="faq-answer"><p>Use the <a href="get-involved#partner">Partnership Inquiry form</a> or contact our office directly.</p></div></details>
      <details class="faq-item"><summary>How can I support the organization's mission?</summary><div class="faq-answer"><p>Visit our <a href="donate">Donate page</a> to learn how contributions support youth programs and to request verified giving options.</p></div></details>
      <details class="faq-item"><summary>Where are events held?</summary><div class="faq-answer"><p>Events serve the Dallas–Fort Worth, Texas region. Specific venues and confirmed dates are posted on our <a href="events">Events page</a> once announced.</p></div></details>
      <details class="faq-item"><summary>How can I contact Youths at Heart Corporation?</summary><div class="faq-answer"><p>Email <a href="mailto:info@youthsatheart.org">info@youthsatheart.org</a>, call <a href="tel:+14693640694">469-364-0694</a>, write to P.O. Box 550221, Dallas, TX 75355-0221, or visit <a href="contact">Contact Us</a>.</p></div></details>
    </div>
  </div>
</section>
