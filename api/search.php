<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/items.php';

header('Content-Type: application/json; charset=utf-8');

// UI-only demo endpoint (no DB yet)
$q = trim((string)($_GET['q'] ?? ''));
$type = (string)($_GET['type'] ?? '');

try {
    $items = items_search($q, $type);

    echo json_encode([
        'ok' => true,
        'query' => ['q' => $q, 'type' => $type],
        'count' => count($items),
        'items' => $items,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Server error',
    ]);
}
