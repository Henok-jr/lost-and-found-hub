<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function users_find_by_email(string $email): ?array {
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, created_at FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function users_find(int $id): ?array {
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, name, email, created_at FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function users_create(string $name, string $email, string $password): int {
    global $pdo;

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :hash)');
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':hash' => $hash,
    ]);

    return (int)$pdo->lastInsertId();
}
