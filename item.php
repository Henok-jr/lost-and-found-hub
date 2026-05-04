<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/items.php';
require_once __DIR__ . '/includes/item_images.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/csrf.php';

$id = (int)($_GET['id'] ?? 0);
$item = items_find($id);

if (!$item) {
  http_response_code(404);
  render_header('Item not found');
  echo '<p class="error">Item not found.</p>';
  render_footer();
  exit;
}

$images = item_images_by_item($id);

$userId = current_user_id();
$isOwner = $userId !== null && (int)$item['user_id'] === $userId;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_login();
  csrf_verify_or_die();

  $action = (string)($_POST['action'] ?? '');
  if ($isOwner && $action === 'resolve') {
    items_mark_resolved($id, $userId);
    flash_set('success', 'Marked as resolved.');
    header('Location: /item.php?id=' . $id);
    exit;
  }
  if ($isOwner && $action === 'delete') {
    items_delete($id, $userId);
    flash_set('success', 'Item deleted.');
    header('Location: /dashboard.php');
    exit;
  }
}

render_header('Item Details');
?>
<h1>Item Details</h1>

<div class="card">
  <div class="row">
    <span class="badge <?= $item['type'] === 'found' ? 'badge-found' : 'badge-lost' ?>">
      <?= $item['type'] === 'found' ? 'Found' : 'Lost' ?>
    </span>
    <span class="muted">Item #<?= (int)$item['id'] ?></span>
    <span class="muted">Status: <?= htmlspecialchars((string)$item['status']) ?></span>
  </div>

  <h2><?= htmlspecialchars((string)$item['title']) ?></h2>
  <p><strong>Location:</strong> <?= htmlspecialchars((string)($item['location'] ?? '—')) ?></p>

  <p><strong>Contact:</strong> <?= htmlspecialchars((string)($item['contact_info'] ?? '—')) ?></p>

  <?php if (!empty($images)): ?>
    <hr class="divider" />
    <h3>Photos</h3>
    <div class="item-photos">
      <!-- Vertical layout (one photo per row) -->
      <div class="stack" style="display:flex; flex-direction:column; gap:.75rem; max-width: 620px;">
        <?php foreach ($images as $img): ?>
          <a class="card" style="padding:.5rem" href="<?= htmlspecialchars((string)$img['file_path']) ?>" target="_blank" rel="noopener">
            <img class="item-photo" src="<?= htmlspecialchars((string)$img['file_path']) ?>" alt="Item photo" style="width:100%; height:auto; object-fit:contain; border-radius:12px" />
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <hr class="divider" />
  <p><strong>Description:</strong> <?= nl2br(htmlspecialchars((string)($item['description'] ?? '—'))) ?></p>

  <?php if ($isOwner): ?>
    <hr class="divider" />
    <h3>Owner actions</h3>

    <form method="post" class="actions" onsubmit="return confirm('Are you sure?');">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="resolve" />
      <button class="btn btn-primary" type="submit" <?= $item['status'] === 'resolved' ? 'disabled' : '' ?>>Mark Resolved</button>
    </form>

    <form method="post" class="actions" onsubmit="return confirm('Delete this post?');">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete" />
      <button class="btn" type="submit">Delete</button>
    </form>

    <p class="muted">Editing is available from your dashboard.</p>
  <?php else: ?>
    <hr class="divider" />
    <h3>Message the poster</h3>
    <?php if ($userId === null): ?>
      <p class="muted">Please <a href="/login.php">login</a> to message the poster.</p>
    <?php else: ?>
      <p class="muted">If you found this item (or have information), send a message to the poster.</p>
      <a class="btn btn-primary" href="/contact.php?item_id=<?= (int)$id ?>">Send message</a>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php
render_footer();
