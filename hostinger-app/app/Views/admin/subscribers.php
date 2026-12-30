<?php
declare(strict_types=1);
/** @var array $subCounts */
/** @var array $subscribers */
/** @var ?string $filterStatus */
/** @var string $search */
/** @var string $sort */
/** @var ?array $flash */
/** @var string $csrfToken */
?>
<div class="adm-top">
  <h1>Newsletter Subscribers</h1>
  <a class="adm-btn secondary" href="<?= e(app_url('admin/subscribers/export.csv')) ?>">Export CSV</a>
</div>

<?php if (!empty($flash)): ?>
  <div class="adm-alert <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div>
<?php endif; ?>

<div class="adm-stats">
  <div class="adm-stat"><span>Confirmed</span><strong><?= (int)($subCounts['subscribed'] ?? 0) ?></strong></div>
  <div class="adm-stat"><span>Pending Opt-In</span><strong><?= (int)($subCounts['pending'] ?? 0) ?></strong></div>
  <div class="adm-stat"><span>Unsubscribed</span><strong><?= (int)($subCounts['unsubscribed'] ?? 0) ?></strong></div>
  <div class="adm-stat"><span>Total Records</span><strong><?= (int)($subCounts['total'] ?? 0) ?></strong></div>
</div>

<form class="adm-toolbar" method="get" action="<?= e(app_url('admin/subscribers')) ?>">
  <input type="search" name="search" value="<?= e($search) ?>" placeholder="Search subscriber email...">
  <select name="status" aria-label="Filter status">
    <option value="">All statuses</option>
    <option value="subscribed"<?= ($filterStatus ?? '') === 'subscribed' ? ' selected' : '' ?>>Subscribed</option>
    <option value="pending"<?= ($filterStatus ?? '') === 'pending' ? ' selected' : '' ?>>Pending</option>
    <option value="unsubscribed"<?= ($filterStatus ?? '') === 'unsubscribed' ? ' selected' : '' ?>>Unsubscribed</option>
  </select>
  <select name="sort" aria-label="Sort order">
    <option value="desc"<?= $sort === 'desc' ? ' selected' : '' ?>>Newest first</option>
    <option value="asc"<?= $sort === 'asc' ? ' selected' : '' ?>>Oldest first</option>
  </select>
  <button class="adm-btn" type="submit">Apply</button>
</form>

<div class="adm-card">
  <?php if (empty($subscribers)): ?>
    <p style="color:#526377;">No newsletter subscribers yet.</p>
  <?php else: ?>
    <table class="adm-table">
      <thead>
        <tr><th>Email</th><th>Status</th><th>Confirmed</th><th>Subscribed On</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($subscribers as $sub): ?>
        <tr>
          <td><?= e((string)$sub['email']) ?></td>
          <td><span class="adm-badge <?= $sub['status'] === 'subscribed' ? 'ok' : ($sub['status'] === 'pending' ? 'warn' : 'err') ?>"><?= e((string)$sub['status']) ?></span></td>
          <td><?= e((string)($sub['confirmed_at'] ?? '—')) ?></td>
          <td><?= e((string)$sub['created_at']) ?></td>
          <td style="display:flex;gap:6px;flex-wrap:wrap;">
            <form method="post" action="<?= e(app_url('admin/subscribers')) ?>">
              <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int)$sub['id'] ?>">
              <?php if ($sub['status'] !== 'unsubscribed'): ?>
                <input type="hidden" name="status" value="unsubscribed">
                <button class="adm-btn secondary" type="submit">Unsubscribe</button>
              <?php else: ?>
                <input type="hidden" name="status" value="subscribed">
                <button class="adm-btn" type="submit">Restore</button>
              <?php endif; ?>
            </form>
            <form method="post" action="<?= e(app_url('admin/subscribers')) ?>" data-confirm="Permanently delete subscriber <?= e((string)$sub['email']) ?>?">
              <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$sub['id'] ?>">
              <button class="adm-btn danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
