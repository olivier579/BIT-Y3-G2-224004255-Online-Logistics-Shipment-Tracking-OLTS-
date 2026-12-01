<?php // Expects $code (int) and $message (string). ?>
<section class="container narrow">
  <div class="empty-state">
    <p class="error-code"><?= (int) $code ?></p>
    <h1><?= e($title ?? 'Error') ?></h1>
    <p><?= e($message) ?></p>
    <p class="actions">
      <a class="btn btn-primary" href="<?= e(url(Auth::check() ? Auth::dashboardPage() : 'home')) ?>">
        <?= Auth::check() ? 'Go to my dashboard' : 'Back to home' ?>
      </a>
    </p>
  </div>
</section>