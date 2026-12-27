<?php
declare(strict_types=1);
/** @var array $logs */
?>
<div class="adm-top"><h1>Security Audit Log</h1></div>
<div class="adm-card">
  <?php if (empty($logs)): ?>
    <p>No audit events recorded yet.</p>
  <?php else: ?>
    <table class="adm-table">
      <thead><tr><th>Timestamp</th><th>Admin</th><th>Action</th><th>Entity</th><th>Details</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
        <tr>
          <td><?= e((string)$log['created_at']) ?></td>
          <td><?= e((string)($log['admin_email'] ?? 'System')) ?></td>
          <td><strong><?= e((string)$log['action']) ?></strong></td>
          <td><?= e((string)($log['entity_type'] ?? '—')) ?> <?= $log['entity_id'] ? '#' . (int)$log['entity_id'] : '' ?></td>
          <td><code><?= e((string)($log['details_json'] ?? '')) ?></code></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
