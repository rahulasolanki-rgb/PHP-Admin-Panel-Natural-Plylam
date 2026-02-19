<?php
session_start();
require_once 'config/base_path.php';

// If the user is already logged in, redirect to the dashboard
if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = null;
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Timber Inc. Admin Panel - Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="icon" type="image/x-icon" href="<?= BASE_PATH ?>/favicon.ico" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= BASE_PATH ?>/assets/css/style.css">
</head>
<body class="login-body">

<div class="login-container">
  <div class="space-y-2">
    <h2 class="text-3xl font-bold text-center">
      Timber Inc. Admin Panel
    </h2>
    <p class="text-center text-sm text-gray-600">
      Sign in to your account
    </p>
  </div>
  <form class="space-y-6" action="<?= BASE_PATH ?>/actions/login_action.php" method="POST">
    <div class="form-group">
      <label for="email-address" class="sr-only">Email address</label>
      <input id="email-address" name="email" type="email" required
             class="form-input"
             placeholder="Email address"
             value="admin@timberinc.com">
    </div>
    <div class="form-group">
      <label for="password" class="sr-only">Password</label>
      <input id="password" name="password" type="password" required
             class="form-input"
             placeholder="Password"
             value="password123">
    </div>

    <?php if ($error): ?>
      <div class="error-box">
        <p><?= htmlspecialchars($error) ?></p>
      </div>
    <?php endif; ?>

    <div>
      <button type="submit" class="btn btn-primary w-full">
        Sign in
      </button>
    </div>
  </form>
</div>

<style>
.login-body { background-color: #f9fafb; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
.login-container { max-width: 28rem; width: 100%; padding: 2rem; background-color: white; border-radius: 0.75rem; box-shadow: var(--shadow-lg); border: 1px solid #e5e7eb; }
.space-y-2 > *:not(:last-child) { margin-bottom: 0.5rem; }
.space-y-6 > *:not(:last-child) { margin-bottom: 1.5rem; }
.text-3xl { font-size: 1.875rem; }
.font-bold { font-weight: 700; }
.text-center { text-align: center; }
.text-sm { font-size: 0.875rem; }
.text-gray-600 { color: #4b5563; }
.form-input { display: block; width: 100%; border-radius: var(--border-radius-lg); border: 1px solid var(--color-border-light-2); box-shadow: var(--shadow-sm); padding: 0.75rem 0.75rem; }
.form-input:focus { outline: none; border-color: var(--color-primary); box-shadow: 0 0 0 2px rgba(var(--color-primary-rgb), 0.5); }
.error-box { padding: 0.75rem; background-color: #fee2e2; border: 1px solid #fecaca; border-radius: var(--border-radius-lg); text-align: center; color: #b91c1c; font-size: var(--font-size-sm); }
.w-full { width: 100%; }
</style>

</body>
</html>