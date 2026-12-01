<section class="hero">
  <div class="container hero-grid">
    <div class="hero-text">
      <p class="eyebrow">Online logistics &amp; shipment tracking</p>
      <h1>Know where every shipment is, at every step.</h1>
      <p class="lead">Create a shipment in a minute, share one tracking number, and watch it move from pickup to delivery. No phone calls, no guessing.</p>
      <p class="actions">
        <?php if (Auth::check()): ?>
          <a class="btn btn-primary" href="<?= e(url(Auth::dashboardPage())) ?>">Go to my dashboard</a>
        <?php else: ?>
          <a class="btn btn-primary" href="<?= e(url('register')) ?>">Create a free account</a>
          <a class="btn btn-light" href="<?= e(url('login')) ?>">Log in</a>
        <?php endif; ?>
      </p>
    </div>

    <div class="hero-card" role="img" aria-label="Example of a shipment card showing tracking number OLTS-20261112-D4E5F6 from Kigali to Huye, currently In Transit">
      <p class="hero-card-label">Example shipment</p>
      <p class="tracking-no">OLTS-20261112-D4E5F6</p>
      <p class="route">Kigali <span aria-hidden="true">&rarr;</span> Huye</p>
      <ol class="timeline" aria-hidden="true">
        <li class="done"><strong>Pending</strong><span>Kigali</span></li>
        <li class="done"><strong>Picked Up</strong><span>Kigali - Remera</span></li>
        <li class="current"><strong>In Transit</strong><span>Muhanga</span></li>
      </ol>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="section-title">How it works</h2>
    <ol class="steps">
      <li class="card">
        <span class="step-number" aria-hidden="true">1</span>
        <h3>Register your company</h3>
        <p>Create an account with your company details. It takes less than two minutes.</p>
      </li>
      <li class="card">
        <span class="step-number" aria-hidden="true">2</span>
        <h3>Create a shipment</h3>
        <p>Enter where it starts and where it ends. You receive a unique tracking number instantly.</p>
      </li>
      <li class="card">
        <span class="step-number" aria-hidden="true">3</span>
        <h3>Follow the journey</h3>
        <p>Our staff add an update at each stage. You see the full history, newest status first.</p>
      </li>
    </ol>
  </div>
</section>

<section class="section section-alt">
  <div class="container two-col">
    <article class="card">
      <h2>For clients</h2>
      <ul class="check-list">
        <li>See only your own shipments</li>
        <li>Search by tracking number, origin or destination</li>
        <li>Full chronological history for every parcel</li>
      </ul>
    </article>
    <article class="card">
      <h2>For staff</h2>
      <ul class="check-list">
        <li>Manage client records and shipments</li>
        <li>Add status updates without losing past ones</li>
        <li>Flag problems early with the Exception status</li>
      </ul>
    </article>
  </div>
</section>

<?php if (!Auth::check()): ?>
<section class="section">
  <div class="container cta">
    <h2>Ready to send your first shipment?</h2>
    <p>Create your account and get a tracking number today.</p>
    <p class="actions"><a class="btn btn-primary" href="<?= e(url('register')) ?>">Get started</a></p>
  </div>
</section>
<?php endif; ?>