<?php
declare(strict_types=1);
/** @var array $events */
/** @var array $registrations */
/** @var ?array $flash */
/** @var string $csrfToken */
?>
<div class="adm-top">
  <h1>Events &amp; Registrations</h1>
</div>

<?php if (!empty($flash)): ?>
  <div class="adm-alert <?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
<?php endif; ?>

<div class="adm-card">
  <h2>Publish or Update a Verified Event</h2>
  <form method="post" action="<?= e(app_url('admin/events')) ?>" class="adm-form-grid">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <div class="adm-field">
      <label for="ev-title">Event Title *</label>
      <input id="ev-title" name="title" required placeholder="e.g., Annual Youth Award Dinner &amp; Forum">
    </div>
    <div class="adm-field">
      <label for="ev-status">Registration Status *</label>
      <select id="ev-status" name="registration_status">
        <option value="tba">To Be Announced</option>
        <option value="open">Open for Registration</option>
        <option value="closed">Registration Closed</option>
        <option value="completed">Completed</option>
      </select>
    </div>
    <div class="adm-field">
      <label for="ev-date">Confirmed Date (leave blank if TBA)</label>
      <input id="ev-date" name="event_date" type="date">
    </div>
    <div class="adm-field">
      <label for="ev-time">Time</label>
      <input id="ev-time" name="event_time" placeholder="e.g., 5:00 PM – 8:30 PM CDT">
    </div>
    <div class="adm-field">
      <label for="ev-venue">Venue</label>
      <input id="ev-venue" name="venue" value="Dallas–Fort Worth, Texas">
    </div>
    <div class="adm-field">
      <label for="ev-cap">Seating Capacity (optional)</label>
      <input id="ev-cap" name="capacity" type="number" min="1" placeholder="Leave blank if unlimited">
    </div>
    <div class="adm-field full">
      <label for="ev-sum">Short Summary *</label>
      <input id="ev-sum" name="summary" required maxlength="300">
    </div>
    <div class="adm-field full">
      <label for="ev-desc">Full Description</label>
      <textarea id="ev-desc" name="description" rows="3"></textarea>
    </div>
    <div class="adm-field full">
      <label><input type="checkbox" name="is_published" value="1" checked> Publish publicly on the Events page</label>
    </div>
    <div class="adm-field full">
      <button class="adm-btn" type="submit" style="width:fit-content;">Save Event</button>
    </div>
  </form>
</div>

<div class="adm-card">
  <h2>Managed Events</h2>
  <table class="adm-table">
    <thead><tr><th>Title</th><th>Date / Time</th><th>Venue</th><th>Status</th><th>Registered</th></tr></thead>
    <tbody>
      <?php foreach ($events as $ev): ?>
      <tr>
        <td><strong><?= e((string)$ev['title']) ?></strong></td>
        <td><?= e((string)($ev['event_date'] ?: 'TBA')) ?> · <?= e((string)$ev['event_time']) ?></td>
        <td><?= e((string)$ev['venue']) ?></td>
        <td><span class="adm-badge <?= $ev['registration_status'] === 'open' ? 'ok' : 'warn' ?>"><?= e((string)$ev['registration_status']) ?></span></td>
        <td><?= (int)($ev['registered_count'] ?? 0) ?><?= $ev['capacity'] ? ' / ' . (int)$ev['capacity'] : '' ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="adm-card">
  <h2>Event Registrations</h2>
  <?php if (empty($registrations)): ?>
    <p>No event registrations recorded yet.</p>
  <?php else: ?>
    <table class="adm-table">
      <thead><tr><th>Event</th><th>Attendee / Guardian</th><th>Email</th><th>Party</th><th>Status</th><th>Submitted</th></tr></thead>
      <tbody>
        <?php foreach ($registrations as $r): ?>
        <tr>
          <td><?= e((string)$r['event_title']) ?></td>
          <td><?= e((string)$r['attendee_name']) ?></td>
          <td><?= e((string)$r['email']) ?></td>
          <td><?= (int)$r['party_size'] ?></td>
          <td><span class="adm-badge <?= $r['status'] === 'confirmed' ? 'ok' : 'warn' ?>"><?= e((string)$r['status']) ?></span></td>
          <td><?= e((string)$r['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
