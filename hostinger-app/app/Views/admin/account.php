<?php
declare(strict_types=1);
/** @var ?array $flash */
/** @var string $csrfToken */
?>
<div class="adm-top"><h1>Account Security</h1></div>
<?php if (!empty($flash)): ?>
  <div class="adm-alert <?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
<?php endif; ?>
<div class="adm-card" style="max-width:520px;">
  <h2>Change Administrator Password</h2>
  <form method="post" action="<?= e(app_url('admin/account')) ?>" style="display:grid;gap:14px;">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <div class="adm-field">
      <label for="cur-pw">Current password</label>
      <input id="cur-pw" name="current_password" type="password" required autocomplete="current-password">
    </div>
    <div class="adm-field">
      <label for="new-pw">New password (minimum 12 characters)</label>
      <input id="new-pw" name="new_password" type="password" required minlength="12" autocomplete="new-password">
    </div>
    <div class="adm-field">
      <label for="cnf-pw">Confirm new password</label>
      <input id="cnf-pw" name="confirm_password" type="password" required minlength="12" autocomplete="new-password">
    </div>
    <button class="adm-btn" type="submit" style="width:fit-content;">Update Password</button>
  </form>
</div>
