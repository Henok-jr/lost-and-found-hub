<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/users.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/csrf.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify_or_die();

  $email = trim((string)($_POST['email'] ?? ''));
  $password = (string)($_POST['password'] ?? '');

  if ($email === '' || $password === '') {
    $error = 'Email and password are required.';
  } else {
    $user = users_find_by_email($email);
    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
      $error = 'Invalid email or password.';
    } else {
      login_user((int)$user['id']);
      flash_set('success', 'Welcome back, ' . (string)$user['name'] . '!');
      header('Location: /dashboard.php');
      exit;
    }
  }
}

render_header('Login');
?>
<h1>Login</h1>

<?php if ($error !== ''): ?>
  <p class="error" role="alert"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form id="loginForm" class="form" method="post" action="/login.php" novalidate>
  <?= csrf_field() ?>

  <label class="label" for="loginEmail">Email</label>
  <input id="loginEmail" class="input" type="email" name="email" autocomplete="email" required />

  <label class="label" for="loginPassword">Password</label>
  <input id="loginPassword" class="input" type="password" name="password" autocomplete="current-password" minlength="6" required />

  <div class="actions">
    <button class="btn btn-primary" type="submit">Login</button>
    <a class="btn" href="/register.php">Create account</a>
  </div>
</form>

<?php
render_footer();
