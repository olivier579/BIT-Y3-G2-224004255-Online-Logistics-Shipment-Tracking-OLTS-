<section class="container narrow">
  <div class="empty-state">
    <h1>This link is not valid</h1>
    <p>The reset link has expired, was already used, or is incomplete. Reset links work once and expire after 30 minutes.</p>
    <p class="actions">
      <a class="btn btn-primary" href="<?= e(url('forgot_password')) ?>">Ask for a new link</a>
      <a class="btn btn-outline" href="<?= e(url('login')) ?>">Back to log in</a>
    </p>
  </div>
</section>