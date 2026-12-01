<?php // Expects $username, $old, $errors, $pwErrors. ?>
<section class="container">
  <div class="card form-card">
    <h1>My profile</h1>
    <p class="hint">Fields marked <span class="required-mark">*</span> are required.</p>

    <div class="form-group">
      <label for="username_view">Username</label>
      <input type="text" id="username_view" value="<?= e($username) ?>" disabled>
      <p class="hint">Your username cannot be changed.</p>
    </div>

    <form method="post" action="<?= e(url('client_profile')) ?>" data-validate novalidate>
      <?= Csrf::field() ?>

      <?= form_field('company_name', 'Company name', 'text', $old, $errors, ['required' => true, 'minlength' => 2, 'maxlength' => 120]) ?>
      <?= form_field('contact_name', 'Contact name', 'text', $old, $errors, ['required' => true, 'minlength' => 2, 'maxlength' => 100]) ?>
      <?= form_field('phone', 'Phone', 'tel', $old, $errors, ['required' => true, 'maxlength' => 20], 'Digits, spaces, + ( ) or -. 7 to 20 characters.') ?>
      <?= form_field('email', 'Email', 'email', $old, $errors, ['required' => true, 'minlength' => 3, 'maxlength' => 120], 'This is also your login email.') ?>
      <?= form_field('current_password', 'Current password', 'password', $old, $errors, ['autocomplete' => 'current-password'], 'Only needed if you change your email.') ?>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save changes</button>
        <a class="btn btn-outline" href="<?= e(url('client_dashboard')) ?>">Cancel</a>
      </div>
    </form>
  </div>

  <div class="card form-card">
    <h2>Change password</h2>
    <form method="post" action="<?= e(url('client_password')) ?>" data-validate novalidate>
      <?= Csrf::field() ?>

      <?= form_field('old_password', 'Current password', 'password', [], $pwErrors, ['required' => true, 'autocomplete' => 'current-password']) ?>
      <?= form_field('new_password', 'New password', 'password', [], $pwErrors, ['required' => true, 'minlength' => 8, 'maxlength' => 72, 'autocomplete' => 'new-password'], 'At least 8 characters with letters, numbers and symbols.') ?>
      <?= form_field('new_password_confirm', 'Confirm new password', 'password', [], $pwErrors, ['required' => true, 'autocomplete' => 'new-password']) ?>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Change password</button>
      </div>
    </form>
  </div>
</section>
