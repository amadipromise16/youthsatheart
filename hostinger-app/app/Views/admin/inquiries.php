<?php
declare(strict_types=1);
/** @var array $inquiries */
/** @var ?string $filterType */
/** @var ?string $filterStatus */
/** @var string $search */
/** @var string $sort */
/** @var ?array $flash */
/** @var string $csrfToken */

$statusOptions = [
    'new'          => 'New',
    'under_review' => 'Under Review',
    'approved'     => 'Approved',
    'declined'     => 'Declined',
    'resolved'     => 'Resolved',
];
?>
<div class="adm-top">
  <h1>Inquiries &amp; Applications</h1>
  <div style="display:flex;flex-wrap:wrap;gap:6px;">
    <?php foreach (['' => 'All', 'volunteer' => 'Volunteers', 'partnership' => 'Partnerships', 'program' => 'Programs', 'contact' => 'Contacts', 'event' => 'Events', 'donation' => 'Donations'] as $k => $lbl): ?>
      <a class="adm-btn <?= ($filterType ?? '') === $k ? '' : 'secondary' ?>" href="<?= e(app_url('admin/inquiries' . ($k ? '?type=' . $k : ''))) ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
    <a class="adm-btn secondary" href="<?= e(app_url('admin/inquiries/export.csv' . ($filterType ? '?type=' . urlencode($filterType) : ''))) ?>">Export CSV</a>
  </div>
</div>

<?php if (!empty($flash)): ?>
  <div class="adm-alert <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div>
<?php endif; ?>

<form class="adm-toolbar" method="get" action="<?= e(app_url('admin/inquiries')) ?>">
  <?php if ($filterType): ?><input type="hidden" name="type" value="<?= e($filterType) ?>"><?php endif; ?>
  <input type="search" name="search" value="<?= e($search) ?>" placeholder="Search name, email, organization, or message...">
  <select name="status" aria-label="Filter by status">
    <option value="">All statuses</option>
    <?php foreach ($statusOptions as $sk => $sl): ?>
      <option value="<?= e($sk) ?>"<?= ($filterStatus ?? '') === $sk ? ' selected' : '' ?>><?= e($sl) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="sort" aria-label="Sort order">
    <option value="desc"<?= $sort === 'desc' ? ' selected' : '' ?>>Newest first</option>
    <option value="asc"<?= $sort === 'asc' ? ' selected' : '' ?>>Oldest first</option>
  </select>
  <button class="adm-btn" type="submit">Apply</button>
</form>

<div class="adm-card">
  <?php if (empty($inquiries)): ?>
    <p style="color:#526377;">No records match this view.</p>
  <?php else: ?>
    <table class="adm-table">
      <thead>
        <tr><th>ID / Date</th><th>Category &amp; Sender</th><th>Full Details</th><th>Status &amp; Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($inquiries as $row): ?>
        <?php
          $meta = !empty($row['metadata_json']) ? json_decode((string)$row['metadata_json'], true) : null;
          $allowed = in_array((string)$row['inquiry_type'], ['volunteer', 'partnership'], true)
            ? ['new', 'under_review', 'approved', 'declined', 'resolved']
            : ['new', 'under_review', 'resolved'];
        ?>
        <tr>
          <td><strong>#<?= (int)$row['id'] ?></strong><br><small><?= e((string)$row['created_at']) ?></small></td>
          <td>
            <span class="adm-badge <?= $row['status'] === 'new' ? 'warn' : ($row['status'] === 'declined' ? 'err' : 'ok') ?>"><?= e(ucfirst((string)$row['inquiry_type'])) ?></span><br>
            <strong><?= e((string)$row['full_name']) ?></strong><br>
            <a href="mailto:<?= e((string)$row['email']) ?>"><?= e((string)$row['email']) ?></a>
            <?php if (!empty($row['phone'])): ?><br><?= e((string)$row['phone']) ?><?php endif; ?>
            <?php if (!empty($row['organization'])): ?><br><em><?= e((string)$row['organization']) ?></em><?php endif; ?>
          </td>
          <td>
            <strong><?= e((string)$row['subject']) ?></strong>
            <?php if (is_array($meta) && !empty($meta)): ?>
              <div style="font-size:0.82rem;color:#526377;margin-top:4px;">
                <?php foreach ($meta as $mk => $mv): ?>
                  <div><strong><?= e(ucwords(str_replace('_', ' ', (string)$mk))) ?>:</strong> <?= e((string)$mv) ?></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <p style="margin:6px 0 0;white-space:pre-wrap;"><?= e((string)$row['message']) ?></p>
          </td>
          <td>
            <form method="post" action="<?= e(app_url('admin/inquiries' . ($filterType ? '?type=' . urlencode($filterType) : ''))) ?>" style="display:grid;gap:6px;min-width:195px;">
              <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <select name="status" style="padding:6px;border:1px solid #c5ceda;border-radius:6px;">
                <?php foreach ($allowed as $st): ?>
                  <option value="<?= e($st) ?>"<?= $row['status'] === $st ? ' selected' : '' ?>><?= e($statusOptions[$st] ?? ucfirst($st)) ?></option>
                <?php endforeach; ?>
              </select>
              <input name="admin_notes" value="<?= e((string)($row['admin_notes'] ?? '')) ?>" placeholder="Internal note..." style="padding:6px;border:1px solid #c5ceda;border-radius:6px;">
              <button class="adm-btn" type="submit" style="justify-content:center;">Save</button>
            </form>
            <form method="post" action="<?= e(app_url('admin/inquiries' . ($filterType ? '?type=' . urlencode($filterType) : ''))) ?>" data-confirm="Permanently delete inquiry #<?= (int)$row['id'] ?>? This cannot be undone." style="margin-top:6px;">
              <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <button class="adm-btn danger" type="submit" style="width:100%;justify-content:center;padding:6px;">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
