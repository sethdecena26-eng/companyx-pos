<?php
require_once __DIR__ . '/config/app.php';

if (!empty($_SESSION['user_id'])) {
    redirect(APP_URL . '/modules/dashboard/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    if ($username && $password) {
        $auth = new Auth();
        if ($auth->login($username, $password)) {
            redirect(APP_URL . '/modules/dashboard/index.php');
        } else {
            $error = 'Invalid username or password. Please try again.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — <?= APP_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
  <style>
    body { display: block; }
    .login-page { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
  </style>
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">🏪</div>
    <h1 class="login-title"><?= APP_NAME ?></h1>
    <p class="login-subtitle">Sign in to access the system</p>

    <?php if ($error): ?>
      <div class="alert alert-danger">⚠ <?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label class="form-label" for="username">Username</label>
        <input type="text" id="username" name="username" class="form-control"
               placeholder="Enter your username"
               value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control"
               placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn btn-primary w-100" style="justify-content:center;padding:11px;">
        Sign In →
      </button>
    </form>

    <p style="text-align:center;margin-top:20px;font-size:.78rem;color:var(--clr-text-muted)">
      Demo: username <strong>admin</strong> / password <strong>password</strong>
    </p>
  </div>
</div>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
