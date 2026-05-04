<?php

declare(strict_types=1);

function uploads_is_allowed_image(array $file): bool {
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $type = (string)($file['type'] ?? '');
    return in_array($type, $allowed, true);
}

/**
 * Saves an uploaded image to /uploads/item-images and returns the web path (e.g. /uploads/item-images/abc.jpg)
 */
function uploads_save_item_image(array $file): string {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed.');
    }

    if (!uploads_is_allowed_image($file)) {
        throw new RuntimeException('Only image files (jpg, png, webp, gif) are allowed.');
    }

    $maxBytes = 5 * 1024 * 1024;
    if ((int)($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Image too large (max 5MB).');
    }

    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if ($ext === '') {
        // fallback by mime
        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        $ext = $map[(string)$file['type']] ?? 'bin';
    }

    $safeName = bin2hex(random_bytes(16)) . '.' . preg_replace('/[^a-z0-9]+/i', '', $ext);

    $root = dirname(__DIR__);
    $dir = $root . '/uploads/item-images';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $dest = $dir . '/' . $safeName;
    if (!move_uploaded_file((string)$file['tmp_name'], $dest)) {
        throw new RuntimeException('Could not save uploaded file.');
    }

    return '/uploads/item-images/' . $safeName;
}
