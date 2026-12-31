<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$users = $pdo->query('SELECT id, username, nama_lengkap, role, is_active FROM users ORDER BY id ASC')->fetchAll();
$flashOk = $_SESSION['flash_ok'] ?? null;
$flashErr = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_error']);
$activePage = 'pegawai';
$pageTitle = 'Kelola Pegawai';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pegawai - Warung Madura POS</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <img src="../assets/warung-madura-logo.png" alt="Logo">
      <div><strong>WARUNG MADURA</strong><div class="muted" style="color:#fecaca;">Panel POS</div></div>
    </div>
    <div class="sidebar-section">Menu Utama</div>
    <nav class="sidebar-nav">
      <a href="index.php">Kasir</a>
      <a href="inventaris.php">Inventaris</a>
      <a href="riwayat.php">Riwayat</a>
      <a href="pegawai.php" class="active">Pegawai</a>
    </nav>
    <div class="sidebar-footer">
      <div><?= htmlspecialchars($_SESSION['user']['nama_lengkap']) ?></div>
      <form action="../controllers/auth.php" method="post" style="margin-top:8px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="aksi" value="logout">
        <button type="submit" class="btn btn-sm btn-danger" style="width:100%;">Logout</button>
      </form>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar"><strong><?= $pageTitle ?></strong><span class="muted">CRUD Akun Pegawai</span></header>
    <main class="content">
      <?php if ($flashOk): ?><div class="alert alert-ok"><?= htmlspecialchars($flashOk) ?></div><?php endif; ?>
      <?php if ($flashErr): ?><div class="alert alert-error"><?= htmlspecialchars($flashErr) ?></div><?php endif; ?>

      <section class="card">
        <h3>Tambah Akun Pegawai</h3>
        <form action="../controllers/pegawai.php" method="post" class="grid-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="create">
          <input type="text" name="username" placeholder="Username (mis. kasir2)" required>
          <input type="text" name="nama_lengkap" placeholder="Nama lengkap pegawai" required>
          <input type="password" name="password" placeholder="Password awal" required>
          <select name="role">
            <option value="kasir">Kasir</option>
            <option value="admin">Admin</option>
          </select>
          <button type="submit" class="btn btn-primary">Tambah Akun</button>
        </form>
      </section>

      <section class="card">
        <h3>Daftar Akun Pegawai</h3>
        <table class="table">
          <thead>
            <tr><th>Username</th><th>Edit Nama, Role, Aktif & Password Baru</th><th>Hapus</th></tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                <td>
                  <form action="../controllers/pegawai.php" method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="aksi" value="update">
                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($u['nama_lengkap']) ?>" required style="max-width:170px;">
                    <select name="role" style="max-width:110px;">
                      <option value="kasir" <?= ($u['role'] ?? '') === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                      <option value="admin" <?= ($u['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                    <input type="password" name="password" placeholder="Password baru (opsional)" style="max-width:180px;">
                    <label class="inline-form" style="font-size:13px;">
                      <input type="checkbox" name="is_active" value="1" <?= !isset($u['is_active']) || (int)$u['is_active'] === 1 ? 'checked' : '' ?> style="width:auto;"> Aktif
                    </label>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                  </form>
                </td>
                <td>    
                  <form action="../controllers/pegawai.php" method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="aksi" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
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
</body>
</html>
