<?php
declare(strict_types=1);
/** @var ?string $error */
/** @var ?string $notice */
/** @var string $csrfToken */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Administrator Sign In | Youths at Heart Corporation</title>
  <link rel="icon" href="<?= e(app_url('favicon.ico')) ?>" sizes="any">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/admin.css')) ?>">
</head>
<body>
  <div class="adm-login-wrap">
    <div class="adm-login-card">
      <img src="<?= e(app_url('assets/images/logo-mark.png')) ?>" alt="Youths at Heart Corporation" width="56" height="49">
      <h1>Administrator Sign In</h1>
      <p>Authorized Youths at Heart Corporation staff only.</p>
      <?php if (!empty($notice)): ?>
        <div class="adm-alert ok" role="status"><?= e($notice) ?></div>
      <?php endif; ?>
      <?php if (!empty($error)): ?>
        <div class="adm-alert err" role="alert"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="post" action="<?= e(app_url('admin/login')) ?>" data-loading-text="Signing in...">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <div class="adm-field" style="margin-bottom:14px;">
          <label for="adm-email">Administrator email</label>
          <input id="adm-email" name="email" type="email" required autocomplete="username" placeholder="you@example.com">
        </div>
        <div class="adm-field" style="margin-bottom:20px;">
          <label for="adm-pass">Password</label>
          <div class="adm-pw-wrap">
            <input id="adm-pass" name="password" type="password" required autocomplete="current-password">
            <button class="adm-pw-toggle" type="button" data-pw-toggle="adm-pass" aria-pressed="false" aria-label="Show or hide password">Show</button>
          </div>
        </div>
        <button class="adm-btn" type="submit" style="width:100%;justify-content:center;padding:11px;">Sign In</button>
      </form>
      <div class="adm-auth-links">
        <a href="<?= e(app_url('/')) ?>">&larr; Return to website</a>
        <a href="<?= e(app_url('admin/forgot-password')) ?>" style="font-weight:700;">Forgot Password?</a>
      </div>
    </div>
  </div>
  <script src="<?= e(app_url('assets/js/admin.js')) ?>"></script>
</body>
</html>
