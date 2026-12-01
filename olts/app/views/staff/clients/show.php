<?php
// Expects $client (array), $shipments (array), $blockReason (string|null) and, for administrators, $impact (array|null).
$impact = $impact ?? null;
$id     = (int) $client['client_id'];
?>
<section class="container">
  <p class="back-link"><a href="<?= e(url('staff_clients')) ?>">&larr; Back to clients</a></p>

  <div class="page-head">
    <h1><?= e($client['company_name']) ?></h1>
    <a class="btn btn-primary" href="<?= e(url('staff_client_edit', ['id' => $id])) ?>">Edit client</a>
  </div>

  <div class="detail-grid">
    <div class="card">
      <h2>Client details</h2>
      <dl class="detail-list">
        <dt>Contact person</dt>
        <dd><?= e($client['contact_name']) ?></dd>
        <dt>Phone</dt>
        <dd><?= e($client['phone']) ?></dd>
        <dt>Business email</dt>
        <dd><?= e($client['email']) ?></dd>
        <dt>Login account</dt>
        <dd><?= $client['user_id'] !== null ? 'Yes, this client can log in' : 'No (walk-in client)' ?></dd>
      </dl>
    </div>

    <?php if (Auth::isAdmin() && is_array($impact)): ?>
      <div class="card danger-zone">
        <h2>Delete client (administrator)</h2>
        <p>This permanently deletes the client and everything that belongs to it:</p>
        <ul class="danger-list">
          <li><?= (int) $impact['shipments'] ?> shipment(s)</li>
          <li><?= (int) $impact['updates'] ?> tracking history entr<?= $impact['updates'] === 1 ? 'y' : 'ies' ?></li>
          <li><?= $impact['has_login'] ? 'the client\'s login account' : 'no login account' ?></li>
        </ul>
        <p>This cannot be undone.</p>
        <form method="post" action="<?= e(url('admin_client_delete')) ?>"
              data-confirm="Delete this client and everything listed? This cannot be undone.">
          <?= Csrf::field() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <div class="form-group">
            <label for="confirm_text">Type the company name to confirm</label>
            <input type="text" id="confirm_text" name="confirm_text" autocomplete="off" required
                   placeholder="<?= e($client['company_name']) ?>">
          </div>
          <button type="submit" class="btn btn-danger">Delete client and all its data</button>
        </form>
      </div>
    <?php else: ?>
      <div class="card danger-zone">
        <h2>Delete client</h2>
        <?php if (is_string($blockReason)): ?>
          <p><?= e($blockReason) ?></p>
          <button type="button" class="btn btn-danger" disabled>Delete client</button>
        <?php else: ?>
          <p>This client has no shipments and no login, so it can be removed. This cannot be undone.</p>
          <form method="post" action="<?= e(url('staff_client_delete')) ?>"
                data-confirm="Delete this client permanently?">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <button type="submit" class="btn btn-danger">Delete client</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <h2 class="section-gap">Shipments of this client</h2>
  <?php if (!$shipments): ?>
    <div class="empty-state">
      <p>This client has no shipments yet.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <caption class="visually-hidden">Shipments of <?= e($client['company_name']) ?></caption>
        <thead>
          <tr>
            <th scope="col">Tracking number</th>
            <th scope="col">Route</th>
            <th scope="col">Status</th>
            <th scope="col">Created</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($shipments as $s): ?>
            <tr>
              <td class="mono"><a href="<?= e(url('shipment_show', ['id' => $s['shipment_id']])) ?>"><?= e($s['tracking_no']) ?></a></td>
              <td><?= e($s['origin']) ?> &rarr; <?= e($s['destination']) ?></td>
              <td><span class="badge <?= e(status_class($s['status'])) ?>"><?= e($s['status']) ?></span></td>
              <td><?= e(format_datetime($s['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>