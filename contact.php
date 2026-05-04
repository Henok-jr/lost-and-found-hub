<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/items.php';
require_once __DIR__ . '/includes/messages.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/csrf.php';

require_login();

$itemId = (int)($_GET['item_id'] ?? 0);
$item = items_find($itemId);

if (!$item) {
  http_response_code(404);
  render_header('Not found');
  echo '<p class="error">Item not found.</p>';
  render_footer();
  exit;
}

$userId = (int)current_user_id();
$ownerId = (int)$item['user_id'];

// If receiver_user_id is provided (reply flow), use it; otherwise default to item owner.
$receiverOverride = (int)($_GET['receiver_user_id'] ?? 0);
$receiverId = $receiverOverride > 0 ? $receiverOverride : $ownerId;

if ($receiverId === 0) {
  http_response_code(400);
  render_header('Unavailable');
  echo '<p class="error">This item does not have an owner to contact.</p>';
  render_footer();
  exit;
}

if ($receiverId === $userId) {
  http_response_code(403);
  render_header('Not allowed');
  echo '<p class="error">You cannot message yourself.</p>';
  render_footer();
  exit;
}

$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify_or_die();

  $message = trim((string)($_POST['message'] ?? ''));

  try {
    messages_create($itemId, $userId, $receiverId, $message);
    flash_set('success', 'Message sent.');
    header('Location: /messages.php');
    exit;
  } catch (Throwable $e) {
    $error = $e->getMessage();
  }
}

render_header('Message');
?>
<h1>Message</h1>

<div class="card">
  <p class="muted" style="margin-top:0">
    About: <a href="/item.php?id=<?= (int)$item['id'] ?>"><?= htmlspecialchars((string)$item['title']) ?></a>
  </p>

  <?php if ($error !== ''): ?>
    <p class="error" role="alert"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <form method="post" class="form" action="/contact.php?item_id=<?= (int)$itemId ?><?= $receiverOverride > 0 ? '&receiver_user_id=' . (int)$receiverOverride : '' ?>">
    <?= csrf_field() ?>

    <label class="label" for="message">Write your message</label>
    <textarea class="input" id="message" name="message" rows="6" required placeholder="Type your reply here..."><?= htmlspecialchars($message) ?></textarea>

    <div class="actions">
      <button class="btn btn-primary" type="submit">Send</button>
      <a class="btn" href="/messages.php">Back</a>
    </div>
  </form>
</div>

<?php
render_footer();
