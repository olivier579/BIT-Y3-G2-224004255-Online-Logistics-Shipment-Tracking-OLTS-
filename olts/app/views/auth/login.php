<?php // Expects $errors (array), $old (array), $formError (string). ?>
<section class="container">
  <div class="card form-card">
    <h1>Log in</h1>
    <p class="hint">Use the email and password you registered with.</p>

    <?php if ($formError !== ''): ?>
      <div class="flash flash-error" role="alert"><?= e($formError) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login')) ?>" data-validate novalidate>
      <?= Csrf::field() ?>
      <?= form_field('email', 'Email', 'email', $old, $errors, [
            'required' => true, 'maxlength' => 120, 'autocomplete' => 'email',
            'placeholder' => 'you@company.com',
          ]) ?>
      <?= form_field('password', 'Password', 'password', $old, $errors, [
            'required' => true, 'autocomplete' => 'current-password',
            'placeholder' => 'Enter your password',
          ]) ?>

      <p class="field-link"><a href="<?= e(url('forgot_password')) ?>">Forgot your password?</a></p>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Log in</button>
      </div>
    </form>

    <p class="form-switch">New here? <a href="<?= e(url('register')) ?>">Create an account</a></p>
  </div>
</section>