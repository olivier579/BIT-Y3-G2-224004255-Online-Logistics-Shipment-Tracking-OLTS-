<?php
// Expects $heading, $action, $cancel, $button, $errors (array), $old (array).
// Used for both "New client" and "Edit client".
?>
<section class="container">
  <div class="card form-card">
    <h1><?= e($heading) ?></h1>
    <p class="hint">Fields marked <span class="required-mark">*</span> are required.</p>

    <form method="post" action="<?= e($action) ?>" data-validate novalidate>
      <?= Csrf::field() ?>

      <?= form_field('company_name', 'Company name', 'text', $old, $errors, ['required' => true, 'minlength' => 2, 'maxlength' => 120]) ?>
      <?= form_field('contact_name', 'Contact name', 'text', $old, $errors, ['required' => true, 'minlength' => 2, 'maxlength' => 100]) ?>
      <?= form_field('phone', 'Phone', 'tel', $old, $errors, ['required' => true, 'maxlength' => 20], 'Digits, spaces, + ( ) or -. 7 to 20 characters.') ?>
      <?= form_field('email', 'Email', 'email', $old, $errors, ['required' => true, 'minlength' => 3, 'maxlength' => 120]) ?>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e($button) ?></button>
        <a class="btn btn-outline" href="<?= e($cancel) ?>">Cancel</a>
      </div>
    </form>
  </div>
</section>
