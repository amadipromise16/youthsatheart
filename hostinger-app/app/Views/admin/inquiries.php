<?php
declare(strict_types=1);
/** @var array $inquiries */
/** @var ?string $filterType */
/** @var ?array $flash */
/** @var string $csrfToken */
?>
<div class="adm-top">
  <h1>Inquiries Management</h1>
  <div>
    <?php foreach (['' => 'All', 'contact' => 'Contact', 'program' => 'Programs', 'volunteer' => 'Volunteers', 'partnership' => 'Partners', 'event' => 'Events', 'donation' => 'Donations', 'book_club' => 'Book Club'] as $k => $lbl): ?>
      <a class="adm-btn <?= ($filterType ?? '') === $k ? '' : 'secondary' ?>" href="<?= e(app_url('admin/inquiries' . ($k ? '?type=' . $k : ''))) ?>" style="margin:2px;"><?= e($lbl) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<?php if (!empty($flash)): ?>
  <div class="adm-alert <?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
<?php endif; ?>

<div class="adm-card">
  <?php if (empty($inquiries)): ?>
    <p>No inquiries found for this filter.</p>
  <?php else: ?>
    <table class="adm-table">
      <thead>
        <tr><th>ID / Date</th><th>Category &amp; Sender</th><th>Message</th><th>Status &amp; Notes</th></tr>
      </thead>
      <tbody>
        <?php foreach ($inquiries as $row): ?>
        <tr>
          <td><strong>#<?= (int)$row['id'] ?></strong><br><small><?= e((string)$row['created_at']) ?></small></td>
          <td>
            <span class="adm-badge warn"><?= e((string)$row['inquiry_type']) ?></span><br>
            <strong><?= e((string)$row['full_name']) ?></strong><br>
            <a href="mailto:<?= e((string)$row['email']) ?>"><?= e((string)$row['email']) ?></a>
            <?php if (!empty($row['phone'])): ?><br><?= e((string)$row['phone']) ?><?php endif; ?>
            <?php if (!empty($row['organization'])): ?><br><em><?= e((string)$row['organization']) ?></em><?php endif; ?>
          </td>
          <td>
            <strong><?= e((string)$row['subject']) ?></strong>
            <p style="margin:6px 0 0;white-space:pre-wrap;"><?= e((string)$row['message']) ?></p>
          </td>
          <td>
            <form method="post" action="<?= e(app_url('admin/inquiries')) ?>" style="display:grid;gap:6px;min-width:190px;">
              <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <select name="status" style="padding:6px;border:1px solid #c5ceda;border-radius:6px;">
                <?php foreach (['new', 'reviewed', 'responded', 'archived'] as $st): ?>
                  <option value="<?= $st ?>"<?= $row['status'] === $st ? ' selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
              </select>
              <input name="admin_notes" value="<?= e((string)($row['admin_notes'] ?? '')) ?>" placeholder="Internal note..." style="padding:6px;border:1px solid #c5ceda;border-radius:6px;">
              <button class="adm-btn" type="submit" style="justify-content:center;">Save</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
