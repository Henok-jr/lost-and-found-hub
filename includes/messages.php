<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function messages_create(int $itemId, int $senderUserId, int $receiverUserId, string $message): int {
    global $pdo;

    $message = trim($message);
    if ($message === '') {
        throw new InvalidArgumentException('Message is required.');
    }

    $stmt = $pdo->prepare('INSERT INTO messages (item_id, sender_user_id, receiver_user_id, message) VALUES (:item_id, :sender, :receiver, :message)');
    $stmt->execute([
        ':item_id' => $itemId,
        ':sender' => $senderUserId,
        ':receiver' => $receiverUserId,
        ':message' => $message,
    ]);

    return (int)$pdo->lastInsertId();
}

function messages_inbox(int $userId, int $limit = 200): array {
    global $pdo;

    $limit = max(1, min(500, $limit));

    $stmt = $pdo->prepare('SELECT m.id, m.item_id, m.sender_user_id, m.receiver_user_id, m.message, m.created_at,
        i.title AS item_title, i.type AS item_type,
        u.name AS sender_name, u.email AS sender_email
      FROM messages m
      JOIN items i ON i.id = m.item_id
      JOIN users u ON u.id = m.sender_user_id
     WHERE m.receiver_user_id = :uid
     ORDER BY m.created_at DESC
     LIMIT ' . (int)$limit);

    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

function messages_sent(int $userId, int $limit = 200): array {
    global $pdo;

    $limit = max(1, min(500, $limit));

    $stmt = $pdo->prepare('SELECT m.id, m.item_id, m.sender_user_id, m.receiver_user_id, m.message, m.created_at,
        i.title AS item_title, i.type AS item_type,
        u.name AS receiver_name, u.email AS receiver_email
      FROM messages m
      JOIN items i ON i.id = m.item_id
      JOIN users u ON u.id = m.receiver_user_id
     WHERE m.sender_user_id = :uid
     ORDER BY m.created_at DESC
     LIMIT ' . (int)$limit);

    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

/**
 * Simple notification count (unread) using session-based tracking.
 * We treat messages with id > last_seen_id as "unread".
 */
function messages_unread_count(int $userId, int $lastSeenId): int {
    global $pdo;

    $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM messages WHERE receiver_user_id = :uid AND id > :last_seen');
    $stmt->execute([':uid' => $userId, ':last_seen' => $lastSeenId]);
    return (int)($stmt->fetchColumn() ?: 0);
}

function messages_latest_received_id(int $userId): int {
    global $pdo;

    $stmt = $pdo->prepare('SELECT COALESCE(MAX(id), 0) FROM messages WHERE receiver_user_id = :uid');
    $stmt->execute([':uid' => $userId]);
    return (int)($stmt->fetchColumn() ?: 0);
}

/**
 * Conversation list: one row per "chat" between the current user and one other user for an item.
 * Returns latest message preview + other participant info.
 */
function messages_threads_for_user(int $userId, int $limit = 100): array {
    global $pdo;

    $limit = max(1, min(300, $limit));

    // "other_user_id" depends on whether the current user was sender or receiver.
    $sql = '
      SELECT
        t.item_id,
        t.other_user_id,
        t.last_message_id,
        t.last_created_at,
        t.last_message,
        i.title AS item_title,
        i.type AS item_type,
        u.name AS other_user_name,
        u.email AS other_user_email
      FROM (
        SELECT
          m.item_id,
          CASE WHEN m.sender_user_id = :uid THEN m.receiver_user_id ELSE m.sender_user_id END AS other_user_id,
          MAX(m.id) AS last_message_id,
          MAX(m.created_at) AS last_created_at,
          SUBSTRING_INDEX(GROUP_CONCAT(m.message ORDER BY m.id DESC SEPARATOR "\n"), "\n", 1) AS last_message
        FROM messages m
        WHERE m.sender_user_id = :uid OR m.receiver_user_id = :uid
        GROUP BY m.item_id, other_user_id
        ORDER BY last_message_id DESC
        LIMIT ' . (int)$limit . '
      ) t
      JOIN items i ON i.id = t.item_id
      JOIN users u ON u.id = t.other_user_id
      ORDER BY t.last_message_id DESC
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

/**
 * Full thread (chat history) for an item between current user and the other participant.
 */
function messages_thread(int $userId, int $itemId, int $otherUserId, int $limit = 500): array {
    global $pdo;

    $limit = max(1, min(1000, $limit));

    $sql = '
      SELECT m.id, m.item_id, m.sender_user_id, m.receiver_user_id, m.message, m.created_at
      FROM messages m
      WHERE m.item_id = :item_id
        AND (
          (m.sender_user_id = :uid AND m.receiver_user_id = :other)
          OR
          (m.sender_user_id = :other AND m.receiver_user_id = :uid)
        )
      ORDER BY m.id ASC
      LIMIT ' . (int)$limit . '
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':uid' => $userId,
        ':other' => $otherUserId,
        ':item_id' => $itemId,
    ]);

    return $stmt->fetchAll();
}
