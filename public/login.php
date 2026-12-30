<?php
require_once dirname(__DIR__) . '/config/config.php';
if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}
$error = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Warung Madura POS</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="auth-page">
  <main class="card auth-card">
    <h1>Warung Madura POS</h1>
    <p class="muted">Masuk untuk mengakses kasir & inventaris.</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="../controllers/auth.php" method="post" data-validate="login">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="login">

      <div class="form-group">
        <label for="username">Username</label>
        <input id="username" name="username" type="text" required autocomplete="username">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-primary">Masuk</button>
    </form>
  </main>
  <script src="../assets/app.js"></script>
</body>
</html>
