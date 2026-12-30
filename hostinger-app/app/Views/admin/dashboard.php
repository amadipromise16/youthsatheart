<?php
declare(strict_types=1);
/** @var int $newInquiries */
/** @var int $totalInquiries */
/** @var array $typeCounts */
/** @var array $subCounts */
/** @var int $eventsCount */
/** @var array $recentInquiries */
?>
<div class="adm-top">
  <h1>Overview Dashboard</h1>
</div>

<div class="adm-stats">
  <a class="adm-stat" href="<?= e(app_url('admin/subscribers')) ?>"><span>Newsletter Subscribers</span><strong><?= (int)($subCounts['subscribed'] ?? 0) ?></strong></a>
  <a class="adm-stat" href="<?= e(app_url('admin/inquiries?type=volunteer')) ?>"><span>Volunteer Inquiries</span><strong><?= (int)($typeCounts['volunteer'] ?? 0) ?></strong></a>
  <a class="adm-stat" href="<?= e(app_url('admin/inquiries?type=partnership')) ?>"><span>Partnership Inquiries</span><strong><?= (int)($typeCounts['partnership'] ?? 0) ?></strong></a>
  <a class="adm-stat" href="<?= e(app_url('admin/inquiries?type=program')) ?>"><span>Program Inquiries</span><strong><?= (int)($typeCounts['program'] ?? 0) ?></strong></a>
  <a class="adm-stat" href="<?= e(app_url('admin/inquiries?type=contact')) ?>"><span>Contact Messages</span><strong><?= (int)($typeCounts['contact'] ?? 0) ?></strong></a>
  <a class="adm-stat" href="<?= e(app_url('admin/inquiries?type=event')) ?>"><span>Event Inquiries</span><strong><?= (int)($typeCounts['event'] ?? 0) ?></strong></a>
  <a class="adm-stat" href="<?= e(app_url('admin/inquiries?type=donation')) ?>"><span>Donation Inquiries</span><strong><?= (int)($typeCounts['donation'] ?? 0) ?></strong></a>
  <div class="adm-stat"><span>Unreviewed (New)</span><strong><?= (int)$newInquiries ?></strong></div>
</div>

<div class="adm-card">
  <h2>Recent Submissions</h2>
  <?php if (empty($recentInquiries)): ?>
    <p style="color:#526377;">No website inquiries have been submitted yet. Live submissions from your website will appear here automatically.</p>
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
          <td><span class="adm-badge <?= $row['status'] === 'new' ? 'warn' : ($row['status'] === 'declined' ? 'err' : 'ok') ?>"><?= e(ucwords(str_replace('_', ' ', (string)$row['status']))) ?></span></td>
          <td><?= e((string)$row['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
