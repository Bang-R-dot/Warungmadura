<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_login();

if (isset($_GET['clear'])) {
    unset($_SESSION['flash_ok'], $_SESSION['flash_success'], $_SESSION['flash_error']);
    header('Location: index.php');
    exit;
}

$stmt = $pdo->query(
    'SELECT id, kode, nama, harga, stok
     FROM barang
     WHERE is_active = 1 AND deleted_at IS NULL AND stok > 0
     ORDER BY kode ASC, nama ASC'
);
$barangList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cart = $_SESSION['cart'] ?? [];
$totalBelanja = 0;
foreach ($cart as $row) {
    $harga = (float)($row['harga'] ?? 0);
    $qty   = (int)($row['qty'] ?? 0);
    $totalBelanja += ($harga * $qty);
}

$flashOk  = $_SESSION['flash_ok'] ?? $_SESSION['flash_success'] ?? null;
$flashErr = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_success'], $_SESSION['flash_error']);

$token = csrf_token();

$activeUser = $_SESSION['user'] ?? [];
$activeName = (string)($activeUser['nama_lengkap'] ?? $activeUser['username'] ?? 'Kasir');
$activeRole = is_admin() ? 'Admin' : 'Kasir';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kasir - Warung Madura</title>
  <link rel="stylesheet" href="../assets/style.css?v=<?= time() ?>">
  <style>
    .topbar {
      background: transparent !important;
      border-bottom: none !important;
      padding-top: 14px;
      padding-bottom: 6px;
    }
    .topbar-title-pill {
      display: inline-flex;
      align-items: center;
      padding: 8px 20px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.24);
      border: 1px solid rgba(11, 17, 30, 0.25);
      backdrop-filter: blur(8px);
      color: var(--black);
      font-weight: 700;
      letter-spacing: .01em;
    }
    .topbar .btn-logout-pill {
      background: var(--red);
      color: var(--white);
      border: 1px solid rgba(11, 17, 30, 0.25);
      border-radius: 999px;
      padding: 8px 18px;
      font-weight: 700;
    }
    .topbar .btn-logout-pill:hover {
      background: var(--red-dark);
    }

    .content .card {
      background: transparent;
      border-color: rgba(11, 17, 30, 0.25);
      border-radius: 24px;
    }
    .content .alert {
      border-radius: 999px;
      padding: 12px 20px;
      box-shadow: 0 8px 20px rgba(11, 17, 30, .08);
    }
    .content .btn {
      border-radius: 999px;
      padding-left: 18px;
      padding-right: 18px;
    }
    .content .btn-sm {
      padding: 6px 14px;
    }
    .content input,
    .content select {
      background: rgba(255, 255, 255, 0.78);
      border-color: rgba(11, 17, 30, 0.25);
      border-radius: 999px;
      padding: 9px 16px;
    }

    .kasir-add-grid {
      display: grid;
      grid-template-columns: 1.8fr 140px 220px;
      gap: 12px;
      align-items: center;
      margin-bottom: 16px;
    }

    .kasir-table {
      border-collapse: separate !important;
      border-spacing: 0 8px !important;
      margin-top: 4px !important;
    }
    .kasir-table thead th {
      background: var(--black);
      color: var(--white);
      white-space: nowrap;
      font-size: 13px;
      letter-spacing: .01em;
      padding: 11px 16px;
      border-bottom: none;
    }
    .kasir-table thead th:first-child {
      border-top-left-radius: 999px;
      border-bottom-left-radius: 999px;
      padding-left: 20px;
    }
    .kasir-table thead th:last-child {
      border-top-right-radius: 999px;
      border-bottom-right-radius: 999px;
      padding-right: 20px;
    }
    .kasir-table tbody tr {
      background: transparent;
    }
    .kasir-table tbody td {
      vertical-align: middle;
      background: transparent;
      border-top: 1px solid rgba(11, 17, 30, 0.22);
      border-bottom: 1px solid rgba(11, 17, 30, 0.22);
      padding: 11px 16px;
    }
    .kasir-table tbody td:first-child {
      border-left: 1px solid rgba(11, 17, 30, 0.22);
      border-top-left-radius: 18px;
      border-bottom-left-radius: 18px;
      padding-left: 20px;
    }
    .kasir-table tbody td:last-child {
      border-right: 1px solid rgba(11, 17, 30, 0.22);
      border-top-right-radius: 18px;
      border-bottom-right-radius: 18px;
      padding-right: 20px;
    }

    .kasir-checkout-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
      margin-top: 18px;
      padding-top: 6px;
    }
    .kasir-total-label {
      font-size: 13px;
      color: var(--muted);
      margin-bottom: 2px;
    }
    .kasir-total-value {
      font-size: 30px;
      font-weight: 800;
      color: var(--red);
      font-variant-numeric: tabular-nums;
      line-height: 1.1;
    }
    .kasir-pay-group {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }
    .pay-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 9px 16px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.78);
      border: 1px solid rgba(11, 17, 30, 0.25);
      font-weight: 600;
      cursor: pointer;
    }
    .pay-pill input[type="radio"] {
      margin: 0;
      accent-color: #2563eb;
    }

    @media (max-width: 900px) {
      .kasir-add-grid {
        grid-template-columns: 1fr;
      }
      .kasir-table thead th,
      .kasir-table tbody td,
      .kasir-table tbody td:first-child,
      .kasir-table tbody td:last-child {
        border-radius: 14px;
      }
    }
  </style>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar no-print">
    <div class="sidebar-brand">
      <img src="../assets/warung-madura-logo.png" alt="Logo">
      <div>
        <strong>WARUNG MADURA</strong>
        <div class="muted">Panel Kasir</div>
      </div>
    </div>
    <div class="sidebar-section">Menu Utama</div>
    <nav class="sidebar-nav">
      <a href="index.php" class="active">Kasir</a>
      <a href="inventaris.php">Inventaris</a>
      <a href="riwayat.php">Riwayat</a>
      <a href="pegawai.php">Pegawai</a>
    </nav>
    <div class="sidebar-footer">
      <div class="muted"><?= htmlspecialchars($activeRole, ENT_QUOTES, 'UTF-8') ?></div>
      <strong><?= htmlspecialchars($activeName, ENT_QUOTES, 'UTF-8') ?></strong>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar no-print">
      <span class="topbar-title-pill">Transaksi Kasir</span>
      <form action="../controllers/auth.php" method="post" class="inline-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="aksi" value="logout">
        <button type="submit" class="btn btn-sm btn-logout-pill">Logout</button>
      </form>
    </header>

    <main class="content">
      <?php if ($flashOk): ?>
        <div class="alert alert-ok"><span class="alert-icon">✓</span><span><?= htmlspecialchars((string)$flashOk, ENT_QUOTES, 'UTF-8') ?></span></div>
      <?php endif; ?>
      <?php if ($flashErr): ?>
        <div class="alert alert-error"><span class="alert-icon">!</span><span><?= htmlspecialchars((string)$flashErr, ENT_QUOTES, 'UTF-8') ?></span></div>
      <?php endif; ?>

      <section class="card">
        <h3 style="margin-top:0;">Input Barang</h3>

        <form action="../controllers/transaksi.php" method="post" class="kasir-add-grid">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="aksi" value="add_item">
          <select name="barang_id" required>
            <option value="">-- Pilih barang --</option>
            <?php foreach ($barangList as $brg): ?>
              <option value="<?= (int)$brg['id'] ?>">
                <?= htmlspecialchars((string)$brg['kode'], ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars((string)$brg['nama'], ENT_QUOTES, 'UTF-8') ?> (Rp <?= number_format((float)$brg['harga'], 0, ',', '.') ?> | Stok: <?= (int)$brg['stok'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <input type="number" name="qty" min="1" value="1" required>
          <button type="submit" class="btn btn-primary">Tambah</button>
        </form>

        <table class="table kasir-table">
          <thead>
            <tr>
              <th>Barang</th>
              <th>Harga</th>
              <th>Qty</th>
              <th>Subtotal</th>
              <th style="width:120px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($cart)): ?>
              <tr>
                <td colspan="5" class="muted" style="text-align:center;">Keranjang masih kosong.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($cart as $key => $row): ?>
                <?php
                  $harga = (float)($row['harga'] ?? 0);
                  $qty   = (int)($row['qty'] ?? 0);
                  $sub   = $harga * $qty;
                  $itemId = (int)($row['id'] ?? $key);
                ?>
                <tr>
                  <td><?= htmlspecialchars((string)($row['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                  <td>Rp <?= number_format($harga, 0, ',', '.') ?></td>
                  <td><?= $qty ?></td>
                  <td>Rp <?= number_format($sub, 0, ',', '.') ?></td>
                  <td>
                    <form action="../controllers/transaksi.php" method="post" class="inline-form">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="aksi" value="remove_item">
                      <input type="hidden" name="barang_id" value="<?= $itemId ?>">
                      <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>

        <form action="../controllers/transaksi.php" method="post" class="kasir-checkout-bar">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="aksi" value="checkout">
          <div>
            <div class="kasir-total-label">Total Belanja</div>
            <div class="kasir-total-value">Rp <?= number_format($totalBelanja, 0, ',', '.') ?></div>
          </div>

          <div class="kasir-pay-group">
            <label class="pay-pill">
              <input type="radio" name="metode" value="Cash" checked>
              <span>Cash</span>
            </label>
            <label class="pay-pill">
              <input type="radio" name="metode" value="QRIS">
              <span>QRIS</span>
            </label>
            <button type="submit" class="btn" style="background:var(--black);color:var(--white);border-color:var(--black);">
              Selesaikan Transaksi
            </button>
          </div>
        </form>
      </section>
    </main>
  </div>
</div>
<script>
  if (window.performance && performance.navigation && performance.navigation.type === 2) {
    window.location.reload();
  }
</script>
</body>
</html>
