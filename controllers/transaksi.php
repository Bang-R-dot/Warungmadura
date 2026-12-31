<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method tidak diizinkan.');
}
verify_csrf();

$_SESSION['cart'] ??= [];
$aksi = (string)($_POST['aksi'] ?? '');

if ($aksi === 'add' || $aksi === 'add_item') {
    $id  = filter_input(INPUT_POST, 'barang_id', FILTER_VALIDATE_INT);
    $qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);
    if (!$id || !$qty || $qty <= 0) {
        $_SESSION['flash_error'] = 'Pilih barang dan jumlah minimal 1.';
        header('Location: ../public/index.php');
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT id, kode, nama, harga, stok FROM barang
         WHERE id = :id AND is_active = 1 AND deleted_at IS NULL LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $brg = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$brg) {
        $_SESSION['flash_error'] = 'Barang tidak ditemukan.';
        header('Location: ../public/index.php');
        exit;
    }

    $existingQty = (int)($_SESSION['cart'][$id]['qty'] ?? 0);
    $newQty = min((int)$brg['stok'], $existingQty + $qty);
    if ($newQty <= 0) {
        $_SESSION['flash_error'] = 'Stok barang habis.';
        header('Location: ../public/index.php');
        exit;
    }

    $_SESSION['cart'][$id] = [
        'id'    => (int)$brg['id'],
        'kode'  => (string)$brg['kode'],
        'nama'  => (string)$brg['nama'],
        'harga' => (float)$brg['harga'],
        'qty'   => $newQty,
    ];
    $_SESSION['flash_ok'] = 'Barang ditambahkan ke keranjang.';
    header('Location: ../public/index.php');
    exit;
}

if ($aksi === 'remove' || $aksi === 'remove_item') {
    $id = filter_input(INPUT_POST, 'barang_id', FILTER_VALIDATE_INT);
    if ($id) {
        unset($_SESSION['cart'][$id]);
        $_SESSION['flash_ok'] = 'Barang dihapus dari keranjang.';
    }
    header('Location: ../public/index.php');
    exit;
}

if ($aksi === 'checkout') {
    if (empty($_SESSION['cart'])) {
        $_SESSION['flash_error'] = 'Keranjang masih kosong.';
        header('Location: ../public/index.php');
        exit;
    }

    $metodeRaw = (string)($_POST['metode'] ?? $_POST['metode_bayar'] ?? 'Cash');
    $metode = in_array($metodeRaw, ['Cash', 'QRIS'], true) ? $metodeRaw : 'Cash';
    $kasir  = $_SESSION['user']['nama_lengkap'] ?? $_SESSION['user']['username'] ?? 'kasir1';

    try {
        $pdo->beginTransaction();

        $cartClean = [];
        foreach ($_SESSION['cart'] as $bid => $row) {
            $bidInt = filter_var($bid, FILTER_VALIDATE_INT);
            $qtyInt = is_array($row)
                ? filter_var($row['qty'] ?? 0, FILTER_VALIDATE_INT)
                : filter_var($row, FILTER_VALIDATE_INT);
            if ($bidInt && $qtyInt && $qtyInt > 0) {
                $cartClean[$bidInt] = $qtyInt;
            }
        }

        if (empty($cartClean)) {
            throw new RuntimeException('Keranjang tidak valid.');
        }

        $ids = array_keys($cartClean);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $pdo->prepare("SELECT id, nama, harga, stok FROM barang WHERE id IN ($placeholders) FOR UPDATE");
        $stmt->execute($ids);
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[(int)$r['id']] = $r;
        }

        $total = 0;
        $items = [];
        foreach ($cartClean as $bid => $qty) {
            if (!isset($rows[$bid])) {
                unset($_SESSION['cart'][$bid]);
                continue;
            }
            if ((int)$rows[$bid]['stok'] < $qty) {
                throw new RuntimeException('Stok tidak mencukupi untuk ' . $rows[$bid]['nama'] . '.');
            }
            $harga = (int)$rows[$bid]['harga'];
            $subtotal = $harga * $qty;
            $total += $subtotal;
            $items[] = [
                'barang_id' => $bid,
                'qty'       => $qty,
                'harga'     => $harga,
                'subtotal'  => $subtotal,
            ];
        }

        if (empty($items)) {
            throw new RuntimeException('Keranjang kosong atau barang sudah dihapus.');
        }

        $noNota = 'TRX-' . date('YmdHis') . '-' . random_int(100, 999);
        $insTrx = $pdo->prepare(
            'INSERT INTO transaksi (no_nota, kasir, metode_bayar, total)
             VALUES (:nota, :kasir, :metode, :total)'
        );
        $insTrx->execute([
            'nota'   => $noNota,
            'kasir'  => $kasir,
            'metode' => $metode,
            'total'  => $total,
        ]);
        $trxId = (int)$pdo->lastInsertId();

        $insDet = $pdo->prepare(
            'INSERT INTO detail_transaksi (transaksi_id, barang_id, qty, harga_satuan, subtotal)
             VALUES (:tid, :bid, :qty, :hrg, :sub)'
        );
        $updStok = $pdo->prepare(
            'UPDATE barang SET stok = stok - :qty WHERE id = :id AND stok >= :qty_cek'
        );

        foreach ($items as $it) {
            $insDet->execute([
                'tid' => $trxId,
                'bid' => $it['barang_id'],
                'qty' => $it['qty'],
                'hrg' => $it['harga'],
                'sub' => $it['subtotal'],
            ]);

            $updStok->execute([
                'qty'     => $it['qty'],
                'id'      => $it['barang_id'],
                'qty_cek' => $it['qty'],
            ]);
            if ($updStok->rowCount() === 0) {
                throw new RuntimeException('Gagal mengurangi stok barang.');
            }
        }

        $pdo->commit();
        $_SESSION['cart'] = [];
        $_SESSION['last_nota'] = $noNota;
        unset($_SESSION['auto_print_nota']);
        $_SESSION['flash_ok'] = "Transaksi $noNota berhasil.";
        header('Location: ../public/struk.php?id=' . $trxId);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = $e->getMessage();
    }

    header('Location: ../public/index.php');
    exit;
}

$_SESSION['flash_error'] = 'Aksi transaksi tidak dikenal.';
header('Location: ../public/index.php');
exit;
