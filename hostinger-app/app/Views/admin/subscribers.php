<?php
declare(strict_types=1);
/** @var array $subCounts */
/** @var array $subscribers */
/** @var ?array $flash */
/** @var string $csrfToken */
?>
<div class="adm-top">
  <h1>Newsletter Subscribers</h1>
</div>

<?php if (!empty($flash)): ?>
  <div class="adm-alert <?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
<?php endif; ?>

<div class="adm-stats">
  <div class="adm-stat"><span>Confirmed</span><strong><?= (int)($subCounts['subscribed'] ?? 0) ?></strong></div>
  <div class="adm-stat"><span>Pending Opt-In</span><strong><?= (int)($subCounts['pending'] ?? 0) ?></strong></div>
  <div class="adm-stat"><span>Unsubscribed</span><strong><?= (int)($subCounts['unsubscribed'] ?? 0) ?></strong></div>
  <div class="adm-stat"><span>Total Records</span><strong><?= (int)($subCounts['total'] ?? 0) ?></strong></div>
</div>

<div class="adm-card">
  <?php if (empty($subscribers)): ?>
    <p>No newsletter subscribers yet.</p>
  <?php else: ?>
    <table class="adm-table">
      <thead>
        <tr><th>Email</th><th>Status</th><th>Confirmed</th><th>Created</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php foreach ($subscribers as $sub): ?>
        <tr>
          <td><?= e((string)$sub['email']) ?></td>
          <td><span class="adm-badge <?= $sub['status'] === 'subscribed' ? 'ok' : ($sub['status'] === 'pending' ? 'warn' : 'err') ?>"><?= e((string)$sub['status']) ?></span></td>
          <td><?= e((string)($sub['confirmed_at'] ?? '—')) ?></td>
          <td><?= e((string)$sub['created_at']) ?></td>
          <td>
            <form method="post" action="<?= e(app_url('admin/subscribers')) ?>" style="display:inline;">
              <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="id" value="<?= (int)$sub['id'] ?>">
              <?php if ($sub['status'] !== 'unsubscribed'): ?>
                <input type="hidden" name="status" value="unsubscribed">
                <button class="adm-btn secondary" type="submit">Unsubscribe</button>
              <?php else: ?>
                <input type="hidden" name="status" value="subscribed">
                <button class="adm-btn" type="submit">Restore</button>
              <?php endif; ?>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
