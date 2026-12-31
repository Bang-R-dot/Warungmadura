<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_login();

$cols = $pdo->query('SHOW COLUMNS FROM transaksi')->fetchAll(PDO::FETCH_COLUMN);
$colsSet = array_flip($cols);

$fkCol = null;
foreach (['user_id', 'kasir_id', 'pegawai_id'] as $candidate) {
    if (isset($colsSet[$candidate])) {
        $fkCol = $candidate;
        break;
    }
}

$metodeExpr = isset($colsSet['metode_bayar'])
    ? 't.metode_bayar'
    : (isset($colsSet['metode']) ? 't.metode' : "'Cash'");

$notaExpr = isset($colsSet['no_nota'])
    ? 't.no_nota'
    : "CONCAT('TRX-', t.id)";

$waktuExpr = isset($colsSet['created_at'])
    ? 't.created_at'
    : (isset($colsSet['tanggal']) ? 't.tanggal' : 'NOW()');

if ($fkCol !== null) {
    $sql = "SELECT t.id,
                   {$notaExpr} AS no_nota,
                   {$metodeExpr} AS metode_bayar,
                   t.total,
                   {$waktuExpr} AS created_at,
                   COALESCE(u.nama_lengkap, 'Kasir') AS nama_kasir
            FROM transaksi t
            LEFT JOIN users u ON u.id = t.{$fkCol}
            ORDER BY t.id DESC
            LIMIT 200";
} elseif (isset($colsSet['kasir'])) {
    $sql = "SELECT t.id,
                   {$notaExpr} AS no_nota,
                   {$metodeExpr} AS metode_bayar,
                   t.total,
                   {$waktuExpr} AS created_at,
                   COALESCE(t.kasir, 'Kasir') AS nama_kasir
            FROM transaksi t
            ORDER BY t.id DESC
            LIMIT 200";
} else {
    $sql = "SELECT t.id,
                   {$notaExpr} AS no_nota,
                   {$metodeExpr} AS metode_bayar,
                   t.total,
                   {$waktuExpr} AS created_at,
                   'Kasir' AS nama_kasir
            FROM transaksi t
            ORDER BY t.id DESC
            LIMIT 200";
}

$rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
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
  <title>Riwayat - Warung Madura</title>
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
    .content .btn {
      border-radius: 999px;
      padding-left: 16px;
      padding-right: 16px;
    }
    .content .btn-sm {
      padding: 6px 14px;
    }

    .pay-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 12px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
      background: rgba(255, 255, 255, 0.78);
      border: 1px solid rgba(11, 17, 30, 0.18);
      color: var(--black);
    }

    .riwayat-table {
      border-collapse: separate !important;
      border-spacing: 0 8px !important;
      margin-top: 4px !important;
    }
    .riwayat-table thead th {
      background: var(--black);
      color: var(--white);
      white-space: nowrap;
      font-size: 13px;
      letter-spacing: .01em;
      padding: 11px 16px;
      border-bottom: none;
    }
    .riwayat-table thead th:first-child {
      border-top-left-radius: 999px;
      border-bottom-left-radius: 999px;
      padding-left: 20px;
    }
    .riwayat-table thead th:last-child {
      border-top-right-radius: 999px;
      border-bottom-right-radius: 999px;
      padding-right: 20px;
    }
    .riwayat-table tbody tr {
      background: transparent;
    }
    .riwayat-table tbody td {
      vertical-align: middle;
      background: transparent;
      border-top: 1px solid rgba(11, 17, 30, 0.22);
      border-bottom: 1px solid rgba(11, 17, 30, 0.22);
      padding: 11px 16px;
      font-variant-numeric: tabular-nums;
    }
    .riwayat-table tbody td:first-child {
      border-left: 1px solid rgba(11, 17, 30, 0.22);
      border-top-left-radius: 18px;
      border-bottom-left-radius: 18px;
      padding-left: 20px;
    }
    .riwayat-table tbody td:last-child {
      border-right: 1px solid rgba(11, 17, 30, 0.22);
      border-top-right-radius: 18px;
      border-bottom-right-radius: 18px;
      padding-right: 20px;
    }

    @media (max-width: 900px) {
      .riwayat-table thead th,
      .riwayat-table tbody td,
      .riwayat-table tbody td:first-child,
      .riwayat-table tbody td:last-child {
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
      <a href="index.php">Kasir</a>
      <a href="inventaris.php">Inventaris</a>
      <a href="riwayat.php" class="active">Riwayat</a>
      <a href="pegawai.php">Pegawai</a>
    </nav>
    <div class="sidebar-footer">
      <div class="muted"><?= htmlspecialchars($activeRole, ENT_QUOTES, 'UTF-8') ?></div>
      <strong><?= htmlspecialchars($activeName, ENT_QUOTES, 'UTF-8') ?></strong>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar no-print">
      <span class="topbar-title-pill">Riwayat Transaksi</span>
      <form action="../controllers/auth.php" method="post" class="inline-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="aksi" value="logout">
        <button type="submit" class="btn btn-sm btn-logout-pill">Logout</button>
      </form>
    </header>

    <main class="content">
      <section class="card">
        <table class="table riwayat-table">
          <thead>
            <tr>
              <th>No. Nota</th>
              <th>Kasir</th>
              <th>Metode</th>
              <th>Total</th>
              <th>Waktu</th>
              <th style="width:130px;">Struk</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr>
                <td colspan="6" class="muted" style="text-align:center;">Belum ada transaksi.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><strong><?= htmlspecialchars((string)$r['no_nota'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                  <td><?= htmlspecialchars((string)($r['nama_kasir'] ?? 'Kasir'), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><span class="pay-badge"><?= htmlspecialchars((string)$r['metode_bayar'], ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td>Rp <?= number_format((float)$r['total'], 0, ',', '.') ?></td>
                  <td><?= htmlspecialchars((string)$r['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <a href="struk.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline">Lihat Struk</a>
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