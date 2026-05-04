<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/users.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/csrf.php';

$error = '';
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify_or_die();

  $name = trim((string)($_POST['name'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $password = (string)($_POST['password'] ?? '');

  if ($name === '' || $email === '' || $password === '') {
    $error = 'Name, email and password are required.';
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Enter a valid email address.';
  } elseif (strlen($password) < 6) {
    $error = 'Password must be at least 6 characters.';
  } elseif (users_find_by_email($email)) {
    $error = 'This email is already registered.';
  } else {
    try {
      $userId = users_create($name, $email, $password);
      login_user($userId);
      flash_set('success', 'Account created successfully.');
      header('Location: /dashboard.php');
      exit;
    } catch (Throwable $e) {
      $error = 'Could not create account. ' . $e->getMessage();
    }
  }
}

render_header('Register');
?>
<h1>Create an account</h1>

<?php if ($error !== ''): ?>
  <p class="error" role="alert"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form id="registerForm" class="form" method="post" action="/register.php" novalidate>
  <?= csrf_field() ?>

  <label class="label" for="regName">Name</label>
  <input id="regName" class="input" type="text" name="name" autocomplete="name" minlength="2" required value="<?= htmlspecialchars($name) ?>" />

  <label class="label" for="regEmail">Email</label>
  <input id="regEmail" class="input" type="email" name="email" autocomplete="email" required value="<?= htmlspecialchars($email) ?>" />

  <label class="label" for="regPassword">Password</label>
  <input id="regPassword" class="input" type="password" name="password" autocomplete="new-password" minlength="6" required />

  <div class="actions">
    <button class="btn btn-primary" type="submit">Register</button>
    <a class="btn" href="/login.php">Back to login</a>
  </div>
</form>

<?php
render_footer();
