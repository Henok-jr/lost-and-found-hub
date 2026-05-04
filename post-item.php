<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/items.php';
require_once __DIR__ . '/includes/item_images.php';
require_once __DIR__ . '/includes/uploads.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/csrf.php';

require_login();

$error = '';

// Preserve values on validation errors
$type = 'lost';
$title = '';
$location = '';
$description = '';
$contact = '';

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
    $error = 'Contact is required (example: email or phone).';
  } else {
    try {
      $id = items_create((int)current_user_id(), $type, $title, $location, $description, $contact);

      // Optional image upload
      if (!empty($_FILES['photo']) && is_array($_FILES['photo']) && (int)($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $webPath = uploads_save_item_image($_FILES['photo']);
        item_images_add($id, $webPath);
      }

      flash_set('success', 'Item posted successfully.');
      header('Location: /item.php?id=' . $id);
      exit;
    } catch (Throwable $e) {
      $error = $e->getMessage();
    }
  }
}

render_header('Post Item');
?>
<h1>Post an Item</h1>

<?php if ($error !== ''): ?>
  <p class="error" role="alert"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form id="postItemForm" class="form" method="post" action="/post-item.php" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>

  <label class="label" for="itemType">Type</label>
  <select id="itemType" class="input" name="type" required>
    <option value="lost" <?= $type === 'lost' ? 'selected' : '' ?>>Lost</option>
    <option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found</option>
  </select>

  <label class="label" for="itemTitle">Title</label>
  <input id="itemTitle" class="input" type="text" name="title" placeholder="e.g., Black wallet" minlength="3" required value="<?= htmlspecialchars($title) ?>" />

  <label class="label" for="itemLocation">Location</label>
  <input id="itemLocation" class="input" type="text" name="location" placeholder="e.g., Library entrance" value="<?= htmlspecialchars($location) ?>" />

  <label class="label" for="itemDescription">Description</label>
  <textarea id="itemDescription" class="input" name="description" rows="5" placeholder="Add identifying details..."><?= htmlspecialchars($description) ?></textarea>

  <label class="label" for="itemContact">Contact (required)</label>
  <input id="itemContact" class="input" type="text" name="contact" required placeholder="e.g., phone or email" value="<?= htmlspecialchars($contact) ?>" />

  <label class="label" for="itemPhoto">Photo (optional)</label>
  <input id="itemPhoto" class="input" type="file" name="photo" accept="image/*" />
  <p class="muted" style="margin-top:-.5rem">Accepted: JPG/PNG/WEBP/GIF, max 5MB.</p>

  <div class="actions">
    <button class="btn btn-primary" type="submit">Submit</button>
    <a class="btn" href="/browse.php">Cancel</a>
  </div>
</form>

<?php
render_footer();
