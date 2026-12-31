<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_login();

$isAdmin = is_admin();
$currentUserId = (int)($_SESSION['user']['id'] ?? 0);

$cols = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
$colsSet = array_flip($cols);

$activeCol = isset($colsSet['is_active']) ? 'is_active' : (isset($colsSet['aktif']) ? 'aktif' : null);
$roleCol   = isset($colsSet['role']) ? 'role' : (isset($colsSet['level']) ? 'level' : null);

$selectCols = ['id', 'username', 'nama_lengkap'];
$selectCols[] = $roleCol ? "{$roleCol} AS role" : "'kasir' AS role";
$selectCols[] = $activeCol ? "{$activeCol} AS is_active" : '1 AS is_active';

$users = $pdo->query('SELECT ' . implode(', ', $selectCols) . ' FROM users ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);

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
  <title>Pegawai - Warung Madura POS</title>
  <link rel="stylesheet" href="../assets/style.css?v=<?= time() ?>">
  <style>
    .topbar {
      background: transparent !important;
      border-bottom: none !important;
      padding-top: 14px;
      padding-bottom: 6px;
    }
    .topbar-left { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .topbar-title-pill {
      display: inline-flex; align-items: center; padding: 8px 20px; border-radius: 999px;
      background: rgba(255, 255, 255, 0.24); border: 1px solid rgba(11, 17, 30, 0.25);
      backdrop-filter: blur(8px); color: var(--black); font-weight: 700;
    }
    .role-pill {
      display: inline-flex; align-items: center; padding: 6px 14px; border-radius: 999px;
      font-size: 12px; font-weight: 700; background: var(--black); color: var(--white);
    }
    .topbar .btn-logout-pill {
      background: var(--red); color: var(--white); border: 1px solid rgba(11, 17, 30, 0.25);
      border-radius: 999px; padding: 8px 18px; font-weight: 700;
    }
    .topbar .btn-logout-pill:hover { background: var(--red-dark); }
    .content .card { background: transparent; border-color: rgba(11, 17, 30, 0.25); border-radius: 24px; }
    .content .alert { border-radius: 999px; padding: 12px 20px; box-shadow: 0 8px 20px rgba(11, 17, 30, .08); }
    .content .btn { border-radius: 999px; padding-left: 16px; padding-right: 16px; }
    .content .btn-sm { padding: 6px 14px; }

    .content input,
    .content select {
      background: rgba(255, 255, 255, 0.84);
      border: 1px solid rgba(11, 17, 30, 0.22);
      border-radius: 999px;
      padding: 9px 15px;
      color: var(--black);
      font-size: 13.5px;
      width: 100%;
    }
    .content select {
      appearance: none;
      -webkit-appearance: none;
      padding-right: 36px;
      font-weight: 600;
      cursor: pointer;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='M5 7.5L10 12.5L15 7.5' stroke='%230b111e' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 13px center;
    }
    .content select:focus {
      outline: none;
      border-color: var(--red);
      box-shadow: 0 0 0 3px rgba(153, 27, 27, 0.16);
    }

    .pegawai-add-grid {
      display: grid;
      grid-template-columns: 1.05fr 1.25fr 1.15fr 150px 145px;
      gap: 12px;
      align-items: center;
    }

    .pegawai-table { border-collapse: separate !important; border-spacing: 0 8px !important; margin-top: 4px !important; }
    .pegawai-table thead th {
      background: var(--black); color: var(--white); white-space: nowrap;
      font-size: 13px; padding: 11px 14px; border-bottom: none;
    }
    .pegawai-table thead th:first-child { border-top-left-radius: 999px; border-bottom-left-radius: 999px; padding-left: 18px; }
    .pegawai-table thead th:last-child { border-top-right-radius: 999px; border-bottom-right-radius: 999px; padding-right: 18px; }
    .pegawai-table tbody tr { background: transparent; }
    .pegawai-table tbody td {
      vertical-align: middle; background: transparent;
      border-top: 1px solid rgba(11, 17, 30, 0.22); border-bottom: 1px solid rgba(11, 17, 30, 0.22); padding: 10px 10px;
    }
    .pegawai-table tbody td:first-child { border-left: 1px solid rgba(11, 17, 30, 0.22); border-top-left-radius: 18px; border-bottom-left-radius: 18px; padding-left: 18px; }
    .pegawai-table tbody td:last-child { border-right: 1px solid rgba(11, 17, 30, 0.22); border-top-right-radius: 18px; border-bottom-right-radius: 18px; padding-right: 16px; }

    .aktif-pill {
      display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 999px;
      background: rgba(255, 255, 255, 0.78); border: 1px solid rgba(11, 17, 30, 0.2);
      font-size: 13px; font-weight: 600; white-space: nowrap; cursor: pointer;
    }
    .aktif-pill input[type="checkbox"] { margin: 0; width: auto; padding: 0; accent-color: var(--red); }
    .role-badge {
      display: inline-flex; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 700;
      background: rgba(255, 255, 255, 0.78); border: 1px solid rgba(11, 17, 30, 0.18); color: var(--black);
    }
    @media (max-width: 1024px) {
      .pegawai-add-grid { grid-template-columns: 1fr; }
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
      <a href="riwayat.php">Riwayat</a>
      <a href="pegawai.php" class="active">Pegawai</a>
    </nav>
    <div class="sidebar-footer">
      <div class="muted"><?= htmlspecialchars($activeRole, ENT_QUOTES, 'UTF-8') ?></div>
      <strong><?= htmlspecialchars($activeName, ENT_QUOTES, 'UTF-8') ?></strong>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar no-print">
      <div class="topbar-left">
        <span class="topbar-title-pill">Kelola Pegawai</span>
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
        <h3 style="margin-top:0;">Tambah Akun Pegawai</h3>
        <form action="../controllers/pegawai.php" method="post" class="pegawai-add-grid">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="aksi" value="create">
          <input type="text" name="username" placeholder="Username" required>
          <input type="text" name="nama_lengkap" placeholder="Nama lengkap pegawai" required>
          <input type="password" name="password" placeholder="Password awal" required>
          <select name="role">
            <option value="kasir">Kasir</option>
            <option value="admin">Admin</option>
          </select>
          <button type="submit" class="btn btn-primary">Tambah Akun</button>
        </form>
      </section>
      <?php endif; ?>

      <section class="card">
        <h3 style="margin-top:0;">Daftar Akun Pegawai</h3>
        <table class="table pegawai-table">
          <thead>
            <?php if ($isAdmin): ?>
              <tr>
                <th style="width:125px;">Username</th>
                <th>Nama</th>
                <th style="width:135px;">Role</th>
                <th style="width:210px;">Password Baru</th>
                <th style="width:110px;">Status</th>
                <th style="width:105px;">Simpan</th>
                <th style="width:105px;">Hapus</th>
              </tr>
            <?php else: ?>
              <tr>
                <th>Username</th><th>Nama Lengkap</th><th>Role</th><th>Status</th>
              </tr>
            <?php endif; ?>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <?php
                $formId = 'peg-' . (int)$u['id'];
                $roleVal = strtolower((string)($u['role'] ?? 'kasir'));
                $isAktif = ((int)($u['is_active'] ?? 1) === 1);
                $isSelf = ((int)$u['id'] === $currentUserId);
              ?>
              <?php if (!$isAdmin): ?>
                <tr>
                  <td><strong><?= htmlspecialchars((string)$u['username'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                  <td><?= htmlspecialchars((string)$u['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><span class="role-badge"><?= $roleVal === 'admin' ? 'Admin' : 'Kasir' ?></span></td>
                  <td><?= $isAktif ? 'Aktif' : 'Nonaktif' ?></td>
                </tr>
              <?php else: ?>
                <tr>
                  <td>
                    <form id="<?= $formId ?>" action="../controllers/pegawai.php" method="post">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="aksi" value="update">
                      <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    </form>
                    <strong><?= htmlspecialchars((string)$u['username'], ENT_QUOTES, 'UTF-8') ?></strong>
                  </td>
                  <td>
                    <input type="text" name="nama_lengkap" form="<?= $formId ?>"
                           value="<?= htmlspecialchars((string)$u['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>" required>
                  </td>
                  <td>
                    <select name="role" form="<?= $formId ?>">
                      <option value="kasir" <?= $roleVal === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                      <option value="admin" <?= $roleVal === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                  </td>
                  <td>
                    <input type="password" name="password" form="<?= $formId ?>" placeholder="Password baru (opsional)">
                  </td>
                  <td>
                    <label class="aktif-pill">
                      <input type="checkbox" name="is_active" value="1" form="<?= $formId ?>" <?= $isAktif ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>>
                      <span>Aktif</span>
                    </label>
                  </td>
                  <td>
                    <button type="submit" form="<?= $formId ?>" class="btn btn-sm btn-primary">Simpan</button>
                  </td>
                  <td>
                    <?php if ($isSelf): ?>
                      <span class="muted">Akun Anda</span>
                    <?php else: ?>
                      <form action="../controllers/pegawai.php" method="post" class="inline-form"
                            onsubmit="return confirm('Keluarkan/hapus akun pegawai ini?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="aksi" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                      </form>
                    <?php endif; ?>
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
</body>
</html>
