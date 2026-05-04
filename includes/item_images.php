<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function item_images_add(int $itemId, string $filePath): int {
    global $pdo;

    $stmt = $pdo->prepare('INSERT INTO item_images (item_id, file_path) VALUES (:item_id, :file_path)');
    $stmt->execute([':item_id' => $itemId, ':file_path' => $filePath]);
    return (int)$pdo->lastInsertId();
}

function item_images_by_item(int $itemId): array {
    global $pdo;

    $stmt = $pdo->prepare('SELECT id, item_id, file_path, created_at FROM item_images WHERE item_id = :item_id ORDER BY id ASC');
    $stmt->execute([':item_id' => $itemId]);
    return $stmt->fetchAll();
}
