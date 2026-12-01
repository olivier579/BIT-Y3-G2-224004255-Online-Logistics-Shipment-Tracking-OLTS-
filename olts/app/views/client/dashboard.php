<?php
?>
<section class="container">
  <div class="page-head">
    <div>
      <h1>My shipments</h1>
      <p class="hint"><?= e($client['company_name']) ?></p>
    </div>
    <div class="actions">
      <a class="btn btn-outline" href="<?= e(url('track')) ?>">Track by number</a>
      <a class="btn btn-primary" href="<?= e(url('shipment_new')) ?>">New shipment</a>
    </div>
  </div>

  <ul class="stats">
    <li class="stat"><span class="stat-number"><?= (int) $stats['total'] ?></span><span class="stat-label">Total shipments</span></li>
    <li class="stat"><span class="stat-number"><?= (int) $stats['in_progress'] ?></span><span class="stat-label">In progress</span></li>
    <li class="stat"><span class="stat-number"><?= (int) $stats['delivered'] ?></span><span class="stat-label">Delivered</span></li>
    <li class="stat"><span class="stat-number"><?= (int) $stats['exceptions'] ?></span><span class="stat-label">Exceptions</span></li>
  </ul>

  <?php if ($total === 0): ?>
    <div class="empty-state">
      <h2>No shipments yet</h2>
      <p>Create your first shipment and you will get a tracking number right away.</p>
      <p class="actions"><a class="btn btn-primary" href="<?= e(url('shipment_new')) ?>">Create a shipment</a></p>
    </div>
  <?php else: ?>
    <?php $searchHint = 'Tracking number, origin or destination'; require BASE_PATH . '/app/views/partials/live_search.php'; ?>

    <h2 class="section-gap">All my shipments</h2>
    <div class="table-wrap">
      <table>
        <caption class="visually-hidden">Your shipments, newest first</caption>
        <thead>
          <tr>
            <th scope="col">Tracking number</th>
            <th scope="col">Route</th>
            <th scope="col">Status</th>
            <th scope="col">Created</th>
            <th scope="col">Proof of delivery</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($shipments as $s): ?>
            <tr>
              <td class="mono">
                <a href="<?= e(url('shipment_show', ['id' => $s['shipment_id']])) ?>"><?= e($s['tracking_no']) ?></a>
              </td>
              <td><?= e($s['origin']) ?> &rarr; <?= e($s['destination']) ?></td>
              <td><span class="badge <?= e(status_class($s['status'])) ?>"><?= e($s['status']) ?></span></td>
              <td><?= e(format_datetime($s['created_at'])) ?></td>
              <td>
                <?php if ($s['status'] === 'Delivered' && (int) $s['has_proof'] === 1): ?>
                  <a class="btn btn-primary btn-small" href="<?= e(url('proof_download', ['id' => $s['shipment_id']])) ?>">Download PDF</a>
                <?php elseif ($s['status'] === 'Delivered'): ?>
                  <span class="hint">Not available yet</span>
                <?php else: ?>
                  &ndash;
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= pagination_html('client_dashboard', [], $current, $pages) ?>
  <?php endif; ?>
</section>