<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$barangList = $pdo->query('SELECT id, kode_barang , nama_barang, harga, stok FROM barang ORDER BY nama_barang ASC')->fetchAll();
$barangMap = [];
foreach ($barangList as $b) {
    $barangMap[$b['id']] = $b;
}

$cart = $_SESSION['cart'] ?? [];
$totalKeranjang = 0;
$usdRate = fetch_usd_idr_rate();

$flashOk = $_SESSION['flash_ok'] ?? null;
$flashErr = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kasir - Warung Madura POS</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <nav class="navbar no-print">
    <span class="brand">Warung Madura POS</span>
    <div class="nav-links">
      <a href="index.php" class="active">Kasir</a>
      <a href="inventaris.php">Inventaris</a>
      <a href="riwayat.php">Riwayat</a>
      <form action="../controllers/auth.php" method="post" class="inline-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="aksi" value="logout">
        <button type="submit" class="btn btn-sm btn-outline">Logout</button>
      </form>
    </div>
  </nav>

  <main class="container">
    <?php if ($flashOk): ?><div class="alert alert-ok"><?= htmlspecialchars($flashOk) ?></div><?php endif; ?>
    <?php if ($flashErr): ?><div class="alert alert-error"><?= htmlspecialchars($flashErr) ?></div><?php endif; ?>

    <section class="card">
      <h2>Transaksi Kasir</h2>
      <p class="muted">Kasir aktif: <strong><?= htmlspecialchars($_SESSION['user']['nama_lengkap']) ?></strong></p>

      <form action="../controllers/transaksi.php" method="post" class="grid-form" data-validate="cart">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="aksi" value="add">
        <select name="barang_id" required>
          <option value="">Pilih barang</option>
          <?php foreach ($barangList as $b): ?>
            <option value="<?= (int)$b['id'] ?>">
              <?= htmlspecialchars($b['kode_barang'] . ' - ' . $b['nama_barang']) ?> (Stok: <?= (int)$b['stok'] ?>, Rp <?= number_format((int)$b['harga'], 0, ',', '.') ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <input type="number" name="qty" min="1" value="1" required>
        <button type="submit" class="btn btn-primary">Tambah</button>
      </form>

      <table class="table">
        <thead>
          <tr><th>Barang</th><th>Harga</th><th>Qty</th><th>Subtotal</th><th class="no-print">Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach ($cart as $bid => $qty): ?>
            <?php if (!isset($barangMap[$bid])) continue; ?>
            <?php $item = $barangMap[$bid]; $sub = $item['harga'] * $qty; $totalKeranjang += $sub; ?>
            <tr>
              <td><?= htmlspecialchars($item['nama_barang']) ?></td>
              <td>Rp <?= number_format((int)$item['harga'], 0, ',', '.') ?></td>
              <td><?= (int)$qty ?></td>
              <td>Rp <?= number_format((int)$sub, 0, ',', '.') ?></td>
              <td class="no-print">
                <form action="../controllers/transaksi.php" method="post" class="inline-form">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="aksi" value="remove">
                  <input type="hidden" name="barang_id" value="<?= (int)$bid ?>">
                  <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div class="checkout-box">
        <div>
          <strong>Total: Rp <?= number_format($totalKeranjang, 0, ',', '.') ?></strong>
          <div class="muted">
            <?php if ($usdRate): ?>
              Estimasi USD: ~$<?= number_format($totalKeranjang / $usdRate, 2) ?> (kurs Frankfurter API)
            <?php else: ?>
              Kurs eksternal sedang tidak tersedia (fallback aktif).
            <?php endif; ?>
          </div>
        </div>

        <form action="../controllers/transaksi.php" method="post" class="inline-form" data-validate="checkout">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="checkout">
          <select name="metode_bayar">
            <option value="Cash">Cash</option>
            <option value="QRIS">QRIS</option>
          </select>
          <button type="submit" class="btn btn-success">Selesaikan transaksi</button>
          <button type="button" onclick="window.print()" class="btn btn-outline no-print">Cetak struk</button>
        </form>
      </div>
    </section>
  </main>
  <script src="../assets/app.js"></script>
</body>
</html>
