<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$notaParam = trim((string)($_GET['nota'] ?? ($_SESSION['last_nota'] ?? '')));

if ($notaParam !== '') {
    $stmt = $pdo->prepare('SELECT * FROM transaksi WHERE no_nota = :nota LIMIT 1');
    $stmt->execute(['nota' => $notaParam]);
    $trx = $stmt->fetch();
} else {
    $trx = $pdo->query('SELECT * FROM transaksi ORDER BY id DESC LIMIT 1')->fetch();
}

$details = [];
$totalQty = 0;
if ($trx) {
    $stmtDet = $pdo->prepare(
        'SELECT d.qty, d.harga_satuan, d.subtotal, b.nama
         FROM detail_transaksi d
         LEFT JOIN barang b ON b.id = d.barang_id
         WHERE d.transaksi_id = :tid
         ORDER BY d.id ASC'
    );
    $stmtDet->execute(['tid' => (int)$trx['id']]);
    $details = $stmtDet->fetchAll();
    foreach ($details as $d) {
        $totalQty += (int)$d['qty'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Struk <?= htmlspecialchars((string)($trx['no_nota'] ?? 'Transaksi')) ?></title>
  <style>
    body { font-family: "Courier New", monospace; background: #f4f4f5; padding: 24px; color: #111; }
    .box { max-width: 380px; margin: 0 auto; background: #fff; padding: 20px; border: 1px dashed #333; }
    .center { text-align: center; }
    hr { border: 0; border-top: 1px dashed #333; margin: 10px 0; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th:last-child, td:last-child { text-align: right; }
    .row { display: flex; justify-content: space-between; font-weight: bold; margin-top: 6px; }
    .btns { max-width: 460px; margin: 14px auto 0; display: flex; gap: 8px; justify-content: center; flex-wrap: nowrap; }
    .btns a, .btns button { padding: 10px 14px; border-radius: 7px; border: 1px solid #111; background: #111; color: #fff; text-decoration: none; cursor: pointer; font-weight: 600; white-space: nowrap; }
    .btns .btn-red { background: #b91c1c; border-color: #b91c1c; color: #fff; }
    .btns .alt { background: #fff; color: #111; }
    @media print { .btns { display: none; } body { background: #fff; padding: 0; } .box { border: none; } }
  </style>
</head>
<body>
  <div class="box">
    <div class="center"><strong>WARUNG MADURA</strong><br><small>Struk Pembayaran</small></div>
    <hr>
    <?php if (!$trx): ?>
      <p class="center">Belum ada transaksi.</p>
    <?php else: ?>
      <div>No. Nota : <?= htmlspecialchars((string)$trx['no_nota']) ?></div>
      <div>Kasir    : <?= htmlspecialchars((string)$trx['kasir']) ?></div>
      <div>Metode   : <?= htmlspecialchars((string)$trx['metode_bayar']) ?></div>
      <div>Tanggal  : <?= htmlspecialchars((string)$trx['created_at']) ?></div>
      <hr>
      <table>
        <thead><tr><th>Barang</th><th>Qty</th><th>Subtotal</th></tr></thead>
        <tbody>
          <?php foreach ($details as $d): ?>
            <tr>
              <td><?= htmlspecialchars((string)($d['nama'] ?? 'Barang')) ?></td>
              <td><?= (int)$d['qty'] ?></td>
              <td>Rp <?= number_format((int)$d['subtotal'], 0, ',', '.') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <hr>
      <div>Total Barang : <?= (int)$totalQty ?> pcs</div>
      <div class="row"><span>TOTAL</span><span>Rp <?= number_format((int)$trx['total'], 0, ',', '.') ?></span></div>
      <?php if (($trx['metode_bayar'] ?? '') === 'QRIS' && file_exists(dirname(__DIR__) . '/assets/qris.png')): ?>
        <hr>
        <div class="center">
          <small>Scan QRIS</small><br>
          <img src="../assets/qris.png" alt="QRIS" style="max-width:150px;margin-top:6px;">
        </div>
      <?php endif; ?>
      <hr>
      <div class="center"><strong>Terima kasih telah berbelanja!</strong></div>
    <?php endif; ?>
  </div>
  <div class="btns">
    <button type="button" onclick="window.print()">Cetak Ulang</button>
    <a href="index.php?t=<?= time() ?>" class="btn-red">Kembali ke Kasir</a>
    <a href="riwayat.php" class="alt">Riwayat</a>
  </div>
</body>
</html>
