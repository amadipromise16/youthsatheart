<?php
declare(strict_types=1);
/** @var string $token */
/** @var bool $tokenValid */
/** @var bool $done */
/** @var ?string $error */
/** @var string $csrfToken */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Reset Password | Youths at Heart Admin</title>
  <link rel="icon" href="<?= e(app_url('favicon.ico')) ?>" sizes="any">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/admin.css')) ?>">
</head>
<body>
  <div class="adm-login-wrap">
    <div class="adm-login-card">
      <img src="<?= e(app_url('assets/images/logo-mark.png')) ?>" alt="Youths at Heart Corporation" width="56" height="49">
      <h1>Reset Password</h1>
      <?php if ($done): ?>
        <div class="adm-alert ok" role="status">Your password has been updated securely and all previous sessions have been signed out. You may now sign in with your new password.</div>
        <a class="adm-btn" href="<?= e(app_url('admin/login?notice=pw_reset')) ?>" style="width:100%;justify-content:center;padding:11px;">Go to Admin Login</a>
      <?php elseif (!$tokenValid): ?>
        <div class="adm-alert err" role="alert"><?= e($error ?? 'This password-reset link is invalid, expired, or has already been used.') ?></div>
        <p>For your security, reset links expire quickly and can only be used once.</p>
        <a class="adm-btn" href="<?= e(app_url('admin/forgot-password')) ?>" style="width:100%;justify-content:center;padding:11px;">Request a New Reset Link</a>
        <div class="adm-auth-links">
          <a href="<?= e(app_url('admin/login')) ?>">&larr; Back to Login</a>
        </div>
      <?php else: ?>
        <p>Choose a strong new password for your Youths at Heart Corporation administrator account.</p>
        <?php if (!empty($error)): ?>
          <div class="adm-alert err" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(app_url('admin/reset-password')) ?>" data-loading-text="Resetting password...">
          <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="adm-field" style="margin-bottom:14px;">
            <label for="rp-new">New password</label>
            <div class="adm-pw-wrap">
              <input id="rp-new" name="new_password" type="password" required minlength="10" autocomplete="new-password" data-pw-strength="rp-meter">
              <button class="adm-pw-toggle" type="button" data-pw-toggle="rp-new" aria-pressed="false" aria-label="Show or hide new password">Show</button>
            </div>
            <div class="adm-pw-meter" id="rp-meter">
              <div class="adm-pw-track"><div class="adm-pw-bar" data-pw-bar></div></div>
              <span data-pw-label>Enter a strong password</span>
              <ul class="adm-pw-rules">
                <li data-rule="len">10+ characters</li>
                <li data-rule="upper">Uppercase letter</li>
                <li data-rule="lower">Lowercase letter</li>
                <li data-rule="num">Number (0-9)</li>
                <li data-rule="sym">Special symbol</li>
              </ul>
            </div>
          </div>
          <div class="adm-field" style="margin-bottom:20px;">
            <label for="rp-cnf">Confirm new password</label>
            <div class="adm-pw-wrap">
              <input id="rp-cnf" name="confirm_password" type="password" required minlength="10" autocomplete="new-password">
              <button class="adm-pw-toggle" type="button" data-pw-toggle="rp-cnf" aria-pressed="false" aria-label="Show or hide confirmation password">Show</button>
            </div>
          </div>
          <button class="adm-btn" type="submit" style="width:100%;justify-content:center;padding:11px;">Reset Password</button>
        </form>
        <div class="adm-auth-links">
          <a href="<?= e(app_url('admin/login')) ?>">&larr; Back to Login</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <script src="<?= e(app_url('assets/js/admin.js')) ?>"></script>
</body>
</html>
