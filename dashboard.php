<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/items.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/csrf.php';

require_login();

$userId = (int)current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify_or_die();
  $action = (string)($_POST['action'] ?? '');
  $itemId = (int)($_POST['item_id'] ?? 0);

  if ($action === 'resolve') {
    items_mark_resolved($itemId, $userId);
    flash_set('success', 'Marked as resolved.');
    header('Location: /dashboard.php');
    exit;
  }

  if ($action === 'delete') {
    items_delete($itemId, $userId);
    flash_set('success', 'Item deleted.');
    header('Location: /dashboard.php');
    exit;
  }
}

$myItems = items_by_user($userId);
$flash = flash_get();

render_header('Dashboard');
?>
<h1>User Dashboard</h1>

<?php if ($flash): ?>
  <div class="card">
    <p><strong><?= htmlspecialchars((string)$flash['type']) ?>:</strong> <?= htmlspecialchars((string)$flash['message']) ?></p>
  </div>
<?php endif; ?>

<div class="grid">
  <div class="card">
    <h2>Quick actions</h2>
    <div class="actions">
      <a class="btn btn-primary" href="/post-item.php">Post an Item</a>
      <a class="btn" href="/browse.php">Browse Listings</a>
    </div>
  </div>

  <div class="card" style="grid-column: span 12;">
    <h2>Your listings</h2>

    <?php if (empty($myItems)): ?>
      <p class="muted">You have not posted any items yet.</p>
    <?php else: ?>
      <div class="list">
        <?php foreach ($myItems as $it): ?>
          <div class="list-item" style="align-items:flex-start">
            <div class="badge <?= $it['type'] === 'found' ? 'badge-found' : 'badge-lost' ?>">
              <?= $it['type'] === 'found' ? 'Found' : 'Lost' ?>
            </div>
            <div style="flex:1">
              <h3 style="margin-top:0"><a href="/item.php?id=<?= (int)$it['id'] ?>"><?= htmlspecialchars((string)$it['title']) ?></a></h3>
              <p class="muted"><?= htmlspecialchars(trim(((string)($it['location'] ?? '')) . ' • Status: ' . (string)$it['status'])) ?></p>

              <div class="actions">
                <a class="btn btn-sm" href="/edit-item.php?id=<?= (int)$it['id'] ?>">Edit</a>

                <form method="post" style="display:inline-flex" onsubmit="return confirm('Mark as resolved?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="resolve" />
                  <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>" />
                  <button class="btn btn-sm btn-primary" type="submit" <?= $it['status'] === 'resolved' ? 'disabled' : '' ?>>Resolve</button>
                </form>

                <form method="post" style="display:inline-flex" onsubmit="return confirm('Delete this post?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>" />
                  <button class="btn btn-sm" type="submit">Delete</button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Account</h2>
    <p><a href="/includes/auth.php?action=logout">Logout</a></p>
  </div>
</div>
<?php
render_footer();
