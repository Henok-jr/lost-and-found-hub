<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/messages.php';

require_login();

$userId = (int)current_user_id();

// Session-based unread tracking
if (!isset($_SESSION['messages_last_seen_id'])) {
  $_SESSION['messages_last_seen_id'] = 0;
}
$lastSeen = (int)$_SESSION['messages_last_seen_id'];
$unreadCount = messages_unread_count($userId, $lastSeen);

$threads = messages_threads_for_user($userId);

// Mark as seen now that page is open
$_SESSION['messages_last_seen_id'] = messages_latest_received_id($userId);

render_header('Messages');
?>
<h1>Messages</h1>

<?php if ($unreadCount > 0): ?>
  <div class="card" style="border: 1px solid #2563eb; margin-bottom: 1rem;">
    <p style="margin:0"><strong>New:</strong> You have <?= (int)$unreadCount ?> unread message(s).</p>
  </div>
<?php endif; ?>

<div class="card">
  <h2 style="margin-top:0">Chats</h2>

  <?php if (!$threads): ?>
    <p class="muted">No chats yet.</p>
  <?php else: ?>
    <div class="stack">
      <?php foreach ($threads as $t): ?>
        <a class="card message-item" href="/chat.php?item_id=<?= (int)$t['item_id'] ?>&user_id=<?= (int)$t['other_user_id'] ?>" style="display:block">
          <p class="message-meta" style="display:flex; justify-content:space-between; gap:.75rem; flex-wrap:wrap">
            <span>
              <strong><?= htmlspecialchars((string)$t['other_user_name']) ?></strong>
              <span class="muted">•</span>
              <span class="muted"><?= htmlspecialchars((string)$t['item_title']) ?></span>
            </span>
            <span class="muted"><?= htmlspecialchars((string)$t['last_created_at']) ?></span>
          </p>
          <p class="message-body"><?= nl2br(htmlspecialchars((string)($t['last_message'] ?? ''))) ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php
render_footer();
