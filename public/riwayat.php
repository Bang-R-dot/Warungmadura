<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$rows = $pdo->query("
  SELECT t.id, t.no_nota, t.nama_kasir, t.metode_pembayaran, t.total_bayar, t.created_at,
         GROUP_CONCAT(CONCAT(b.nama_barang, ' (x', d.qty, ')') SEPARATOR ', ') AS items
  FROM transaksi t
  LEFT JOIN detail_transaksi d ON d.transaksi_id = t.id
  LEFT JOIN barang b ON b.id = d.barang_id
  GROUP BY t.id
  ORDER BY t.id DESC
  ")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat Transaksi - Warung Madura POS</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <nav class="navbar">
    <span class="brand">Warung Madura POS</span>
    <div class="nav-links">
      <a href="index.php">Kasir</a>
      <a href="inventaris.php">Inventaris</a>
      <a href="riwayat.php" class="active">Riwayat</a>
    </div>
  </nav>

  <main class="container">
    <section class="card">
      <h2>Riwayat Transaksi</h2>
      <table class="table">
        <thead>
          <tr><th>Nota</th><th>Tanggal</th><th>Kasir</th><th>Metode</th><th>Item</th><th>Total</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['no_nota']) ?></td>
              <td><?= htmlspecialchars($r['created_at']) ?></td>
              <td><?= htmlspecialchars($r['nama_kasir']) ?></td>
              <td><?= htmlspecialchars($r['metode_pembayaran']) ?></td>
              <td><?= htmlspecialchars($r['items'] ?? '-') ?></td>
              <td>Rp <?= number_format((int)$r['total_bayar'], 0, ',', '.') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </main>
</body>
</html>
