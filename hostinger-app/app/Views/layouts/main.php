<?php
declare(strict_types=1);
/** @var string $title */
/** @var string $description */
/** @var string $content */
/** @var string $csrfToken */
$canonical = $canonical ?? app_url('/');
$robots = $robots ?? 'index, follow';
$ogImage = $ogImage ?? app_url('assets/images/hero.webp');
$nav = $nav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($description ?? '') ?>">
  <meta name="robots" content="<?= e($robots) ?>">
  <meta name="theme-color" content="#0f2442">
  <meta name="csrf-token" content="<?= e($csrfToken ?? '') ?>">
  <title><?= e($title ?? 'Youths at Heart Corporation') ?></title>
  <base href="<?= e(base_path()) ?>">
  <link rel="canonical" href="<?= e($canonical) ?>">
  <meta property="og:site_name" content="Youths at Heart Corporation">
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= e($title ?? 'Youths at Heart Corporation') ?>">
  <meta property="og:description" content="<?= e($description ?? '') ?>">
  <meta property="og:url" content="<?= e($canonical) ?>">
  <meta property="og:image" content="<?= e($ogImage) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($title ?? 'Youths at Heart Corporation') ?>">
  <meta name="twitter:description" content="<?= e($description ?? '') ?>">
  <meta name="twitter:image" content="<?= e($ogImage) ?>">
  <link rel="icon" href="favicon.ico" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="192x192" href="assets/images/favicon-192x192.png">
  <link rel="apple-touch-icon" sizes="180x180" href="assets/images/apple-touch-icon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:ital,opsz,wght@0,8..60,600;0,8..60,700;0,8..60,800;1,8..60,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/styles.css">
  <?php if (!empty($jsonLd)): ?>
  <script type="application/ld+json"><?= $jsonLd ?></script>
  <?php endif; ?>
</head>
<body>
  <a class="skip-link" href="#main">Skip to main content</a>
  <?php require APP_ROOT . '/app/Views/partials/header.php'; ?>
  <main id="main"><?= $content ?></main>
  <?php require APP_ROOT . '/app/Views/partials/footer.php'; ?>
  <script src="assets/js/app.js" defer></script>
</body>
</html>
