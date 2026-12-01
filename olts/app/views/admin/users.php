<?php
// Expects $accounts, $adminCount, $maxAdmins, $errors, $old, $meId.
$roleError = (string) ($errors['role'] ?? '');
$chosen    = (string) ($old['role'] ?? 'staff');
?>
<section class="container">
  <div class="page-head">
    <div>
      <h1>Team accounts</h1>
      <p class="hint">Administrators: <?= (int) $adminCount ?> of <?= (int) $maxAdmins ?> allowed</p>
    </div>
  </div>

  <div class="table-wrap">
    <table>
      <caption class="visually-hidden">Staff and administrator accounts</caption>
      <thead>
        <tr>
          <th scope="col">Username</th>
          <th scope="col">Email</th>
          <th scope="col">Role</th>
          <th scope="col">Created</th>
          <th scope="col">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($accounts as $a): ?>
          <?php $isMe = (int) $a['user_id'] === $meId; ?>
          <tr>
            <td><?= e($a['username']) ?><?= $isMe ? ' (you)' : '' ?></td>
            <td><?= e($a['email']) ?></td>
            <td><span class="badge badge-<?= e($a['role']) ?>"><?= $a['role'] === 'admin' ? 'Administrator' : 'Staff' ?></span></td>
            <td><?= e(format_datetime($a['created_at'])) ?></td>
            <td>
              <?php if ($isMe): ?>
                <span class="hint">Your own account</span>
              <?php else: ?>
                <div class="row-actions">
                  <form method="post" action="<?= e(url('admin_user_role')) ?>" class="role-form">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= (int) $a['user_id'] ?>">
                    <label class="visually-hidden" for="role-<?= (int) $a['user_id'] ?>">Role of <?= e($a['username']) ?></label>
                    <select id="role-<?= (int) $a['user_id'] ?>" name="role">
                      <option value="staff" <?= $a['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                      <option value="admin" <?= $a['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                    </select>
                    <button type="submit" class="btn btn-outline btn-small">Save</button>
                  </form>
                  <form method="post" action="<?= e(url('admin_user_delete')) ?>" class="inline-form"
                        data-confirm="Delete the account <?= e($a['username']) ?>?">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= (int) $a['user_id'] ?>">
                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                  </form>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card form-card">
    <h2>Add a team account</h2>
    <p class="hint">Fields marked <span class="required-mark">*</span> are required.</p>

    <form method="post" action="<?= e(url('admin_user_create')) ?>" data-validate novalidate>
      <?= Csrf::field() ?>
      <?= form_field('username', 'Username', 'text', $old, $errors, [
            'required' => true, 'minlength' => 3, 'maxlength' => 50, 'pattern' => '[A-Za-z0-9_]+',
            'placeholder' => 'for example field_staff2',
            'data-message' => 'Use only letters, numbers and underscores.',
          ]) ?>
      <?= form_field('email', 'Email', 'email', $old, $errors, [
            'required' => true, 'maxlength' => 120, 'placeholder' => 'name@company.com',
          ]) ?>

      <div class="form-group">
        <label for="role">Role <span class="required-mark" aria-hidden="true">*</span></label>
        <select id="role" name="role" required data-label="Role">
          <option value="staff" <?= $chosen === 'staff' ? 'selected' : '' ?>>Staff</option>
          <option value="admin" <?= $chosen === 'admin' ? 'selected' : '' ?>>Administrator</option>
        </select>
        <p class="field-error" id="role-error"><?= e($roleError) ?></p>
      </div>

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

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Create account</button>
      </div>
    </form>
  </div>
</section>