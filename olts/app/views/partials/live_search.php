<?php // Live search box. The script search.js finds it through the data-live-search attribute. ?>
<section class="live-search card" data-live-search data-endpoint="api/search_shipments.php" aria-labelledby="live-search-title">
  <h2 id="live-search-title">Quick search</h2>
  <div class="form-group">
    <label for="live-q">Find a shipment</label>
    <input type="search" id="live-q" maxlength="50" autocomplete="off"
           placeholder="<?= e($searchHint ?? 'Tracking number, origin or destination') ?>"
           aria-controls="live-results">
  </div>
  <p class="search-status hint" role="status" aria-live="polite"></p>
  <ul class="search-results" id="live-results"></ul>
</section>
<script src="assets/js/search.js" defer></script>