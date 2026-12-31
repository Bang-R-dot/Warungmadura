<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

$barangList = $pdo->query(
    'SELECT id, kode, nama, harga, stok
     FROM barang
     WHERE is_active = 1
     ORDER BY nama ASC'
)->fetchAll();

$barangMap = [];
foreach ($barangList as $b) {
    $barangMap[(int)$b['id']] = $b;
}

$cart = $_SESSION['cart'] ?? [];
foreach ($cart as $bid => $qty) {
    if (!isset($barangMap[(int)$bid])) {
        unset($_SESSION['cart'][$bid]);
    }
}
$cart = $_SESSION['cart'] ?? [];
$totalKeranjang = 0;

$flashOk = $_SESSION['flash_ok'] ?? null;
$flashErr = $_SESSION['flash_error'] ?? null;
$autoPrintNota = $_SESSION['auto_print_nota'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_error'], $_SESSION['auto_print_nota']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kasir - Warung Madura</title>
  <link rel="stylesheet" href="../assets/style.css?v=<?= time() ?>">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar no-print">
    <div class="sidebar-brand">
      <img src="../assets/warung-madura-logo.png" alt="Logo">
      <div>
        <strong>WARUNG MADURA</strong>
        <div class="muted" style="color:#fecaca;">Panel Kasir</div>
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
      <div class="muted" style="color:#d4d4d8;">Kasir Aktif:</div>
      <strong><?= htmlspecialchars($_SESSION['user']['nama_lengkap'] ?? '') ?></strong>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar no-print">
      <strong>Transaksi Kasir</strong>
      <form action="../controllers/auth.php" method="post" class="inline-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="aksi" value="logout">
        <button type="submit" class="btn btn-sm btn-danger">Logout</button>
      </form>
    </header>

    <main class="content">
      <?php if ($flashOk): ?><div class="alert alert-ok"><?= htmlspecialchars($flashOk) ?></div><?php endif; ?>
      <?php if ($flashErr): ?><div class="alert alert-error"><?= htmlspecialchars($flashErr) ?></div><?php endif; ?>

      <section class="card">
        <h3 style="margin-top:0;">Input Barang</h3>
        <form action="../controllers/transaksi.php" method="post" class="grid-form no-print" id="form-cart">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="add">
          <select name="barang_id" id="select-barang" required autofocus>
            <option value="">-- Pilih barang --</option>
            <?php foreach ($barangList as $b): ?>
              <option value="<?= (int)$b['id'] ?>">
                <?= htmlspecialchars($b['kode'] . ' - ' . $b['nama']) ?> (Stok: <?= (int)$b['stok'] ?>, Rp <?= number_format((int)$b['harga'], 0, ',', '.') ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <input type="number" name="qty" id="input-qty" min="1" value="1" placeholder="Qty" required>
          <button type="submit" class="btn btn-primary">Tambah</button>
        </form>

        <table class="table">
          <thead>
            <tr><th>Barang</th><th>Harga</th><th>Qty</th><th>Subtotal</th><th class="no-print">Aksi</th></tr>
          </thead>
          <tbody>
            <?php if (!$cart): ?>
              <tr><td colspan="5" class="muted" style="text-align:center;">Keranjang masih kosong.</td></tr>
            <?php else: ?>
              <?php foreach ($cart as $bid => $qty): ?>
                <?php $bid = (int)$bid; if (!isset($barangMap[$bid])) continue; ?>
                <?php $item = $barangMap[$bid]; $sub = (int)$item['harga'] * (int)$qty; $totalKeranjang += $sub; ?>
                <tr>
                  <td><?= htmlspecialchars($item['nama']) ?></td>
                  <td>Rp <?= number_format((int)$item['harga'], 0, ',', '.') ?></td>
                  <td><?= (int)$qty ?></td>
                  <td>Rp <?= number_format($sub, 0, ',', '.') ?></td>
                  <td class="no-print">
                    <form action="../controllers/transaksi.php" method="post" class="inline-form">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                      <input type="hidden" name="aksi" value="remove">
                      <input type="hidden" name="barang_id" value="<?= $bid ?>">
                      <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>

        <div class="checkout-box" style="margin-top:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
          <div>
            <div class="muted">Total Belanja</div>
            <strong style="font-size:24px;color:#b91c1c;">Rp <?= number_format($totalKeranjang, 0, ',', '.') ?></strong>
          </div>

          <form action="../controllers/transaksi.php" method="post" class="checkout-actions no-print" id="form-checkout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="aksi" value="checkout">

            <div class="payment-options">
              <label class="radio-pill">
                <input type="radio" name="metode_bayar" value="Cash" checked>
                <span>Cash</span>
              </label>
              <label class="radio-pill">
                <input type="radio" name="metode_bayar" value="QRIS">
                <span>QRIS</span>
              </label>
            </div>

            <button type="submit" class="btn btn-success">Selesaikan Transaksi</button>
          </form>
        </div>
      </section>
    </main>
  </div>
</div>

<script>
  const selBarang = document.getElementById('select-barang');
  const inpQty = document.getElementById('input-qty');
  const formCart = document.getElementById('form-cart');
  const formCheckout = document.getElementById('form-checkout');
  const hasCartItems = <?= !empty($cart) ? 'true' : 'false' ?>;

  selBarang.addEventListener('change', () => {
    if (selBarang.value !== '') {
      inpQty.focus();
      inpQty.select();
    }
  });

  document.addEventListener('keydown', (e) => {
    const active = document.activeElement;
    const tag = active ? active.tagName : '';
    const isTextInput = tag === 'INPUT' && active.type === 'text';

    // Spasi -> otomatis tambah barang
    if (e.code === 'Space' && !isTextInput && active !== selBarang) {
      if (selBarang.value !== '') {
        e.preventDefault();
        formCart.requestSubmit();
      }
    }

    // Enter -> selesaikan transaksi jika keranjang ada isinya
    if (e.key === 'Enter' && active !== selBarang) {
      if (tag === 'INPUT' && active.type === 'number' && selBarang.value !== '') {
        return;
      }
      if (hasCartItems && formCheckout) {
        e.preventDefault();
        formCheckout.requestSubmit();
      }
    }
  });

  <?php if ($autoPrintNota): ?>
  window.addEventListener('load', () => {
    const url = 'struk.php?nota=<?= urlencode((string)$autoPrintNota) ?>';
    const win = window.open(url, '_blank');
    if (!win) {
      window.location.href = url;
    }
  });
  <?php endif; ?>
</script>
</body>
</html>
