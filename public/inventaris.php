<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$barangList = $pdo->query(
    'SELECT id, kode, nama, harga, stok
     FROM barang
     WHERE is_active = 1
     ORDER BY kode ASC'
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
  <title>Inventaris - Warung Madura</title>
  <link rel="stylesheet" href="../assets/style.css?v=<?= time() ?>">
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
      <a href="inventaris.php" class="active">Inventaris</a>
      <a href="riwayat.php">Riwayat</a>
      <a href="pegawai.php">Pegawai</a>
    </nav>
    <div class="sidebar-footer">
      <div class="muted" style="color:#d4d4d8;">Kasir Aktif:</div>
      <strong><?= htmlspecialchars($_SESSION['user']['nama_lengkap'] ?? '') ?></strong>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar">
      <strong>Manajemen Inventaris</strong>
      <form action="../controllers/auth.php" method="post" class="inline-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="aksi" value="logout">
        <button type="submit" class="btn btn-sm btn-danger">Logout</button>
      </form>
    </header>

    <main class="content">
      <?php if ($flashOk): ?>
        <div class="alert alert-ok"><span class="alert-icon">&#10003;</span><span><?= htmlspecialchars($flashOk) ?></span></div>
      <?php endif; ?>
      <?php if ($flashErr): ?>
        <div class="alert alert-error"><span class="alert-icon">&#10005;</span><span><?= htmlspecialchars($flashErr) ?></span></div>
      <?php endif; ?>

      <section class="card">
        <h3 style="margin-top:0;">Tambah Barang</h3>
        <form action="../controllers/barang.php" method="post" class="grid-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="_method" value="POST">
          <input type="text" name="kode" placeholder="Kode (3 angka, mis. 001)" pattern="\d{3}" maxlength="3" inputmode="numeric" title="Harus tepat 3 angka, contoh: 001" required>
          <input type="text" name="nama" placeholder="Nama barang" required>
          <input type="text" name="harga" class="input-rupiah" placeholder="Harga (mis. Rp 34.000)" required>
          <input type="number" name="stok" min="0" placeholder="Stok awal" required>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </form>
      </section>

      <section class="card">
        <h3 style="margin-top:0;">Daftar Barang Aktif</h3>
        <table class="table">
          <thead>
            <tr>
              <th>Update Barang (Kode, Nama, Harga, Stok)</th>
              <th>Restock (+Stok)</th>
              <th>Hapus</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($barangList as $b): ?>
              <tr>
                <td>
                  <form action="../controllers/barang.php" method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="mode" value="update">
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    <input type="text" name="kode" value="<?= htmlspecialchars((string)$b['kode']) ?>" pattern="\d{3}" maxlength="3" inputmode="numeric" title="Kode 3 angka" required style="max-width:74px;">
                    <input type="text" name="nama" value="<?= htmlspecialchars((string)$b['nama']) ?>" placeholder="Nama barang" required style="max-width:155px;">
                    <input type="text" name="harga" class="input-rupiah" value="Rp <?= number_format((int)$b['harga'], 0, ',', '.') ?>" placeholder="Harga" required style="max-width:130px;">
                    <input type="number" name="stok" min="0" value="<?= (int)$b['stok'] ?>" placeholder="Stok" required style="max-width:85px;">
                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                  </form>
                </td>
                <td>
                  <form action="../controllers/barang.php" method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="mode" value="restock">
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                    <input type="number" name="tambah_stok" min="1" placeholder="+stok" required style="max-width:85px;">
                    <button type="submit" class="btn btn-sm btn-success">Restock</button>
                  </form>
                </td>
                <td>
                  <form action="../controllers/barang.php" method="post" class="inline-form" onsubmit="return confirm('Nonaktifkan barang ini? Riwayat transaksi tetap aman.');">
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
  </div>
</div>

<script>
  document.querySelectorAll('.input-rupiah').forEach((el) => {
    el.addEventListener('input', () => {
      const angka = el.value.replace(/[^0-9]/g, '');
      el.value = angka ? 'Rp ' + Number(angka).toLocaleString('id-ID') : '';
    });
  });
</script>
</body>
</html>
