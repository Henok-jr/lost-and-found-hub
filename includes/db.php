<?php
// Basic DB bootstrap (adjust credentials for your environment)

declare(strict_types=1);

// Homebrew MySQL defaults to localhost connections.
$DB_HOST = 'localhost';
$DB_PORT = 3306;
$DB_NAME = 'lost_and_found_hub';
$DB_USER = 'root';
$DB_PASS = '';

// Set to true locally if you want to see the exact connection error.
$APP_DEBUG = true;

try {
    $dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4";

    $pdo = new PDO(
        $dsn,
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    if ($APP_DEBUG) {
        echo 'Database connection failed: ' . htmlspecialchars($e->getMessage());
    } else {
        echo 'Database connection failed.';
    }
    exit;
}
