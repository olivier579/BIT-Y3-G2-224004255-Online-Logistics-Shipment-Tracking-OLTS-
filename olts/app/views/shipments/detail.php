<?php
// Expects $shipment (array), $history (array, oldest first), $proof (array|null, only for delivered shipments) and $deleteReason (string|null, staff only).
$isStaff   = Auth::isStaff();          // true for staff and administrators
$latest    = $history ? $history[count($history) - 1] : null;
$backPage  = $isStaff ? 'staff_shipments' : 'client_dashboard';
$backLabel = $isStaff ? 'all shipments' : 'my shipments';
$id        = (int) $shipment['shipment_id'];
$historyCount = count($history);
?>
<section class="container">
  <p class="back-link"><a href="<?= e(url($backPage)) ?>">&larr; Back to <?= e($backLabel) ?></a></p>

  <div class="page-head">
    <div>
      <p class="hint">Tracking number</p>
      <h1 class="mono-title"><?= e($shipment['tracking_no']) ?></h1>
    </div>
    <span class="badge <?= e(status_class($shipment['status'])) ?>"><?= e($shipment['status']) ?></span>
  </div>

  <div class="detail-grid">
    <div class="card">
      <h2>Shipment details</h2>
      <dl class="detail-list">
        <dt>Client</dt>
        <dd><?= e($shipment['company_name']) ?></dd>
        <dt>Origin</dt>
        <dd><?= e($shipment['origin']) ?></dd>
        <dt>Destination</dt>
        <dd><?= e($shipment['destination']) ?></dd>
        <dt>Created</dt>
        <dd><?= e(format_datetime($shipment['created_at'])) ?></dd>
        <dt>Latest status</dt>
        <dd><span class="badge <?= e(status_class($shipment['status'])) ?>"><?= e($shipment['status']) ?></span></dd>
        <?php if ($latest): ?>
          <dt>Last known location</dt>
          <dd><?= e($latest['location']) ?> <span class="hint">(<?= e(format_datetime($latest['updated_at'])) ?>)</span></dd>
        <?php endif; ?>
      </dl>
    </div>

    <div class="card">
      <h2>Tracking history</h2>
      <p class="hint">Oldest first. Earlier steps are never removed.</p>

      <?php if (!$history): ?>
        <p>No updates have been recorded for this shipment yet.</p>
      <?php else: ?>
        <ol class="timeline">
          <?php foreach ($history as $i => $u): ?>
            <?php
              $isLast = ($i === $historyCount - 1);
              $class  = (!$isLast || $u['status'] === 'Delivered') ? 'done' : 'current';
            ?>
            <li class="<?= $class ?>">
              <strong><?= e($u['status']) ?></strong>
              <span><?= e($u['location']) ?></span>
              <time datetime="<?= e($u['updated_at']) ?>"><?= e(format_datetime($u['updated_at'])) ?></time>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($shipment['status'] === 'Delivered'): ?>
    <h2 class="section-gap">Proof of delivery</h2>
    <div class="detail-grid">
      <div class="card">
        <?php if ($proof === null): ?>
          <p>Proof of delivery has not been recorded yet.</p>
        <?php else: ?>
          <dl class="detail-list">
            <dt>Received by</dt>
            <dd><?= e($proof['received_by']) ?></dd>
            <dt>Recorded</dt>
            <dd><?= e(format_datetime($proof['recorded_at'])) ?></dd>
            <?php if ($isStaff && $proof['recorded_by_name'] !== null): ?>
              <dt>Recorded by</dt>
              <dd><?= e($proof['recorded_by_name']) ?></dd>
            <?php endif; ?>
            <?php if ($proof['note'] !== null && $proof['note'] !== ''): ?>
              <dt>Note</dt>
              <dd><?= e($proof['note']) ?></dd>
            <?php endif; ?>
          </dl>
          <p class="actions">
            <a class="btn btn-primary btn-small" href="<?= e(url('proof_download', ['id' => $id])) ?>">Download proof (PDF)</a>
            <?php if ($proof['photo'] !== null): ?>
              <a class="btn btn-outline btn-small" href="<?= e(url('proof_photo', ['id' => $id, 'download' => 1])) ?>">Download photo</a>
            <?php endif; ?>
          </p>
          <?php if ($proof['photo'] !== null): ?>
            <p>
              <a href="<?= e(url('proof_photo', ['id' => $id])) ?>" target="_blank" rel="noopener">
                <img src="<?= e(url('proof_photo', ['id' => $id])) ?>" alt="Photo taken at delivery"
                     style="max-width:100%;max-height:320px;border-radius:8px;border:1px solid #D5DEE9;">
              </a>
            </p>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <?php if ($isStaff): ?>
        <div class="card">
          <h3><?= $proof === null ? 'Record proof of delivery' : 'Update proof of delivery' ?></h3>
          <form method="post" action="<?= e(url('proof_save')) ?>" enctype="multipart/form-data">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">

            <?= form_field('received_by', 'Received by', 'text', ['received_by' => $proof['received_by'] ?? ''], [], [
                  'required' => true, 'minlength' => 2, 'maxlength' => 100,
                ], 'Name of the person who received the parcel.') ?>
            <?= form_field('note', 'Note (optional)', 'text', ['note' => $proof['note'] ?? ''], [], [
                  'maxlength' => 255,
                ], 'For example: left with reception.') ?>

            <div class="form-group">
              <label for="photo">Photo (optional)</label>
              <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
              <p class="hint">JPG, PNG or WebP, up to 2 MB. A new photo replaces the old one.</p>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">Save proof</button>
            </div>
          </form>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($isStaff): ?>
    <h2 class="section-gap">Staff actions</h2>
    <div class="detail-grid">

      <div class="card">
        <h3>Add status update</h3>
        <?php if ($shipment['status'] === 'Delivered'): ?>
          <p>This shipment is delivered, so no further updates can be added.</p>
        <?php else: ?>
          <form method="post" action="<?= e(url('staff_shipment_update')) ?>" data-validate novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">

            <div class="form-group">
              <label for="status">New status <span class="required-mark" aria-hidden="true">*</span></label>
              <select id="status" name="status" required data-label="Status">
                <option value="">Choose a status</option>
                <?php foreach (SHIPMENT_STATUSES as $s): ?>
                  <option value="<?= e($s) ?>"><?= e($s) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="field-error" id="status-error"></p>
            </div>

            <?= form_field('location', 'Location', 'text', [], [], [
                  'required' => true, 'minlength' => 2, 'maxlength' => 120,
                  'placeholder' => 'for example Muhanga hub',
                ], 'Where the shipment is now, for example Muhanga hub.') ?>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">Add update</button>
            </div>
          </form>
        <?php endif; ?>
      </div>

      <div class="card danger-zone">
        <h3>Manage shipment</h3>
        <p class="actions"><a class="btn btn-outline" href="<?= e(url('staff_shipment_edit', ['id' => $id])) ?>">Edit shipment</a></p>

        <h3 class="section-gap">Delete shipment</h3>
        <?php if (Auth::isAdmin()): ?>
          <p>As an administrator you can delete this shipment at any status. Its <?= $historyCount ?> tracking history entr<?= $historyCount === 1 ? 'y' : 'ies' ?> will be deleted too. This cannot be undone.</p>
          <form method="post" action="<?= e(url('admin_shipment_delete')) ?>"
                data-confirm="Delete this shipment and its whole history permanently?">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="form-group">
              <label for="confirm_text">Type the tracking number to confirm</label>
              <input type="text" id="confirm_text" name="confirm_text" autocomplete="off" required
                     placeholder="<?= e($shipment['tracking_no']) ?>">
            </div>
            <button type="submit" class="btn btn-danger">Delete shipment and history</button>
          </form>
        <?php elseif ($deleteReason !== null): ?>
          <p><?= e($deleteReason) ?></p>
          <button type="button" class="btn btn-danger" disabled>Delete shipment</button>
        <?php else: ?>
          <p>This shipment has no tracking history yet, so it can be removed if it was created by mistake. This cannot be undone.</p>
          <form method="post" action="<?= e(url('staff_shipment_delete')) ?>"
                data-confirm="Delete this shipment permanently?">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <button type="submit" class="btn btn-danger">Delete shipment</button>
          </form>
        <?php endif; ?>
      </div>

    </div>
  <?php endif; ?>
</section>