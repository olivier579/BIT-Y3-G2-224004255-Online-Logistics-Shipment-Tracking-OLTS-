<?php // Expects $errors (array) and $old (array). ?>
<section class="container">
  <div class="card form-card">
    <h1>New shipment</h1>
    <p class="hint">Fields marked <span class="required-mark">*</span> are required. A tracking number is created for you.</p>

    <form method="post" action="<?= e(url('shipment_new')) ?>" data-validate novalidate>
      <?= Csrf::field() ?>
      <?= form_field('origin', 'Origin', 'text', $old, $errors, [
            'required' => true, 'minlength' => 2, 'maxlength' => 120,
          ], 'Where the parcel is collected, for example Kigali.') ?>
      <?= form_field('destination', 'Destination', 'text', $old, $errors, [
            'required' => true, 'minlength' => 2, 'maxlength' => 120,
          ], 'Where it must be delivered, for example Musanze.') ?>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Create shipment</button>
        <a class="btn btn-outline" href="<?= e(url('client_dashboard')) ?>">Cancel</a>
      </div>
    </form>
  </div>
</section>