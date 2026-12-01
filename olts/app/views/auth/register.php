<?php // Expects $errors (array) and $old (array). ?>
<section class="container">
  <div class="card form-card">
    <h1>Create your account</h1>
    <p class="hint">Fields marked <span class="required-mark">*</span> are required.</p>

    <form method="post" action="<?= e(url('register')) ?>" data-validate novalidate>
      <?= Csrf::field() ?>

      <fieldset>
        <legend>Account details</legend>
        <?= form_field('username', 'Username', 'text', $old, $errors, [
              'required' => true, 'minlength' => 3, 'maxlength' => 50,
              'pattern' => '[A-Za-z0-9_]+', 'autocomplete' => 'username',
              'placeholder' => 'for example amani_trading',
              'data-message' => 'Use only letters, numbers and underscores.',
            ], 'Letters, numbers and underscores, 3 to 50 characters.') ?>
        <?= form_field('email', 'Email', 'email', $old, $errors, [
              'required' => true, 'maxlength' => 120, 'autocomplete' => 'email', 'placeholder' => 'you@company.com',
            ]) ?>
        <?= form_field('password', 'Password', 'password', $old, $errors, [
              'required' => true, 'minlength' => 8, 'maxlength' => 72, 'autocomplete' => 'new-password',
              'placeholder' => 'Create a strong password',
              'pattern' => '(?=.*[A-Za-z])(?=.*[0-9])(?=.*[^A-Za-z0-9 ]).{8,72}',
              'data-message' => 'Use letters, numbers and a symbol such as ! @ # $ %.',
            ]) ?>
        <ul class="strength-list" data-strength-for="password"></ul>
        <?= form_field('password_confirm', 'Confirm password', 'password', $old, $errors, [
              'required' => true, 'autocomplete' => 'new-password', 'placeholder' => 'Type the same password again',
            ]) ?>
      </fieldset>

      <fieldset>
        <legend>Company details</legend>
        <?= form_field('company_name', 'Company name', 'text', $old, $errors, [
              'required' => true, 'maxlength' => 120, 'autocomplete' => 'organization', 'placeholder' => 'Your company name',
            ]) ?>
        <?= form_field('contact_name', 'Contact person', 'text', $old, $errors, [
              'required' => true, 'maxlength' => 100, 'autocomplete' => 'name', 'placeholder' => 'Full name',
            ]) ?>
        <?= form_field('phone', 'Phone', 'tel', $old, $errors, [
              'required' => true, 'minlength' => 7, 'maxlength' => 20, 'autocomplete' => 'tel',
              'placeholder' => '+250 788 123 456',
            ]) ?>
      </fieldset>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Create account</button>
      </div>
    </form>

    <p class="form-switch">Already registered? <a href="<?= e(url('login')) ?>">Log in</a></p>
  </div>
</section>