<?php // Expects $user and $username. For staff and administrators. ?>
<section class="container">
  <div class="card form-card">
    <h1>My account</h1>
    <div class="form-group">
      <label for="acc_username">Username</label>
      <input type="text" id="acc_username" value="<?= e($user['username']) ?>" disabled>
    </div>
    <div class="form-group">
      <label for="acc_email">Email</label>
      <input type="text" id="acc_email" value="<?= e($user['email']) ?>" disabled>
    </div>
    <div class="form-group">
      <label for="acc_role">Role</label>
      <input type="text" id="acc_role" value="<?= e(ucfirst($user['role'])) ?>" disabled>
    </div>
  </div>

</section>
