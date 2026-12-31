<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method tidak diizinkan.');
}
verify_csrf();

$_SESSION['cart'] ??= [];
$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'add') {
    $id  = filter_input(INPUT_POST, 'barang_id', FILTER_VALIDATE_INT);
    $qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);
    if (!$id || !$qty || $qty <= 0) {
        $_SESSION['flash_error'] = 'Pilih barang dan jumlah minimal 1.';
        header('Location: ../public/index.php');
        exit;
    }
    $_SESSION['cart'][$id] = (int)($_SESSION['cart'][$id] ?? 0) + $qty;
    header('Location: ../public/index.php');
    exit;
}

if ($aksi === 'remove') {
    $id = filter_input(INPUT_POST, 'barang_id', FILTER_VALIDATE_INT);
    if ($id) {
        unset($_SESSION['cart'][$id]);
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

    $metode = in_array($_POST['metode_bayar'] ?? 'Cash', ['Cash', 'QRIS'], true) ? $_POST['metode_bayar'] : 'Cash';
    $kasir  = $_SESSION['user']['nama_lengkap'] ?? $_SESSION['user']['username'] ?? 'kasir1';

    try {
        $pdo->beginTransaction();

        $cartClean = [];
        foreach ($_SESSION['cart'] as $bid => $qty) {
            $bidInt = filter_var($bid, FILTER_VALIDATE_INT);
            $qtyInt = filter_var($qty, FILTER_VALIDATE_INT);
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
        foreach ($stmt->fetchAll() as $r) {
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
        $_SESSION['auto_print_nota'] = $noNota;
        $_SESSION['flash_ok'] = "Transaksi $noNota berhasil.";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = $e->getMessage();
    }

    header('Location: ../public/index.php');
    exit;
}
