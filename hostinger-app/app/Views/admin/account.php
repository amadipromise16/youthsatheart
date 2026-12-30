<?php
declare(strict_types=1);
/** @var array $admin */
/** @var ?array $flash */
/** @var string $csrfToken */
?>
<div class="adm-top"><h1>Account &amp; Password Security</h1></div>
<?php if (!empty($flash)): ?>
  <div class="adm-alert <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div>
<?php endif; ?>

<div class="adm-card" style="max-width:560px;">
  <h2>Change Password</h2>
  <p style="margin:0 0 16px;color:#526377;font-size:0.9rem;">
    Signed in as <strong><?= e((string)$admin['email']) ?></strong>.
    Changing your password immediately signs out all other active administrator sessions and emails a security notice to your verified address.
  </p>
  <form method="post" action="<?= e(app_url('admin/account')) ?>" style="display:grid;gap:14px;" data-loading-text="Saving changes...">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <div class="adm-field">
      <label for="cur-pw">Current password</label>
      <div class="adm-pw-wrap">
        <input id="cur-pw" name="current_password" type="password" required autocomplete="current-password">
        <button class="adm-pw-toggle" type="button" data-pw-toggle="cur-pw" aria-pressed="false" aria-label="Show or hide current password">Show</button>
      </div>
    </div>
    <div class="adm-field">
      <label for="new-pw">New password</label>
      <div class="adm-pw-wrap">
        <input id="new-pw" name="new_password" type="password" required minlength="10" autocomplete="new-password" data-pw-strength="acc-meter">
        <button class="adm-pw-toggle" type="button" data-pw-toggle="new-pw" aria-pressed="false" aria-label="Show or hide new password">Show</button>
      </div>
      <div class="adm-pw-meter" id="acc-meter">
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
    <div class="adm-field">
      <label for="cnf-pw">Confirm new password</label>
      <div class="adm-pw-wrap">
        <input id="cnf-pw" name="confirm_password" type="password" required minlength="10" autocomplete="new-password">
        <button class="adm-pw-toggle" type="button" data-pw-toggle="cnf-pw" aria-pressed="false" aria-label="Show or hide confirm password">Show</button>
      </div>
    </div>
    <button class="adm-btn" type="submit" style="width:fit-content;padding:10px 20px;">Save Changes</button>
  </form>
</div>
