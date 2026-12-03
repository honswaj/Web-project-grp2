<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/schema.php';

// Initialize secure session and ensure required database tables exist
start_secure_session();
ensure_schema();

// Redirect users who are already logged in straight to the HR dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: manage.php');
    exit;
}

$error = '';
if (isset($_GET['expired'])) {
    $error = 'Your session expired. Please log in again.';
}
// I used AI to generate this part
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $locked = isset($_SESSION['lock_until']) && time() < $_SESSION['lock_until'];

    if ($locked) {
        $error = 'Too many failed attempts. Please wait a few minutes.';
      // Reject requests missing a valid CSRF token
    } elseif (!csrf_valid()) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Verify against a dummy hash when the user doesn't exist, so timing doesn't reveal it.
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsalt.abcdefghijklmnopqrstuv';

        if (password_verify($password, $hash) && $user) {
            session_regenerate_id(true);          // prevents session fixation
            $_SESSION['user_id']     = (int)$user['id'];
            $_SESSION['last_active'] = time();
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            header('Location: manage.php');
            exit;
        }

        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) {            // lock for 5 minutes after 5 failures
            $_SESSION['lock_until'] = time() + 300;
            $_SESSION['fails'] = 0;
        }
        $error = 'Invalid username or password.';
    }
}

$base       = '';
$pageTitle  = 'HR Login | Vinggroup';
$pageStyles = ['styles/manage.css'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include __DIR__ . '/../includes/head.inc'; ?>
</head>
<body>
  <?php include __DIR__ . '/../includes/header.inc'; ?>

  <main class="box narrow">
    <h1>Login</h1>
    <?php if ($error): ?><p class="msg err"><?= e($error) ?></p><?php endif; ?>

    <form method="post" action="login.php">
      <?= csrf_field() ?>
      <div class="field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" autocomplete="username" required>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
      </div>
      <button type="submit">Log in</button>
    </form>
  </main>

  <?php include __DIR__ . '/../includes/footer.inc'; ?>
</body>
</html>
