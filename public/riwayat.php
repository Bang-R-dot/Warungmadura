<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$rows = $pdo->query(
    'SELECT id, no_nota, kasir, metode_bayar, total, created_at
     FROM transaksi
     ORDER BY id DESC'
)->fetchAll();

$flashOk = $_SESSION['flash_ok'] ?? null;
$flashErr = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat - Warung Madura</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <img src="../assets/warung-madura-logo.png" alt="Logo">
      <div>
        <strong>WARUNG MADURA</strong>
        <div class="muted" style="color:#fecaca;">Panel Kasir</div>
      </div>
    </div>
    <div class="sidebar-section">Menu Utama</div>
    <nav class="sidebar-nav">
      <a href="index.php">Kasir</a>
      <a href="inventaris.php">Inventaris</a>
      <a href="riwayat.php" class="active">Riwayat</a>
      <a href="pegawai.php">Pegawai</a>
    </nav>
    <div class="sidebar-footer">
      <div class="muted" style="color:#d4d4d8;">Kasir Aktif:</div>
      <strong><?= htmlspecialchars($_SESSION['user']['nama_lengkap'] ?? '') ?></strong>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar">
      <strong>Riwayat Transaksi</strong>
      <form action="../controllers/auth.php" method="post" class="inline-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="aksi" value="logout">
        <button type="submit" class="btn btn-sm btn-danger">Logout</button>
      </form>
    </header>

    <main class="content">
      <?php if ($flashOk): ?><div class="alert alert-ok"><?= htmlspecialchars($flashOk) ?></div><?php endif; ?>
      <?php if ($flashErr): ?><div class="alert alert-error"><?= htmlspecialchars($flashErr) ?></div><?php endif; ?>

      <section class="card">
        <table class="table">
          <thead>
            <tr>
              <th>No. Nota</th>
              <th>Kasir</th>
              <th>Metode</th>
              <th>Total</th>
              <th>Waktu</th>
              <th>Struk</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$rows): ?>
              <tr><td colspan="6" class="muted" style="text-align:center;">Belum ada transaksi.</td></tr>
            <?php else: ?>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?= htmlspecialchars((string)$r['no_nota']) ?></td>
                  <td><?= htmlspecialchars((string)$r['kasir']) ?></td>
                  <td><?= htmlspecialchars((string)$r['metode_bayar']) ?></td>
                  <td>Rp <?= number_format((int)$r['total'], 0, ',', '.') ?></td>
                  <td><?= htmlspecialchars((string)$r['created_at']) ?></td>
                  <td>
                    <a href="struk.php?nota=<?= urlencode((string)$r['no_nota']) ?>" target="_blank" class="btn btn-sm btn-outline">
                      Lihat Struk
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </section>
    </main>
  </div>
</div>
</body>
</html>
