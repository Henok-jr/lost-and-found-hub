<?php

declare(strict_types=1);

require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/messages.php';

function render_header(string $title = 'Lost & Found Hub'): void {
    $baseTitle = 'Lost & Found Hub';
    $fullTitle = $title === $baseTitle ? $baseTitle : $title . ' - ' . $baseTitle;

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $isLoggedIn = !empty($_SESSION['user_id']);
    $flash = flash_get();

    // Set to true temporarily when debugging cookie/session issues.
    $SHOW_DEBUG_BAR = false;

    $unreadBadge = 0;
    if ($isLoggedIn) {
        $uid = (int)$_SESSION['user_id'];
        $lastSeen = (int)($_SESSION['messages_last_seen_id'] ?? 0);
        try {
            $unreadBadge = messages_unread_count($uid, $lastSeen);
        } catch (Throwable) {
            $unreadBadge = 0;
        }
    }

    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title><?= htmlspecialchars($fullTitle) ?></title>
        <link rel="stylesheet" href="/assets/css/styles.css" />
    </head>
    <body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="/home.php">Lost &amp; Found Hub</a>
            <nav class="nav">
                <a href="/browse.php">Browse</a>
                <?php if ($isLoggedIn): ?>
                    <a href="/messages.php">Messages<?= $unreadBadge > 0 ? ' <span class="badge" style="margin-left:.35rem">' . (int)$unreadBadge . '</span>' : '' ?></a>
                    <a class="btn btn-sm" href="/post-item.php">Post Item</a>
                    <a href="/dashboard.php">Dashboard</a>
                    <a href="/includes/auth.php?action=logout">Logout</a>
                <?php else: ?>
                    <a href="/login.php">Login</a>
                    <a class="btn btn-sm" href="/register.php">Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="container">

    <?php if ($SHOW_DEBUG_BAR): ?>
      <div class="card" style="margin-top:1rem">
        <p class="muted" style="margin:0">
          debug: host=<?= htmlspecialchars((string)($_SERVER['HTTP_HOST'] ?? '')) ?>,
          session_name=<?= htmlspecialchars(session_name()) ?>,
          session_id=<?= htmlspecialchars(session_id()) ?>,
          session_user_id=<?= $isLoggedIn ? (int)$_SESSION['user_id'] : 'null' ?>
        </p>
      </div>
    <?php endif; ?>

    <?php if ($flash): ?>
      <div class="card" style="margin-top:1rem">
        <p><strong><?= htmlspecialchars((string)$flash['type']) ?>:</strong> <?= htmlspecialchars((string)$flash['message']) ?></p>
      </div>
    <?php endif; ?>

    <?php
}

/**
 * Back button that prefers the HTTP referer (real previous page) and falls back to history.back().
 * Intended to be placed under the page title on all pages except the landing page.
 */
function render_back_button(string $label = 'Back'): void {
    $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');

    // Basic safety: only allow same-host referers.
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $sameHost = false;
    if ($ref !== '' && $host !== '') {
        $refHost = (string)(parse_url($ref, PHP_URL_HOST) ?? '');
        $sameHost = $refHost === '' || strcasecmp($refHost, $host) === 0;
    }

    $href = ($ref !== '' && $sameHost) ? $ref : 'javascript:history.back()';
    ?>
    <div class="page-back" style="margin: .75rem 0 1rem;">
      <a class="btn btn-sm" href="<?= htmlspecialchars($href) ?>">← <?= htmlspecialchars($label) ?></a>
    </div>
    <?php
}

function render_footer(): void {
    ?>
    </main>
    <footer class="site-footer">
        <div class="container">
            <small>&copy; <?= date('Y') ?> Lost &amp; Found Hub</small>
        </div>
    </footer>
    <script src="/assets/js/app.js"></script>
    </body>
    </html>
    <?php
}
