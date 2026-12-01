<?php
// Expects $heading, $action, $cancel, $button, $clients, $errors (array), $old (array).
$clientError = (string) ($errors['client_id'] ?? '');
?>
<section class="container">
  <div class="card form-card">
    <h1><?= e($heading) ?></h1>
    <p class="hint">Fields marked <span class="required-mark">*</span> are required.</p>

    <form method="post" action="<?= e($action) ?>" data-validate novalidate>
      <?= Csrf::field() ?>

      <div class="form-group">
        <label for="client_id">Client <span class="required-mark" aria-hidden="true">*</span></label>
        <select id="client_id" name="client_id" required data-label="Client"
                <?= $clientError !== '' ? 'aria-invalid="true" aria-describedby="client_id-error"' : '' ?>>
          <option value="">Choose a client</option>
          <?php foreach ($clients as $c): ?>
            <option value="<?= (int) $c['client_id'] ?>"
              <?= (string) ($old['client_id'] ?? '') === (string) $c['client_id'] ? 'selected' : '' ?>>
              <?= e($c['company_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <p class="field-error" id="client_id-error"><?= e($clientError) ?></p>
      </div>

      <?= form_field('origin', 'Origin', 'text', $old, $errors, ['required' => true, 'minlength' => 2, 'maxlength' => 120]) ?>
      <?= form_field('destination', 'Destination', 'text', $old, $errors, ['required' => true, 'minlength' => 2, 'maxlength' => 120]) ?>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e($button) ?></button>
        <a class="btn btn-outline" href="<?= e($cancel) ?>">Cancel</a>
      </div>
    </form>
  </div>
</section>