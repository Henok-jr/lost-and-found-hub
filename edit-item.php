<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/items.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/csrf.php';

require_login();

$userId = (int)current_user_id();
$id = (int)($_GET['id'] ?? 0);
$item = items_find($id);

if (!$item || (int)$item['user_id'] !== $userId) {
  http_response_code(404);
  render_header('Not found');
  echo '<p class="error">Item not found.</p>';
  render_footer();
  exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify_or_die();

  $type = (string)($_POST['type'] ?? '');
  $title = trim((string)($_POST['title'] ?? ''));
  $location = trim((string)($_POST['location'] ?? ''));
  $description = trim((string)($_POST['description'] ?? ''));
  $contact = trim((string)($_POST['contact'] ?? ''));

  if (!in_array($type, ['lost', 'found'], true)) {
    $error = 'Select lost or found.';
  } elseif ($title === '' || strlen($title) < 3) {
    $error = 'Title must be at least 3 characters.';
  } elseif ($contact === '') {
    $error = 'Contact is required.';
  } else {
    items_update($id, $userId, $type, $title, $location, $description, $contact);
    flash_set('success', 'Item updated.');
    header('Location: /dashboard.php');
    exit;
  }
}

render_header('Edit Item');
?>
<h1>Edit Item</h1>

<?php if ($error !== ''): ?>
  <p class="error" role="alert"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form class="form" method="post" action="/edit-item.php?id=<?= (int)$id ?>" novalidate>
  <?= csrf_field() ?>

  <label class="label" for="itemType">Type</label>
  <select id="itemType" class="input" name="type" required>
    <option value="lost" <?= $item['type'] === 'lost' ? 'selected' : '' ?>>Lost</option>
    <option value="found" <?= $item['type'] === 'found' ? 'selected' : '' ?>>Found</option>
  </select>

  <label class="label" for="itemTitle">Title</label>
  <input id="itemTitle" class="input" type="text" name="title" minlength="3" required value="<?= htmlspecialchars((string)$item['title']) ?>" />

  <label class="label" for="itemLocation">Location</label>
  <input id="itemLocation" class="input" type="text" name="location" value="<?= htmlspecialchars((string)($item['location'] ?? '')) ?>" />

  <label class="label" for="itemContact">Contact (required)</label>
  <input id="itemContact" class="input" type="text" name="contact" required value="<?= htmlspecialchars((string)($item['contact_info'] ?? '')) ?>" />

  <label class="label" for="itemDescription">Description</label>
  <textarea id="itemDescription" class="input" name="description" rows="5"><?= htmlspecialchars((string)($item['description'] ?? '')) ?></textarea>

  <div class="actions">
    <button class="btn btn-primary" type="submit">Save</button>
    <a class="btn" href="/dashboard.php">Cancel</a>
  </div>
</form>

<?php
render_footer();
