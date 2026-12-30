<?php
declare(strict_types=1);
/** @var array $logs */
/** @var array $notifications */
?>
<div class="adm-top"><h1>Email Delivery &amp; Security Audit Logs</h1></div>

<div class="adm-card">
  <h2>Email Notification Delivery Log</h2>
  <?php if (empty($notifications)): ?>
    <p style="color:#526377;">No email notifications have been logged yet.</p>
  <?php else: ?>
    <table class="adm-table">
      <thead><tr><th>Timestamp</th><th>Event</th><th>Recipient</th><th>Subject</th><th>Status</th><th>Details</th></tr></thead>
      <tbody>
        <?php foreach ($notifications as $n): ?>
        <tr>
          <td><?= e((string)$n['created_at']) ?></td>
          <td><?= e((string)$n['event_type']) ?></td>
          <td><?= e((string)$n['recipient_email']) ?></td>
          <td><?= e((string)$n['subject']) ?></td>
          <td><span class="adm-badge <?= $n['status'] === 'sent' ? 'ok' : ($n['status'] === 'unconfigured' ? 'warn' : 'err') ?>"><?= e((string)$n['status']) ?></span></td>
          <td><?= e((string)($n['error_summary'] ?? 'Delivered')) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="adm-card">
  <h2>Administrator Security Audit Log</h2>
  <?php if (empty($logs)): ?>
    <p style="color:#526377;">No audit events recorded yet.</p>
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
