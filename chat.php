<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/items.php';
require_once __DIR__ . '/includes/messages.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/csrf.php';

require_login();

$userId = (int)current_user_id();
$itemId = (int)($_GET['item_id'] ?? 0);
$otherUserId = (int)($_GET['user_id'] ?? 0);

$item = items_find($itemId);
if (!$item) {
  http_response_code(404);
  render_header('Not found');
  echo '<p class="error">Item not found.</p>';
  render_footer();
  exit;
}

if ($otherUserId <= 0 || $otherUserId === $userId) {
  http_response_code(400);
  render_header('Invalid chat');
  echo '<p class="error">Invalid chat target.</p>';
  render_footer();
  exit;
}

$thread = messages_thread($userId, $itemId, $otherUserId);

$error = '';
$draft = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify_or_die();

  $draft = trim((string)($_POST['message'] ?? ''));

  try {
    messages_create($itemId, $userId, $otherUserId, $draft);
    header('Location: /chat.php?item_id=' . $itemId . '&user_id=' . $otherUserId);
    exit;
  } catch (Throwable $e) {
    $error = $e->getMessage();
  }
}

render_header('Chat');
?>
<h1>Chat</h1>

<div class="card" style="margin-bottom:1rem">
  <p class="muted" style="margin:0">
    About: <a href="/item.php?id=<?= (int)$item['id'] ?>"><?= htmlspecialchars((string)$item['title']) ?></a>
  </p>
</div>

<div class="card">
  <?php if ($error !== ''): ?>
    <p class="error" role="alert"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <div class="chat-thread" style="display:flex; flex-direction:column; gap:.75rem; margin-bottom:1rem">
    <?php if (!$thread): ?>
      <p class="muted" style="margin:0">No messages yet. Say hi.</p>
    <?php else: ?>
      <?php foreach ($thread as $m): ?>
        <?php $mine = (int)$m['sender_user_id'] === $userId; ?>
        <div class="chat-bubble <?= $mine ? 'mine' : 'theirs' ?>">
          <div class="chat-meta"><?= htmlspecialchars((string)$m['created_at']) ?></div>
          <div class="chat-text"><?= nl2br(htmlspecialchars((string)$m['message'])) ?></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <form method="post" class="form" action="/chat.php?item_id=<?= (int)$itemId ?>&user_id=<?= (int)$otherUserId ?>">
    <?= csrf_field() ?>
    <label class="label" for="message">Message</label>
    <textarea class="input" id="message" name="message" rows="3" required placeholder="Type a message..."><?= htmlspecialchars($draft) ?></textarea>
    <div class="actions">
      <button class="btn btn-primary" type="submit">Send</button>
      <a class="btn" href="/messages.php">Back</a>
    </div>
  </form>
</div>

<?php
render_footer();
