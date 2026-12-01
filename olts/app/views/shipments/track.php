<?php // Expects $value (string, the number typed) and $error (string). ?>
<section class="container">
  <div class="card form-card">
    <h1>Track a shipment</h1>
    <p class="hint">Enter the tracking number you received when the shipment was created.</p>

    <form method="get" action="index.php" data-validate novalidate>
      <input type="hidden" name="page" value="track">
      <?= form_field('tracking_no', 'Tracking number', 'search', ['tracking_no' => $value], ['tracking_no' => $error], [
            'required' => true, 'maxlength' => 25, 'autocomplete' => 'off',
            'pattern' => 'OLTS-[0-9]{8}-[A-Za-z0-9]{6}',
            'data-message' => 'Use the format OLTS-20261112-ABC123.',
          ], 'Example: OLTS-20261112-D4E5F6') ?>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Track</button>
      </div>
    </form>
  </div>
</section>