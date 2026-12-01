<?php // Expects $clients, $q, $total, $current, $pages. ?>
<section class="container">
  <div class="page-head">
    <h1>Clients</h1>
    <a class="btn btn-primary" href="<?= e(url('staff_client_new')) ?>">New client</a>
  </div>

  <form class="search-form" method="get" action="index.php" role="search">
    <input type="hidden" name="page" value="staff_clients">
    <div class="form-group">
      <label for="q">Search clients</label>
      <input type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Company, contact or email">
    </div>
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($q !== ''): ?>
      <a class="btn btn-outline" href="<?= e(url('staff_clients')) ?>">Clear</a>
    <?php endif; ?>
  </form>

  <?php if ($total === 0 && $q !== ''): ?>
    <div class="empty-state">
      <h2>No clients match your search</h2>
      <p>Nothing was found for &ldquo;<?= e($q) ?>&rdquo;. Check the spelling or try a shorter word.</p>
    </div>
  <?php elseif ($total === 0): ?>
    <div class="empty-state">
      <h2>No clients yet</h2>
      <p>Clients appear here when they register, or when you add them yourself.</p>
      <p class="actions"><a class="btn btn-primary" href="<?= e(url('staff_client_new')) ?>">Add the first client</a></p>
    </div>
  <?php else: ?>
    <p class="hint"><?= (int) $total ?> client<?= $total === 1 ? '' : 's' ?> found</p>
    <div class="table-wrap">
      <table>
        <caption class="visually-hidden">Client records</caption>
        <thead>
          <tr>
            <th scope="col">Company</th>
            <th scope="col">Contact</th>
            <th scope="col">Phone</th>
            <th scope="col">Email</th>
            <th scope="col">Shipments</th>
            <th scope="col">Login</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($clients as $c): ?>
            <tr>
              <td><a href="<?= e(url('staff_client_show', ['id' => $c['client_id']])) ?>"><?= e($c['company_name']) ?></a></td>
              <td><?= e($c['contact_name']) ?></td>
              <td><?= e($c['phone']) ?></td>
              <td><?= e($c['email']) ?></td>
              <td><?= (int) $c['shipment_count'] ?></td>
              <td>
                <?php if ((int) $c['has_login'] === 1): ?>
                  <span class="badge badge-yes">Yes</span>
                <?php else: ?>
                  <span class="badge badge-no">No</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="row-actions">
                  <a class="btn btn-outline btn-small" href="<?= e(url('staff_client_show', ['id' => $c['client_id']])) ?>">View</a>
                  <a class="btn btn-outline btn-small" href="<?= e(url('staff_client_edit', ['id' => $c['client_id']])) ?>">Edit</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= pagination_html('staff_clients', $q !== '' ? ['q' => $q] : [], $current, $pages) ?>
  <?php endif; ?>
</section>