<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$barangList = $pdo->query('SELECT id, kode_barang, nama_barang, harga, stok FROM barang ORDER BY nama_barang ASC')->fetchAll();
$flashOk = $_SESSION['flash_ok'] ?? null;
$flashErr = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventaris - Warung Madura POS</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <nav class="navbar">
    <span class="brand">Warung Madura POS</span>
    <div class="nav-links">
      <a href="index.php">Kasir</a>
      <a href="inventaris.php" class="active">Inventaris</a>
      <a href="riwayat.php">Riwayat</a>
    </div>
  </nav>

  <main class="container">
    <?php if ($flashOk): ?><div class="alert alert-ok"><?= htmlspecialchars($flashOk) ?></div><?php endif; ?>
    <?php if ($flashErr): ?><div class="alert alert-error"><?= htmlspecialchars($flashErr) ?></div><?php endif; ?>

    <section class="card">
      <h2>Tambah Barang</h2>
      <form action="../controllers/barang.php" method="post" class="grid-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="_method" value="POST">
        <input type="text" name="kode_barang" placeholder="Kode_barang (mis. BRG01)" required>
        <input type="text" name="nama_barang" placeholder="nama_barang" required>
        <input type="number" name="harga" min="0" placeholder="harga" required>
        <input type="number" name="stok" min="0" placeholder="Stok awal" required>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </form>
    </section>

    <section class="card">
      <h2>Daftar Barang Aktif</h2>
      <table class="table">
        <thead>
          <tr><th>Kode</th><th>Nama</th><th>Stok</th><th>Update Harga & Restock</th><th>Soft Delete</th></tr>
        </thead>
        <tbody>
          <?php foreach ($barangList as $b): ?>
            <tr>
              <td><?= htmlspecialchars($b['kode_barang']) ?></td>
              <td><?= htmlspecialchars($b['nama_barang']) ?></td>
              <td><?= (int)$b['stok'] ?></td>
              <td>
                <form action="../controllers/barang.php" method="post" class="inline-form">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="_method" value="PUT">
                  <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                  <input type="number" name="harga" min="0" value="<?= (int)$b['harga'] ?>" required>
                  <input type="number" name="tambah_stok" min="0" value="0" placeholder="+stok">
                  <button type="submit" class="btn btn-sm btn-primary">Update</button>
                </form>
              </td>
              <td>
                <form action="../controllers/barang.php" method="post" class="inline-form" data-confirm="Arsipkan barang ini?">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="_method" value="DELETE">
                  <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </main>
  <script src="../assets/app.js"></script>
</body>
</html>
