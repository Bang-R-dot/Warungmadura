<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_login();

$trxIdParam = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$notaParam  = trim((string)($_GET['nota'] ?? ''));

if ($trxIdParam && $trxIdParam > 0) {
    $stmt = $pdo->prepare('SELECT * FROM transaksi WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $trxIdParam]);
    $trx = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif ($notaParam !== '') {
    $stmt = $pdo->prepare('SELECT * FROM transaksi WHERE no_nota = :nota LIMIT 1');
    $stmt->execute(['nota' => $notaParam]);
    $trx = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif (!empty($_SESSION['last_nota'])) {
    $stmt = $pdo->prepare('SELECT * FROM transaksi WHERE no_nota = :nota LIMIT 1');
    $stmt->execute(['nota' => (string)$_SESSION['last_nota']]);
    $trx = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
    $trx = $pdo->query('SELECT * FROM transaksi ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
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
    $details = $stmtDet->fetchAll(PDO::FETCH_ASSOC);
    foreach ($details as $d) {
        $totalQty += (int)$d['qty'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Struk <?= htmlspecialchars((string)($trx['no_nota'] ?? 'Transaksi'), ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="../assets/style.css?v=<?= time() ?>">
  <style>
    .struk-page {
      min-height: 100vh;
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 28px 18px;
      z-index: 1;
    }
    .struk-page::before {
      content: "";
      position: fixed;
      inset: 0;
      background: url("../assets/jaali-bg.jpg") repeat;
      background-size: 320px auto;
      filter: brightness(0.42) contrast(1.3);
      opacity: 0.22;
      pointer-events: none;
      z-index: 0;
    }
    .struk-page::after {
      content: "";
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 420px;
      height: 420px;
      background: url("../assets/warung-madura-logo.png") center / contain no-repeat;
      opacity: 0.14;
      pointer-events: none;
      z-index: 0;
    }
    .struk-wrap {
      position: relative;
      z-index: 2;
      width: 100%;
      max-width: 420px;
    }
    .box {
      font-family: "Courier New", monospace;
      background: rgba(255, 255, 255, 0.88);
      backdrop-filter: blur(8px);
      padding: 24px 22px;
      border-radius: 24px;
      border: 1.5px solid rgba(11, 17, 30, 0.28);
      box-shadow: 0 14px 32px rgba(11, 17, 30, 0.14);
      color: var(--black);
    }
    .center { text-align: center; }
    .struk-logo {
      width: 54px;
      height: 54px;
      object-fit: contain;
      display: block;
      margin: 0 auto 6px;
    }
    hr { border: 0; border-top: 1.5px dashed rgba(11, 17, 30, 0.35); margin: 12px 0; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { padding: 4px 0; }
    th:last-child, td:last-child { text-align: right; }
    .row { display: flex; justify-content: space-between; font-weight: 800; font-size: 15px; margin-top: 6px; color: var(--red); }
    .btns {
      margin-top: 16px;
      display: flex;
      gap: 10px;
      justify-content: center;
      flex-wrap: wrap;
    }
    .btns a, .btns button {
      padding: 10px 18px;
      border-radius: 999px;
      border: 1.5px solid var(--black);
      background: var(--black);
      color: var(--white);
      text-decoration: none;
      cursor: pointer;
      font-weight: 700;
      font-size: 13.5px;
      white-space: nowrap;
    }
    .btns .btn-red { background: var(--red); border-color: var(--red); color: var(--white); }
    .btns .btn-red:hover { background: var(--red-dark); border-color: var(--red-dark); }
    .btns .alt { background: rgba(255, 255, 255, 0.88); color: var(--black); }

    @media print {
      .no-print, .btns, .struk-page::before, .struk-page::after { display: none !important; }
      .struk-page { min-height: auto; padding: 0; background: #fff; display: block; }
      .struk-wrap { max-width: 100%; }
      .box {
        background: #fff;
        backdrop-filter: none;
        box-shadow: none;
        border: 1px dashed #333;
        border-radius: 0;
        max-width: 380px;
        margin: 0 auto;
      }
    }
  </style>
</head>
<body>
  <div class="struk-page">
    <div class="struk-wrap">
      <div class="box">
        <div class="center">
          <img src="../assets/warung-madura-logo.png" alt="Logo" class="struk-logo">
          <strong>WARUNG MADURA</strong><br>
          <small>Struk Pembayaran</small>
        </div>
        <hr>
        <?php if (!$trx): ?>
          <p class="center">Belum ada transaksi.</p>
        <?php else: ?>
          <div>No. Nota : <?= htmlspecialchars((string)$trx['no_nota'], ENT_QUOTES, 'UTF-8') ?></div>
          <div>Kasir    : <?= htmlspecialchars((string)$trx['kasir'], ENT_QUOTES, 'UTF-8') ?></div>
          <div>Metode   : <?= htmlspecialchars((string)$trx['metode_bayar'], ENT_QUOTES, 'UTF-8') ?></div>
          <div>Tanggal  : <?= htmlspecialchars((string)$trx['created_at'], ENT_QUOTES, 'UTF-8') ?></div>
          <hr>
          <table>
            <thead><tr><th>Barang</th><th>Qty</th><th>Subtotal</th></tr></thead>
            <tbody>
              <?php foreach ($details as $d): ?>
                <tr>
                  <td><?= htmlspecialchars((string)($d['nama'] ?? 'Barang'), ENT_QUOTES, 'UTF-8') ?></td>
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

      <div class="btns no-print">
        <button type="button" id="btnCetakStruk" onclick="window.print()">Cetak Struk</button>
        <a href="index.php?clear=1" class="btn-red">Kembali ke Kasir</a>
        <a href="riwayat.php" class="alt">Riwayat</a>
      </div>
    </div>
  </div>
</body>
</html>
