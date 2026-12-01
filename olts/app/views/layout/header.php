<?php

$currentPage = (isset($_GET['page']) && is_string($_GET['page'])) ? $_GET['page'] : 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'OLTS') ?> | OLTS</title>
  
  <meta name="description" content="OLTS: create shipments online and follow every step from pickup to delivery.">
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%23142B4D'/%3E%3Cpath d='M7 22 L14 12 L19 17 L25 9' fill='none' stroke='%23F5A623' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
  <link rel="stylesheet" href="assets/css/style.css?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/css/style.css') ?>">
  <script src="assets/js/app.js" defer></script>
  <script src="assets/js/confirm.js" defer></script>
   <script src="assets/js/password-toggle.js" defer></script>
   <script src="assets/js/password-strength.js" defer></script>
  <style>
    /* Account menu on the profile picture */
    .user-menu { position: relative; }
    .user-menu > summary { list-style: none; cursor: pointer; display: inline-flex; align-items: center; gap: .35rem; border-radius: 999px; }
    .user-menu > summary::-webkit-details-marker { display: none; }
    .user-menu > summary::after { content: ""; border: solid #C9D5E8; border-width: 0 2px 2px 0; padding: 3px; transform: rotate(45deg); margin: -3px 2px 0 2px; }
    .user-menu[open] > summary::after { transform: rotate(-135deg); margin-top: 3px; }
    .user-menu > summary:focus-visible { outline: 3px solid #F5A623; outline-offset: 3px; }
    .user-menu-panel { position: absolute; right: 0; top: calc(100% + .6rem); min-width: 250px; background: #fff; color: #142B4D; border: 1px solid #D5DEE9; border-radius: 12px; box-shadow: 0 10px 30px rgba(20, 43, 77, .25); padding: .5rem; z-index: 100; text-align: left; }
    .user-menu-who { margin: 0; padding: .75rem .75rem 1rem; border-bottom: 1px solid #E3E9F1; display: flex; flex-direction: column; align-items: center; gap: .15rem; text-align: center; }
    .user-menu-who .avatar { margin-bottom: .5rem; }
    .user-menu-who strong { font-size: 1.05rem; color: #142B4D; }
    .user-menu-who span { font-size: .85rem; color: #5B6779; text-transform: capitalize; }
    .user-menu-center { text-align: center; border: 2px solid #142B4D; margin-top: .75rem; }
    .user-menu-danger.user-menu-center { border-color: #F3C5C0; margin-top: .4rem; }
    .user-menu-hint { margin: .5rem 0 0; font-size: .8rem; color: #5B6779; text-align: center; }
    .site-nav .user-menu-panel a.user-menu-link { margin-top: .75rem; border-top: 1px solid #E3E9F1; border-radius: 0 0 8px 8px; padding-top: .8rem; text-align: center; }
    .user-menu-panel form { margin: 0; }
    .site-nav .user-menu-panel a, .user-menu-item { display: block; width: 100%; box-sizing: border-box; margin-top: .35rem; padding: .6rem .75rem; border: 0; border-radius: 8px; background: none; color: #142B4D; font: inherit; font-weight: 600; text-align: left; text-decoration: none; cursor: pointer; }
    .site-nav .user-menu-panel a:hover, .site-nav .user-menu-panel a:focus-visible, .user-menu-item:hover, .user-menu-panel input:focus-visible + .user-menu-item { background: #F2F5F9; }
    .user-menu-danger { color: #B42318; }
  </style>
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>

<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= e(url('home')) ?>">
      <svg class="brand-mark" width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
        <rect width="32" height="32" rx="7" fill="#F5A623"/>
        <path d="M7 22 L14 12 L19 17 L25 9" fill="none" stroke="#142B4D" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      <span>OLTS</span>
    </a>

    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
      <span class="visually-hidden">Menu</span>
      <span class="nav-toggle-bars" aria-hidden="true"></span>
    </button>

    <nav id="site-nav" class="site-nav" aria-label="Main navigation">
      <ul>
        <?php if (!Auth::check()): ?>
          <?= nav_link('home', 'Home', $currentPage) ?>
          <?= nav_link('login', 'Log in', $currentPage) ?>
          <li><a class="btn btn-primary btn-small" href="<?= e(url('register')) ?>">Register</a></li>
        <?php elseif (Auth::isStaff()): ?>
          <?= nav_link('staff_dashboard', 'Dashboard', $currentPage) ?>
          <?= nav_link('staff_clients', 'Clients', $currentPage) ?>
          <?php $onDeliveries = ($currentPage === 'staff_shipments' && ($_GET['status'] ?? '') === 'Delivered'); ?>
          <li><a href="<?= e(url('staff_shipments')) ?>"<?= ($currentPage === 'staff_shipments' && !$onDeliveries) ? ' aria-current="page"' : '' ?>>Shipments</a></li>
          <li><a href="<?= e(url('staff_shipments', ['status' => 'Delivered'])) ?>"<?= $onDeliveries ? ' aria-current="page"' : '' ?>>Deliveries</a></li>
          <?php if (Auth::isAdmin()): ?>
            <?= nav_link('admin_users', 'Accounts', $currentPage) ?>
          <?php endif; ?>
        <?php else: ?>
          <?= nav_link('client_dashboard', 'My shipments', $currentPage) ?>
          <?= nav_link('shipment_new', 'New shipment', $currentPage) ?>
          <?= nav_link('track', 'Track', $currentPage) ?>
        <?php endif; ?>

        <?php if (Auth::check()): ?>
          <li class="nav-user">
                        <details class="user-menu">
              <summary aria-label="Account menu">
                <?= avatar_html(Auth::avatar(), Auth::username(), 'sm') ?>
              </summary>
              <div class="user-menu-panel">
                <div class="user-menu-who">
                  <?= avatar_html(Auth::avatar(), Auth::username(), 'lg') ?>
                  <strong><?= e(Auth::username()) ?></strong>
                  <span><?= e((string) Auth::role()) ?></span>
                </div>

                <!-- Picture section: pick a file and it uploads straight away -->
                <form method="post" action="<?= e(url('profile_picture_upload')) ?>" enctype="multipart/form-data">
                  <?= Csrf::field() ?>
                  <input type="file" id="menu_picture" name="picture" class="visually-hidden"
                         accept="image/jpeg,image/png,image/webp" onchange="this.form.submit()">
                  <label for="menu_picture" class="user-menu-item user-menu-center"><?= Auth::avatar() === null ? 'Add picture' : 'Change picture' ?></label>
                </form>
                <p class="user-menu-hint">JPG, PNG or WebP, up to 2 MB.</p>
                <?php if (Auth::avatar() !== null): ?>
                  <form method="post" action="<?= e(url('profile_picture_remove')) ?>">
                    <?= Csrf::field() ?>
                    <button type="submit" class="user-menu-item user-menu-danger user-menu-center" data-confirm="Remove your profile picture?">Remove picture</button>
                  </form>
                <?php endif; ?>

                <a class="user-menu-link" href="<?= e(url(Auth::isStaff() ? 'account_profile' : 'client_profile')) ?>"><?= Auth::isStaff() ? 'My account' : 'My profile' ?></a>
              </div>
            </details>
            <!-- Logout changes state, so it is a POST form with a CSRF token -->
            <form method="post" action="<?= e(url('logout')) ?>">
              <?= Csrf::field() ?>
              <button type="submit" class="btn btn-outline btn-small">Log out</button>
            </form>
          </li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
<script>
  // Close the account menu when the person clicks elsewhere or presses Escape.
  document.addEventListener('click', function (e) {
    document.querySelectorAll('.user-menu[open]').forEach(function (d) { if (!d.contains(e.target)) { d.removeAttribute('open'); } });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { document.querySelectorAll('.user-menu[open]').forEach(function (d) { d.removeAttribute('open'); }); }
  });
</script>
</header>

<main id="main" class="site-main">
  <div class="container">
    <?= Flash::render() ?>
  </div>