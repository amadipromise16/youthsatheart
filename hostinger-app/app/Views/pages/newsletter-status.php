<?php
declare(strict_types=1);
/** @var bool $statusOk */
/** @var string $heading */
/** @var string $body */
?>
<section class="section section-cream">
  <div class="wrap" style="max-width:680px;padding-top:24px;padding-bottom:24px;">
    <div class="form-card" style="text-align:center;">
      <div class="eyebrow" style="justify-content:center;"><?= $statusOk ? 'Confirmed' : 'Notice' ?></div>
      <h1 style="font-size:clamp(1.85rem,3.5vw,2.6rem);margin-bottom:14px;"><?= e($heading) ?></h1>
      <p style="margin-bottom:26px;font-size:1.02rem;"><?= e($body) ?></p>
      <div class="hero-actions" style="justify-content:center;">
        <a class="btn btn-primary" href="<?= e(app_url('/')) ?>">Return to Homepage</a>
        <a class="btn btn-outline" href="<?= e(app_url('contact')) ?>">Contact Us</a>
      </div>
    </div>
  </div>
</section>
