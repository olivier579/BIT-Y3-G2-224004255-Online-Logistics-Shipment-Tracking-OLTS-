<?php // Expects $token (string), $errors (array), $old (array). ?>
<section class="container">
  <div class="card form-card">
    <h1>Choose a new password</h1>
    <p class="hint">Fields marked <span class="required-mark">*</span> are required.</p>

    <form method="post" action="<?= e(url('reset_password')) ?>" data-validate novalidate>
      <?= Csrf::field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">

      <?= form_field('password', 'New password', 'password', $old, $errors, [
            'required' => true, 'minlength' => 8, 'maxlength' => 72, 'autocomplete' => 'new-password',
            'placeholder' => 'Create a strong password',
            'pattern' => '(?=.*[A-Za-z])(?=.*[0-9])(?=.*[^A-Za-z0-9 ]).{8,72}',
            'data-message' => 'Use letters, numbers and a symbol such as ! @ # $ %.',
          ]) ?>
      <ul class="strength-list" data-strength-for="password"></ul>

      <?= form_field('password_confirm', 'Confirm new password', 'password', $old, $errors, [
            'required' => true, 'autocomplete' => 'new-password', 'placeholder' => 'Type the same password again',
          ]) ?>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save new password</button>
      </div>
    </form>
  </div>
</section>