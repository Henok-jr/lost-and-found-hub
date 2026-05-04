<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function items_search(string $q = '', string $type = ''): array {
    global $pdo;

    $q = trim($q);
    $type = trim($type);

    $where = [];
    $params = [];

    if ($type === 'lost' || $type === 'found') {
        $where[] = 'type = :type';
        $params[':type'] = $type;
    }

    if ($q !== '') {
        $where[] = '(title LIKE :q OR location LIKE :q OR description LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }

    // Include a thumbnail (first image) for list/browse views
    $sql = 'SELECT i.id, i.user_id, i.type, i.title, i.description, i.location, i.contact_info, i.status, i.created_at,
                   (SELECT ii.file_path FROM item_images ii WHERE ii.item_id = i.id ORDER BY ii.id ASC LIMIT 1) AS thumb_path
            FROM items i';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY i.created_at DESC LIMIT 100';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function items_find(int $id): ?array {
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, user_id, type, title, description, location, contact_info, status, created_at FROM items WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function items_create(int $userId, string $type, string $title, string $location, string $description, string $contactInfo): int {
    global $pdo;

    if (!in_array($type, ['lost', 'found'], true)) {
        throw new InvalidArgumentException('Invalid type');
    }

    $contactInfo = trim($contactInfo);
    if ($contactInfo === '') {
        throw new InvalidArgumentException('Contact is required.');
    }

    $stmt = $pdo->prepare('INSERT INTO items (user_id, type, title, location, description, contact_info, status) VALUES (:user_id, :type, :title, :location, :description, :contact_info, "open")');
    $stmt->execute([
        ':user_id' => $userId,
        ':type' => $type,
        ':title' => $title,
        ':location' => $location !== '' ? $location : null,
        ':description' => $description !== '' ? $description : null,
        ':contact_info' => $contactInfo,
    ]);

    return (int)$pdo->lastInsertId();
}

function items_update(int $id, int $userId, string $type, string $title, string $location, string $description, string $contactInfo): void {
    global $pdo;

    if (!in_array($type, ['lost', 'found'], true)) {
        throw new InvalidArgumentException('Invalid type');
    }

    $contactInfo = trim($contactInfo);
    if ($contactInfo === '') {
        throw new InvalidArgumentException('Contact is required.');
    }

    $stmt = $pdo->prepare('UPDATE items SET type=:type, title=:title, location=:location, description=:description, contact_info=:contact_info WHERE id=:id AND user_id=:user_id');
    $stmt->execute([
        ':id' => $id,
        ':user_id' => $userId,
        ':type' => $type,
        ':title' => $title,
        ':location' => $location !== '' ? $location : null,
        ':description' => $description !== '' ? $description : null,
        ':contact_info' => $contactInfo,
    ]);
}

function items_delete(int $id, int $userId): void {
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM items WHERE id=:id AND user_id=:user_id');
    $stmt->execute([':id' => $id, ':user_id' => $userId]);
}

function items_mark_resolved(int $id, int $userId): void {
    global $pdo;
    $stmt = $pdo->prepare('UPDATE items SET status="resolved" WHERE id=:id AND user_id=:user_id');
    $stmt->execute([':id' => $id, ':user_id' => $userId]);
}

function items_by_user(int $userId): array {
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, user_id, type, title, location, contact_info, status, created_at FROM items WHERE user_id = :uid ORDER BY created_at DESC');
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}
