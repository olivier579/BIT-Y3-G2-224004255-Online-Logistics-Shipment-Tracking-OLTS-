<?php // Expects $errors (array), $old (array), $devLink (string|null). ?>
<section class="container">
  <div class="card form-card">
    <h1>Forgot your password?</h1>
    <p>Enter the email you registered with. We will create a link that lets you choose a new password. The link works once and expires after 30 minutes.</p>

    <?php if ($devLink !== null): ?>
      <div class="dev-note" role="status">
        <strong>Development mode:</strong> this computer cannot send email, so the link is shown here instead.
        <p><a class="btn btn-primary btn-small" href="<?= e($devLink) ?>">Open the reset link</a></p>
        <p class="hint">Set <code>show_reset_link</code> to <code>false</code> in <code>config/config.php</code> when email sending is configured.</p>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('forgot_password')) ?>" data-validate novalidate>
      <?= Csrf::field() ?>
      <?= form_field('email', 'Email', 'email', $old, $errors, [
            'required' => true, 'maxlength' => 120, 'autocomplete' => 'email',
            'placeholder' => 'you@company.com',
          ]) ?>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Send reset link</button>
        <a class="btn btn-outline" href="<?= e(url('login')) ?>">Back to log in</a>
      </div>
    </form>
  </div>
</section>