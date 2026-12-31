<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/widget_api.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$tab = (($_GET['tab'] ?? 'aktif') === 'nonaktif') ? 'nonaktif' : 'aktif';
$widget = get_market_widget();

if ($tab === 'nonaktif') {
    $stmt = $pdo->query(
        'SELECT id, kode, nama, harga, stok, is_active, deleted_at
         FROM barang
         WHERE is_active = 0 OR deleted_at IS NOT NULL
         ORDER BY id DESC'
    );
} else {
    $stmt = $pdo->query(
        'SELECT id, kode, nama, harga, stok, is_active, deleted_at
         FROM barang
         WHERE is_active = 1 AND deleted_at IS NULL
         ORDER BY id DESC'
    );
}
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventaris - Warung Madura</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="app-shell">
    <div class="main-wrap">
        <header class="topbar">
            <div>
                <a href="index.php" class="btn btn-sm">Kasir</a>
                <a href="inventaris.php" class="btn btn-sm btn-primary">Inventaris</a>
                <a href="riwayat.php" class="btn btn-sm">Riwayat</a>
            </div>
            <div class="widget-api" data-status="<?= htmlspecialchars($widget['status'], ENT_QUOTES, 'UTF-8') ?>">
                <span><?= htmlspecialchars($widget['label'], ENT_QUOTES, 'UTF-8') ?></span>
                <small>(<?= htmlspecialchars($widget['source'], ENT_QUOTES, 'UTF-8') ?>)</small>
            </div>
        </header>

        <main class="content">
            <?php if ($flashSuccess): ?>
                <div class="alert alert-success"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($flashError): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <section class="card">
                <h2>Tambah Barang Baru</h2>
                <form action="../controllers/barang.php" method="post" class="form-grid">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="_method" value="CREATE">
                    <input type="text" name="kode" placeholder="Kode (mis. BRG001)" required>
                    <input type="text" name="nama" placeholder="Nama barang" required>
                    <input type="number" name="harga" min="0" step="100" placeholder="Harga (Rp)" required>
                    <input type="number" name="stok" min="0" step="1" placeholder="Stok awal" required>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </form>
            </section>

            <section class="card">
                <div class="tab-bar">
                    <a href="inventaris.php?tab=aktif" class="btn <?= $tab === 'aktif' ? 'btn-primary' : '' ?>">Barang Aktif</a>
                    <a href="inventaris.php?tab=nonaktif" class="btn <?= $tab === 'nonaktif' ? 'btn-primary' : '' ?>">Barang Nonaktif</a>
                </div>

                <table>
                    <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="6">Tidak ada data barang pada tab ini.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($items as $b): ?>
                        <?php $isNonaktif = (!empty($b['deleted_at']) || (int)($b['is_active'] ?? 1) === 0); ?>
                        <tr>
                            <td><?= htmlspecialchars((string)$b['kode'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)$b['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>Rp <?= number_format((float)$b['harga'], 0, ',', '.') ?></td>
                            <td><?= (int)$b['stok'] ?></td>
                            <td><?= $isNonaktif ? 'Nonaktif' : 'Aktif' ?></td>
                            <td>
                                <?php if ($isNonaktif): ?>
                                    <form action="../controllers/barang.php" method="post" class="inline-form"
                                          onsubmit="return confirm('Aktifkan kembali barang ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="_method" value="RESTORE">
                                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Restore</button>
                                    </form>
                                <?php else: ?>
                                    <form action="../controllers/barang.php" method="post" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="_method" value="RESTOCK">
                                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                        <input type="number" name="tambah_stok" min="1" value="1" class="input-mini">
                                        <button type="submit" class="btn btn-sm">Restok</button>
                                    </form>

                                    <form action="../controllers/barang.php" method="post" class="inline-form"
                                          onsubmit="return confirm('Nonaktifkan barang ini? Riwayat transaksi tetap aman.');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                <?php endif; ?>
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
