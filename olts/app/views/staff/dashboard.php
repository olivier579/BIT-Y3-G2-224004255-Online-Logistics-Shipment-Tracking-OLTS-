<?php
// Expects $clientTotal, $stats, $recent, $exceptions.
?>
<section class="container">
  <div class="page-head">
    <h1>Staff dashboard</h1>
    <div class="actions">
      <a class="btn btn-outline" href="<?= e(url('staff_client_new')) ?>">New client</a>
      <a class="btn btn-primary" href="<?= e(url('staff_shipment_new')) ?>">New shipment</a>
    </div>
  </div>

  <ul class="stats stats-5">
    <li class="stat"><span class="stat-number"><?= (int) $clientTotal ?></span><span class="stat-label">Clients</span></li>
    <li class="stat"><span class="stat-number"><?= (int) $stats['total'] ?></span><span class="stat-label">Total shipments</span></li>
    <li class="stat"><span class="stat-number"><?= (int) $stats['in_progress'] ?></span><span class="stat-label">In progress</span></li>
    <li class="stat"><span class="stat-number"><?= (int) $stats['delivered'] ?></span><span class="stat-label">Delivered</span></li>
    <li class="stat"><span class="stat-number"><?= (int) $stats['exceptions'] ?></span><span class="stat-label">Exceptions</span></li>
  </ul>

  <?php $searchHint = 'Tracking number, place or company'; require BASE_PATH . '/app/views/partials/live_search.php'; ?>

  <h2 class="section-gap">Needs attention</h2>
  <?php if (!$exceptions): ?>
    <div class="empty-state"><p>No shipments are flagged as Exception. Good news.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <caption class="visually-hidden">Shipments with an Exception status</caption>
        <thead>
          <tr><th scope="col">Tracking number</th><th scope="col">Client</th><th scope="col">Route</th><th scope="col">Status</th></tr>
        </thead>
        <tbody>
          <?php foreach ($exceptions as $s): ?>
            <tr>
              <td class="mono"><a href="<?= e(url('shipment_show', ['id' => $s['shipment_id']])) ?>"><?= e($s['tracking_no']) ?></a></td>
              <td><?= e($s['company_name']) ?></td>
              <td><?= e($s['origin']) ?> &rarr; <?= e($s['destination']) ?></td>
              <td><span class="badge <?= e(status_class($s['status'])) ?>"><?= e($s['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <h2 class="section-gap">Latest shipments</h2>
  <?php if (!$recent): ?>
    <div class="empty-state">
      <p>No shipments yet.</p>
      <p class="actions"><a class="btn btn-primary" href="<?= e(url('staff_shipment_new')) ?>">Create a shipment</a></p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <caption class="visually-hidden">The five newest shipments</caption>
        <thead>
          <tr><th scope="col">Tracking number</th><th scope="col">Client</th><th scope="col">Route</th><th scope="col">Status</th><th scope="col">Created</th></tr>
        </thead>
        <tbody>
          <?php foreach ($recent as $s): ?>
            <tr>
              <td class="mono"><a href="<?= e(url('shipment_show', ['id' => $s['shipment_id']])) ?>"><?= e($s['tracking_no']) ?></a></td>
              <td><?= e($s['company_name']) ?></td>
              <td><?= e($s['origin']) ?> &rarr; <?= e($s['destination']) ?></td>
              <td><span class="badge <?= e(status_class($s['status'])) ?>"><?= e($s['status']) ?></span></td>
              <td><?= e(format_datetime($s['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="actions"><a class="btn btn-outline" href="<?= e(url('staff_shipments')) ?>">See all shipments</a></p>
  <?php endif; ?>
</section>