<?php
declare(strict_types=1);
/** @var ?string $error */
/** @var ?string $sentMessage */
/** @var string $csrfToken */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Forgot Password | Youths at Heart Admin</title>
  <link rel="icon" href="<?= e(app_url('favicon.ico')) ?>" sizes="any">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/admin.css')) ?>">
</head>
<body>
  <div class="adm-login-wrap">
    <div class="adm-login-card">
      <img src="<?= e(app_url('assets/images/logo-mark.png')) ?>" alt="Youths at Heart Corporation" width="56" height="49">
      <h1>Recover Admin Password</h1>
      <p>Enter your verified administrator email address to receive a single-use password-reset link.</p>
      <?php if (!empty($error)): ?>
        <div class="adm-alert err" role="alert"><?= e($error) ?></div>
      <?php endif; ?>
      <?php if (!empty($sentMessage)): ?>
        <div class="adm-alert ok" role="status"><?= e($sentMessage) ?></div>
      <?php endif; ?>
      <form method="post" action="<?= e(app_url('admin/forgot-password')) ?>" data-loading-text="Sending reset link...">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <div class="adm-field" style="margin-bottom:18px;">
          <label for="fp-email">Administrator email address</label>
          <input id="fp-email" name="email" type="email" required autocomplete="email" placeholder="you@example.com">
        </div>
        <button class="adm-btn" type="submit" style="width:100%;justify-content:center;padding:11px;">Send Reset Link</button>
      </form>
      <div class="adm-auth-links">
        <a href="<?= e(app_url('admin/login')) ?>">&larr; Back to Login</a>
      </div>
    </div>
  </div>
  <script src="<?= e(app_url('assets/js/admin.js')) ?>"></script>
</body>
</html>
