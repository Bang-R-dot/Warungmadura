<?php
require_once dirname(__DIR__) . '/config/config.php';
if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}
$err = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Pegawai - Warung Madura</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="login-page">
  <div class="login-card">
    <img src="../assets/warung-madura-logo.png" alt="Logo Warung Madura" class="login-logo">
    <h2 style="margin:0 0 4px;text-align:center;">Warung Madura</h2>
    <p class="muted" style="text-align:center;margin-top:0;">Masuk menggunakan akun pegawai terdaftar</p>

    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <form action="../controllers/auth.php" method="post" style="display:grid;gap:12px;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="login">

      <label>
        <span class="muted">Nama</span>
        <input type="text" name="nama" placeholder="Contoh : Sugeng" required autofocus>
      </label>

      <label>
        <span class="muted">Password</span>
        <input type="password" name="password" placeholder="Masukkan password" required>
      </label>

      <button type="submit" class="btn btn-primary" style="width:100%;">Masuk</button>
    </form>
  </div>
</body>
</html>
