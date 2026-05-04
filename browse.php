<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/items.php';

$type = $_GET['type'] ?? '';
$q = trim($_GET['q'] ?? '');

$initialItems = [];
try {
  $initialItems = items_search($q, $type);
} catch (Throwable $e) {
  $initialItems = [];
}

render_header('Browse & Search');
?>
<h1>Browse &amp; Search</h1>

<form id="searchForm" class="search" method="get" action="/browse.php" novalidate>
  <div class="search-row">
    <input id="searchQ" class="input" type="text" name="q" placeholder="Search items (e.g., wallet, keys, phone)" value="<?= htmlspecialchars($q) ?>" />
    <select id="searchType" class="input" name="type">
      <option value="" <?= $type === '' ? 'selected' : '' ?>>All</option>
      <option value="lost" <?= $type === 'lost' ? 'selected' : '' ?>>Lost</option>
      <option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found</option>
    </select>
    <button class="btn btn-primary" type="submit">Search</button>
  </div>
  <p id="searchMeta" class="muted" style="margin-top:.6rem"></p>
</form>

<div id="results" class="list" aria-live="polite">
  <?php foreach ($initialItems as $it): ?>
    <a class="list-item" href="/item.php?id=<?= (int)$it['id'] ?>">
      <?php if (!empty($it['thumb_path'])): ?>
        <img class="list-thumb" src="<?= htmlspecialchars((string)$it['thumb_path']) ?>" alt="" loading="lazy" />
      <?php endif; ?>

      <div class="badge <?= $it['type'] === 'found' ? 'badge-found' : 'badge-lost' ?>">
        <?= $it['type'] === 'found' ? 'Found' : 'Lost' ?>
      </div>
      <div>
        <h3><?= htmlspecialchars((string)$it['title']) ?></h3>
        <p class="muted"><?= htmlspecialchars(trim(((string)($it['location'] ?? '')) . ' • Status: ' . (string)$it['status'])) ?></p>
      </div>
    </a>
  <?php endforeach; ?>
</div>

<?php
render_footer();
