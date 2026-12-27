<?php
declare(strict_types=1);
/** @var int $newInquiries */
/** @var int $totalInquiries */
/** @var array $subCounts */
/** @var int $eventsCount */
/** @var array $recentInquiries */
?>
<div class="adm-top">
  <h1>Overview Dashboard</h1>
</div>

<div class="adm-stats">
  <div class="adm-stat"><span>New Inquiries</span><strong><?= (int)$newInquiries ?></strong></div>
  <div class="adm-stat"><span>Total Inquiries</span><strong><?= (int)$totalInquiries ?></strong></div>
  <div class="adm-stat"><span>Confirmed Subscribers</span><strong><?= (int)($subCounts['subscribed'] ?? 0) ?></strong></div>
  <div class="adm-stat"><span>Managed Events</span><strong><?= (int)$eventsCount ?></strong></div>
</div>

<div class="adm-card">
  <h2>Recent Inquiries</h2>
  <?php if (empty($recentInquiries)): ?>
    <p>No inquiries have been submitted yet.</p>
  <?php else: ?>
    <table class="adm-table">
      <thead>
        <tr><th>ID</th><th>Category</th><th>Name &amp; Email</th><th>Subject</th><th>Status</th><th>Received</th></tr>
      </thead>
      <tbody>
        <?php foreach ($recentInquiries as $row): ?>
        <tr>
          <td>#<?= (int)$row['id'] ?></td>
          <td><?= e(ucfirst(str_replace('_', ' ', (string)$row['inquiry_type']))) ?></td>
          <td><strong><?= e((string)$row['full_name']) ?></strong><br><?= e((string)$row['email']) ?></td>
          <td><?= e((string)$row['subject']) ?></td>
          <td><span class="adm-badge <?= $row['status'] === 'new' ? 'warn' : 'ok' ?>"><?= e((string)$row['status']) ?></span></td>
          <td><?= e((string)$row['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
