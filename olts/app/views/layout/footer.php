<?php
// Shared page footer.
// EDIT THESE VALUES: put your real contact details and social media addresses here.
$contact = [
    'email'     => 'nziturimanaolivier111@gmail.com',
    'phone'     => '+250 791185736',
    'address'   => 'Kigali, Rwanda',
    'whatsapp'  => 'https://wa.me/250791185736',        // wa.me/ + phone number, digits only
    'facebook'  => 'https://www.facebook.com/Racine og',
    'linkedin'  => 'https://www.linkedin.com/Nziturimana Olivier',
    'instagram' => 'https://www.instagram.com/',
];

// Quick links depend on who is logged in
if (!Auth::check()) {
    $quickLinks = ['home' => 'Home', 'login' => 'Log in', 'register' => 'Create an account'];
} elseif (Auth::isStaff())     $quickLinks = ['staff_dashboard' => 'Dashboard', 'staff_clients' => 'Clients', 'staff_shipments' => 'Shipments', 'track' => 'Track a shipment'];
    if (Auth::isAdmin()) {
        $quickLinks['admin_users'] = 'Team accounts';
    } else {
    $quickLinks = ['client_dashboard' => 'My shipments', 'shipment_new' => 'New shipment', 'track' => 'Track a shipment'];
}

// Social buttons: label, address and the icon drawing (outline style, 24x24)
$social = [
    ['WhatsApp', $contact['whatsapp'],
        '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>'],
    ['Facebook', $contact['facebook'],
        '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>'],
    ['LinkedIn', $contact['linkedin'],
        '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>'],
    ['Instagram', $contact['instagram'],
        '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>'],
    ['Email', 'mailto:' . $contact['email'],
        '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>'],
];
?>
</main>

<footer class="site-footer">
  <div class="container footer-grid">

    <section class="footer-brand" aria-label="About OLTS">
      <a class="brand" href="<?= e(url('home')) ?>">
        <svg class="brand-mark" width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
          <rect width="32" height="32" rx="7" fill="#F5A623"/>
          <path d="M7 22 L14 12 L19 17 L25 9" fill="none" stroke="#142B4D" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span>OLTS</span>
      </a>
      <p>Create shipments, share one tracking number and follow every step from pickup to delivery.</p>
    </section>

    <nav class="footer-col" aria-label="Quick links">
      <h2 class="footer-title">Quick links</h2>
      <ul class="footer-links">
        <?php foreach ($quickLinks as $page => $label): ?>
          <li><a href="<?= e(url($page)) ?>"><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>

       <section class="footer-col" id="footer-contact" aria-label="Contact details">
      <h2 class="footer-title">Contact us</h2>
      <ul class="footer-links">
        <li><a href="mailto:<?= e($contact['email']) ?>"><?= e($contact['email']) ?></a></li>
        <li><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $contact['phone'])) ?>"><?= e($contact['phone']) ?></a></li>
        <li><?= e($contact['address']) ?></li>
      </ul>
    </section>

    <section class="footer-col" aria-label="Social media">
      <h2 class="footer-title">Follow us</h2>
      <ul class="social-list">
        <?php foreach ($social as [$label, $href, $icon]): ?>
          <li>
            <a class="social-link" href="<?= e($href) ?>" aria-label="<?= e($label) ?>" title="<?= e($label) ?>"
               <?= str_starts_with($href, 'http') ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"
                   stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>

  </div>

  <div class="footer-bottom">
    <div class="container footer-bottom-inner">
      <p>&copy; <?= date('Y') ?> OLTS - Online Logistics &amp; Shipment Tracking.  University of Rwanda &middot; <strong>Nziturimana Olivier</strong></p>
      <a href="#main">Back to top &uarr;</a>
    </div>
  </div>
</footer>
</body>
</html>