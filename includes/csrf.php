<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function csrf_field(): string {
    $t = htmlspecialchars(csrf_token());
    return "<input type=\"hidden\" name=\"csrf_token\" value=\"{$t}\" />";
}

function csrf_verify_or_die(): void {
    $posted = (string)($_POST['csrf_token'] ?? '');
    $expected = (string)($_SESSION['csrf_token'] ?? '');

    if ($posted === '' || $expected === '' || !hash_equals($expected, $posted)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }
}
