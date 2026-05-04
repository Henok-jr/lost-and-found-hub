<?php
require_once __DIR__ . '/includes/layout.php';

render_header('Home');
?>
<section class="hero">
  <h1>Lost something? Found something?</h1>
  <p class="lead">Post a lost/found listing, search around your community, and reconnect items with their owners.</p>
  <div class="actions">
    <a class="btn" href="/browse.php">Browse Listings</a>
    <a class="btn btn-primary" href="/post-item.php">Post an Item</a>
  </div>
</section>

<section class="grid">
  <div class="card">
    <h2>Report Lost</h2>
    <p>Create a lost item report with details and last known location.</p>
  </div>
  <div class="card">
    <h2>Report Found</h2>
    <p>Help return items by posting what you found and where.</p>
  </div>
  <div class="card">
    <h2>Search</h2>
    <p>Browse and filter listings to match items quickly.</p>
  </div>
</section>
<?php
render_footer();
