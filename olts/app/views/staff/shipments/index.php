<?php // Expects $shipments, $q, $status, $total, $current, $pages. ?>
<section class="container">
  <div class="page-head">
    <h1>Shipments</h1>
    <a class="btn btn-primary" href="<?= e(url('staff_shipment_new')) ?>">New shipment</a>
  </div>

  <form class="search-form" method="get" action="index.php" role="search">
    <input type="hidden" name="page" value="staff_shipments">
    <div class="form-group">
      <label for="q">Search shipments</label>
      <input type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Tracking number, place or company">
    </div>
    <div class="form-group">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="">All statuses</option>
        <?php foreach (SHIPMENT_STATUSES as $s): ?>
          <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Filter</button>
    <?php if ($q !== '' || $status !== ''): ?>
      <a class="btn btn-outline" href="<?= e(url('staff_shipments')) ?>">Clear</a>
    <?php endif; ?>
  </form>

  <?php if ($total === 0 && ($q !== '' || $status !== '')): ?>
    <div class="empty-state">
      <h2>No shipments match your search</h2>
      <p>Try a shorter word or choose &ldquo;All statuses&rdquo;.</p>
    </div>
  <?php elseif ($total === 0): ?>
    <div class="empty-state">
      <h2>No shipments yet</h2>
      <p>Shipments appear here when clients create them, or when you add one yourself.</p>
      <p class="actions"><a class="btn btn-primary" href="<?= e(url('staff_shipment_new')) ?>">Create a shipment</a></p>
    </div>
  <?php else: ?>
    <?php
      $keep = [];
      if ($q !== '')      { $keep['q'] = $q; }
      if ($status !== '') { $keep['status'] = $status; }
    ?>
    <p class="hint"><?= (int) $total ?> shipment<?= $total === 1 ? '' : 's' ?> found
      &middot; <a href="<?= e(url('staff_shipment_export', $keep)) ?>">Download as CSV</a></p>
    <div class="table-wrap">
      <table>
        <caption class="visually-hidden">All shipments, newest first</caption>
        <thead>
          <tr>
            <th scope="col">Tracking number</th>
            <th scope="col">Client</th>
            <th scope="col">Route</th>
            <th scope="col">Status</th>
            <th scope="col">Created</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($shipments as $s): ?>
            <tr>
              <td class="mono"><a href="<?= e(url('shipment_show', ['id' => $s['shipment_id']])) ?>"><?= e($s['tracking_no']) ?></a></td>
              <td><?= e($s['company_name']) ?></td>
              <td><?= e($s['origin']) ?> &rarr; <?= e($s['destination']) ?></td>
              <td><span class="badge <?= e(status_class($s['status'])) ?>"><?= e($s['status']) ?></span></td>
              <td><?= e(format_datetime($s['created_at'])) ?></td>
              <td>
                <div class="row-actions">
                  <a class="btn btn-outline btn-small" href="<?= e(url('shipment_show', ['id' => $s['shipment_id']])) ?>">Open</a>
                  <a class="btn btn-outline btn-small" href="<?= e(url('staff_shipment_edit', ['id' => $s['shipment_id']])) ?>">Edit</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= pagination_html('staff_shipments', $keep, $current, $pages) ?>
  <?php endif; ?>
</section>