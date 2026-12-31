<?php
declare(strict_types=1);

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
  <link rel="stylesheet" href="../assets/style.css?v=<?= time() ?>">
  <style>
    * { box-sizing: border-box; }

    body.login-page {
      margin: 0;
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 24px;
      position: relative;
      overflow: hidden;
      background:
        radial-gradient(circle at 18% 20%, rgba(220, 38, 38, 0.26), transparent 44%),
        radial-gradient(circle at 84% 80%, rgba(153, 27, 27, 0.34), transparent 48%),
        linear-gradient(135deg, #090d16 0%, #1d0c10 50%, #4a0e12 100%);
    }

    body.login-page::before {
      content: "";
      position: fixed;
      inset: 0;
      background-image: url('../assets/jaali-bg.jpg');
      background-size: 420px;
      background-repeat: repeat;
      opacity: 0.16;
      mix-blend-mode: luminosity;
      pointer-events: none;
      z-index: 0;
    }

    .login-orb {
      position: fixed;
      border-radius: 999px;
      filter: blur(72px);
      pointer-events: none;
      z-index: 0;
      animation: loginFloat 11s ease-in-out infinite alternate;
    }
    .login-orb.red {
      width: 340px;
      height: 340px;
      top: -80px;
      right: -60px;
      background: rgba(185, 28, 28, 0.42);
    }
    .login-orb.dark {
      width: 380px;
      height: 380px;
      bottom: -110px;
      left: -80px;
      background: rgba(17, 24, 39, 0.72);
      animation-delay: -5s;
    }
    @keyframes loginFloat {
      0%   { transform: translate(0, 0) scale(1); }
      100% { transform: translate(26px, -20px) scale(1.07); }
    }

    .login-card {
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 410px;
      padding: 32px 28px 28px;
      border-radius: 32px;
      background: rgba(255, 255, 255, 0.92);
      border: 1px solid rgba(255, 255, 255, 0.55);
      box-shadow: 0 26px 70px rgba(0, 0, 0, 0.45);
      backdrop-filter: blur(14px);
      overflow: hidden;
    }
    .login-card::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 8px;
      background: linear-gradient(90deg, #7f1d1d, #dc2626, #111827);
    }

    .login-logo {
      width: 96px;
      height: auto;
      display: block;
      margin: 0 auto 10px;
      filter: drop-shadow(0 8px 16px rgba(17, 24, 39, 0.16));
    }

    .login-card label {
      display: grid;
      gap: 6px;
    }
    .login-card input {
      width: 100%;
      padding: 12px 18px;
      border-radius: 999px;
      border: 1.5px solid #27272a;
      background: #ffffff;
      color: #111827;
      font-size: 14px;
    }
    .login-card input:focus {
      outline: none;
      border-color: #b91c1c;
      box-shadow: 0 0 0 4px rgba(185, 28, 28, 0.14);
    }
    .login-card .btn-primary {
      border-radius: 999px;
      padding: 12px 20px;
      font-weight: 700;
      background: linear-gradient(135deg, #991b1b, #dc2626);
      border: none;
    }
    .login-card .alert-error {
      border-radius: 999px;
      padding: 10px 16px;
      font-size: 13px;
      text-align: center;
      margin-bottom: 12px;
    }

    @media (prefers-reduced-motion: reduce) {
      .login-orb { animation: none; }
    }
  </style>
</head>
<body class="login-page">
  <div class="login-orb red"></div>
  <div class="login-orb dark"></div>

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
