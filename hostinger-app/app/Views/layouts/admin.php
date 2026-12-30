<?php
declare(strict_types=1);
/** @var string $title */
/** @var string $activeTab */
/** @var array $admin */
/** @var string $csrfToken */
/** @var string $content */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> | Youths at Heart Admin</title>
  <link rel="icon" href="<?= e(app_url('favicon.ico')) ?>" sizes="any">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/admin.css')) ?>">
</head>
<body>
  <div class="adm-shell">
    <aside class="adm-sidebar">
      <a class="adm-brand" href="<?= e(app_url('admin/dashboard')) ?>">
        <img src="<?= e(app_url('assets/images/logo-mark.png')) ?>" alt="Logo">
        <span>Youths at Heart<br><small style="color:#ebc367;font-weight:600;">Administration</small></span>
      </a>
      <nav class="adm-nav" aria-label="Admin navigation">
        <a href="<?= e(app_url('admin/dashboard')) ?>" class="<?= $activeTab === 'dashboard' ? 'is-active' : '' ?>">Dashboard</a>
        <a href="<?= e(app_url('admin/inquiries')) ?>" class="<?= $activeTab === 'inquiries' ? 'is-active' : '' ?>">Inquiries</a>
        <a href="<?= e(app_url('admin/subscribers')) ?>" class="<?= $activeTab === 'subscribers' ? 'is-active' : '' ?>">Subscribers</a>
        <a href="<?= e(app_url('admin/events')) ?>" class="<?= $activeTab === 'events' ? 'is-active' : '' ?>">Events &amp; RSVPs</a>
        <?php if (($admin['role'] ?? '') === 'super_admin'): ?>
        <a href="<?= e(app_url('admin/audit')) ?>" class="<?= $activeTab === 'audit' ? 'is-active' : '' ?>">Audit Log</a>
        <?php endif; ?>
        <a href="<?= e(app_url('admin/account')) ?>" class="<?= $activeTab === 'account' ? 'is-active' : '' ?>">Account Security</a>
        <a href="<?= e(app_url('/')) ?>" target="_blank" rel="noopener">View Public Site</a>
      </nav>
      <div class="adm-sidebar-foot">
        <div>Signed in as<br><strong style="color:#fff;"><?= e((string)$admin['name']) ?></strong></div>
        <div style="margin:4px 0 12px;"><?= e((string)$admin['role']) ?></div>
        <form method="post" action="<?= e(app_url('admin/logout')) ?>">
          <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
          <button class="adm-btn secondary" type="submit" style="width:100%;justify-content:center;">Sign Out</button>
        </form>
      </div>
    </aside>
    <main class="adm-main">
      <?= $content ?>
    </main>
  </div>
  <script src="<?= e(app_url('assets/js/admin.js')) ?>"></script>
</body>
</html>
