<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_login();

$isAdmin = is_admin();

$tab = (($_GET['tab'] ?? 'aktif') === 'nonaktif') ? 'nonaktif' : 'aktif';

if ($tab === 'nonaktif') {
    $stmt = $pdo->query(
        'SELECT id, kode, nama, harga, stok, is_active, deleted_at
         FROM barang
         WHERE is_active = 0 OR deleted_at IS NOT NULL
         ORDER BY kode ASC, id DESC'
    );
} else {
    $stmt = $pdo->query(
        'SELECT id, kode, nama, harga, stok, is_active, deleted_at
         FROM barang
         WHERE is_active = 1 AND deleted_at IS NULL
         ORDER BY kode ASC, id DESC'
    );
}
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$kodeStmt = $pdo->query('SELECT kode FROM barang');
$maxKodeNum = 0;
foreach ($kodeStmt->fetchAll(PDO::FETCH_COLUMN) as $kodeVal) {
    $kodeStr = trim((string)$kodeVal);
    if (preg_match('/^(\d+)$/', $kodeStr, $m)) {
        $num = (int)$m[1];
        if ($num > $maxKodeNum) {
            $maxKodeNum = $num;
        }
    }
}
$nextKodeId = str_pad((string)($maxKodeNum + 1), 3, '0', STR_PAD_LEFT);

$flashOk  = $_SESSION['flash_ok'] ?? $_SESSION['flash_success'] ?? null;
$flashErr = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_success'], $_SESSION['flash_error']);
$token = csrf_token();

$activeUser = $_SESSION['user'] ?? [];
$activeName = (string)($activeUser['nama_lengkap'] ?? $activeUser['username'] ?? 'Kasir');
$activeRole = $isAdmin ? 'Admin' : 'Kasir';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventaris - Warung Madura</title>
  <link rel="stylesheet" href="../assets/style.css?v=<?= time() ?>">
  <style>
    .inv-add-grid {
      display: grid;
      grid-template-columns: 110px 1.5fr 185px 125px 135px;
      gap: 12px;
      align-items: center;
    }

    .topbar {
      background: transparent !important;
      border-bottom: none !important;
      padding-top: 14px;
      padding-bottom: 6px;
    }
    .topbar-left { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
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
    .role-pill {
      display: inline-flex;
      align-items: center;
      padding: 6px 14px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
      background: var(--black);
      color: var(--white);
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
      padding-left: 16px;
      padding-right: 16px;
    }
    .content .btn-sm {
      padding: 6px 14px;
    }
    .content input,
    .content select {
      background: rgba(255, 255, 255, 0.78);
      border-color: rgba(11, 17, 30, 0.25);
      border-radius: 999px;
      padding: 9px 15px;
    }
    .tab-pill-group {
      display: inline-flex;
      gap: 6px;
      padding: 4px;
      border-radius: 999px;
      background: var(--black);
    }
    .tab-pill-group .btn {
      border-color: transparent;
      background: transparent;
      color: #e4e4e7;
    }
    .tab-pill-group .btn.btn-primary {
      background: var(--red);
      color: var(--white);
    }

    .inv-table {
      border-collapse: separate !important;
      border-spacing: 0 8px !important;
      margin-top: 4px !important;
    }
    .inv-table thead th {
      background: var(--black);
      color: var(--white);
      white-space: nowrap;
      font-size: 13px;
      letter-spacing: .01em;
      padding: 11px 14px;
      border-bottom: none;
    }
    .inv-table thead th:first-child {
      border-top-left-radius: 999px;
      border-bottom-left-radius: 999px;
      padding-left: 18px;
    }
    .inv-table thead th:last-child {
      border-top-right-radius: 999px;
      border-bottom-right-radius: 999px;
      padding-right: 18px;
    }
    .inv-table tbody tr {
      background: transparent;
    }
    .inv-table tbody td {
      vertical-align: middle;
      background: transparent;
      border-top: 1px solid rgba(11, 17, 30, 0.22);
      border-bottom: 1px solid rgba(11, 17, 30, 0.22);
      padding: 10px 12px;
    }
    .inv-table tbody td:first-child {
      border-left: 1px solid rgba(11, 17, 30, 0.22);
      border-top-left-radius: 18px;
      border-bottom-left-radius: 18px;
      padding-left: 16px;
    }
    .inv-table tbody td:last-child {
      border-right: 1px solid rgba(11, 17, 30, 0.22);
      border-top-right-radius: 18px;
      border-bottom-right-radius: 18px;
      padding-right: 16px;
    }
    .inv-restock-box {
      display: inline-flex;
      gap: 6px;
      align-items: center;
    }
    .inv-restock-box input[type="number"] {
      width: 78px;
    }
    .rupiah-wrap {
      position: relative;
      display: flex;
      align-items: center;
    }
    .rupiah-prefix {
      position: absolute;
      left: 14px;
      font-weight: 700;
      color: var(--muted);
      pointer-events: none;
      font-size: 13px;
    }
    .rupiah-input {
      padding-left: 36px !important;
      font-variant-numeric: tabular-nums;
    }

    @media (max-width: 1024px) {
      .inv-add-grid {
        grid-template-columns: 1fr;
      }
      .inv-table thead th,
      .inv-table tbody td,
      .inv-table tbody td:first-child,
      .inv-table tbody td:last-child {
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
      <a href="inventaris.php" class="active">Inventaris</a>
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
      <div class="topbar-left">
        <span class="topbar-title-pill">Manajemen Inventaris</span>
        <span class="role-pill"><?= $isAdmin ? 'Mode Admin' : 'Read-Only (Kasir)' ?></span>
      </div>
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

      <?php if ($isAdmin): ?>
      <section class="card">
        <h3 style="margin-top:0;">Tambah Barang</h3>
        <form action="../controllers/barang.php" method="post" class="inv-add-grid">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="_method" value="CREATE">
          <input type="text" name="kode" value="<?= htmlspecialchars($nextKodeId, ENT_QUOTES, 'UTF-8') ?>" aria-label="ID Barang" required>
          <input type="text" name="nama" placeholder="Nama barang" required>
          <div class="rupiah-wrap">
            <span class="rupiah-prefix">Rp</span>
            <input type="text" inputmode="numeric" name="harga" class="rupiah-input" placeholder="Harga Barang" required>
          </div>
          <input type="number" name="stok" min="0" step="1" placeholder="Stok awal" required>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </form>
      </section>
      <?php endif; ?>

      <section class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:10px;">
          <h3 style="margin:0;"><?= $tab === 'nonaktif' ? 'Daftar Barang Nonaktif' : 'Daftar Barang Aktif' ?></h3>
          <div class="tab-pill-group">
            <a href="inventaris.php?tab=aktif" class="btn btn-sm <?= $tab === 'aktif' ? 'btn-primary' : '' ?>">Barang Aktif</a>
            <a href="inventaris.php?tab=nonaktif" class="btn btn-sm <?= $tab === 'nonaktif' ? 'btn-primary' : '' ?>">Barang Nonaktif</a>
          </div>
        </div>

        <table class="table inv-table">
          <thead>
            <?php if ($tab === 'nonaktif'): ?>
              <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Status</th>
                <?php if ($isAdmin): ?>
                  <th class="no-print">Aksi</th>
                <?php endif; ?>
              </tr>
            <?php elseif ($isAdmin): ?>
              <tr>
                <th style="width:95px;">ID</th>
                <th>Nama Barang</th>
                <th style="width:165px;">Harga</th>
                <th style="width:95px;">Stok</th>
                <th style="width:95px;" class="no-print">Update</th>
                <th style="width:175px;" class="no-print">Restock</th>
                <th style="width:95px;" class="no-print">Hapus</th>
              </tr>
            <?php else: ?>
              <tr>
                <th style="width:95px;">ID</th>
                <th>Nama Barang</th>
                <th style="width:165px;">Harga</th>
                <th style="width:95px;">Stok</th>
                <th style="width:135px;">Akses</th>
              </tr>
            <?php endif; ?>
          </thead>
          <tbody>
            <?php if (empty($items)): ?>
              <tr>
                <td colspan="<?= $tab === 'nonaktif' ? ($isAdmin ? 6 : 5) : ($isAdmin ? 7 : 5) ?>" class="muted" style="text-align:center;">
                  Tidak ada data barang pada tab ini.
                </td>
              </tr>
            <?php endif; ?>

            <?php foreach ($items as $b): ?>
              <?php
                $isNonaktif = (!empty($b['deleted_at']) || (int)($b['is_active'] ?? 1) === 0);
                $formId = 'upd-' . (int)$b['id'];
              ?>
              <?php if ($tab === 'nonaktif' || $isNonaktif): ?>
                <tr>
                  <td><?= htmlspecialchars((string)$b['kode'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars((string)$b['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td>Rp <?= number_format((float)$b['harga'], 0, ',', '.') ?></td>
                  <td><?= (int)$b['stok'] ?></td>
                  <td>Nonaktif</td>
                  <?php if ($isAdmin): ?>
                    <td class="no-print">
                      <form action="../controllers/barang.php" method="post" class="inline-form"
                            onsubmit="return confirm('Aktifkan kembali barang ini?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="_method" value="RESTORE">
                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-success">Restore</button>
                      </form>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php elseif (!$isAdmin): ?>
                <tr>
                  <td><?= htmlspecialchars((string)$b['kode'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><strong><?= htmlspecialchars((string)$b['nama'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                  <td>Rp <?= number_format((float)$b['harga'], 0, ',', '.') ?></td>
                  <td><strong><?= (int)$b['stok'] ?></strong></td>
                  <td><span class="muted">Read-Only</span></td>
                </tr>
              <?php else: ?>
                <tr>
                  <td>
                    <form id="<?= $formId ?>" action="../controllers/barang.php" method="post">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="_method" value="UPDATE">
                      <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    </form>
                    <input type="text" name="kode" form="<?= $formId ?>"
                           value="<?= htmlspecialchars((string)$b['kode'], ENT_QUOTES, 'UTF-8') ?>" required>
                  </td>
                  <td>
                    <input type="text" name="nama" form="<?= $formId ?>"
                           value="<?= htmlspecialchars((string)$b['nama'], ENT_QUOTES, 'UTF-8') ?>" required>
                  </td>
                  <td>
                    <div class="rupiah-wrap">
                      <span class="rupiah-prefix">Rp</span>
                      <input type="text" inputmode="numeric" name="harga" form="<?= $formId ?>" class="rupiah-input"
                             value="<?= number_format((float)$b['harga'], 0, ',', '.') ?>" required>
                    </div>
                  </td>
                  <td>
                    <strong><?= (int)$b['stok'] ?></strong>
                  </td>
                  <td class="no-print">
                    <button type="submit" form="<?= $formId ?>" class="btn btn-sm btn-primary">Update</button>
                  </td>
                  <td class="no-print">
                    <form action="../controllers/barang.php" method="post" class="inv-restock-box">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="_method" value="RESTOCK">
                      <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                      <input type="number" name="tambah_stok" min="1" placeholder="+stok" required>
                      <button type="submit" class="btn btn-sm">Restok</button>
                    </form>
                  </td>
                  <td class="no-print">
                    <form action="../controllers/barang.php" method="post" class="inline-form"
                          onsubmit="return confirm('Nonaktifkan barang ini? Riwayat transaksi tetap aman.');">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="_method" value="DELETE">
                      <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                  </td>
                </tr>
              <?php endif; ?>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>
    </main>
  </div>
</div>

<script>
  const formatRibuan = (digits) => digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

  document.querySelectorAll('.rupiah-input').forEach((input) => {
    const syncFormat = () => {
      const digits = input.value.replace(/\D/g, '');
      input.value = digits ? formatRibuan(digits) : '';
    };
    syncFormat();
    input.addEventListener('input', syncFormat);
    input.addEventListener('change', syncFormat);
  });

  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', () => {
      form.querySelectorAll('.rupiah-input').forEach((el) => {
        el.value = el.value.replace(/\D/g, '');
      });
      if (form.id) {
        document.querySelectorAll(`.rupiah-input[form="${form.id}"]`).forEach((el) => {
          el.value = el.value.replace(/\D/g, '');
        });
      }
    });
  });
</script>
</body>
</html>
