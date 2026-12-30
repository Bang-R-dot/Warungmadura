<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method tidak diizinkan.');
}
verify_csrf();

$method = strtoupper($_POST['_method'] ?? 'POST');

try {
    if ($method === 'POST') {
        $kode  = trim((string)($_POST['kode_barang'] ?? $_POST['kode'] ?? ''));
        $nama  = trim((string)($_POST['nama_barang'] ?? $_POST['nama'] ?? ''));
        $harga = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_INT);
        $stok  = filter_input(INPUT_POST, 'stok', FILTER_VALIDATE_INT);

        if ($kode === '' || $nama === '' || $harga === false || $harga < 0 || $stok === false || $stok < 0) {
            $_SESSION['flash_error'] = 'Input barang tidak valid.';
            header('Location: ../public/inventaris.php');
            exit;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO barang (kode_barang, nama_barang, harga, stok)
             VALUES (:kode, :nama, :harga, :stok)'
        );
        $stmt->execute([
            'kode'  => $kode,
            'nama'  => $nama,
            'harga' => $harga,
            'stok'  => $stok,
        ]);

        $_SESSION['flash_ok'] = 'Barang berhasil ditambahkan.';
        header('Location: ../public/inventaris.php');
        exit;
    }

    if ($method === 'PUT') {
        $id         = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $harga      = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_INT);
        $tambahStok = filter_input(INPUT_POST, 'tambah_stok', FILTER_VALIDATE_INT);
        $tambahStok = ($tambahStok === false || $tambahStok === null) ? 0 : $tambahStok;

        if (!$id || $harga === false || $harga < 0 || $tambahStok < 0) {
            $_SESSION['flash_error'] = 'Data update barang tidak valid.';
            header('Location: ../public/inventaris.php');
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE barang
             SET harga = :harga, stok = stok + :add_stok
             WHERE id = :id'
        );
        $stmt->execute([
            'harga'    => $harga,
            'add_stok' => $tambahStok,
            'id'       => $id,
        ]);

        $_SESSION['flash_ok'] = 'Barang berhasil diperbarui.';
        header('Location: ../public/inventaris.php');
        exit;
    }

    if ($method === 'DELETE') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id) {
            $_SESSION['flash_error'] = 'ID barang tidak valid.';
            header('Location: ../public/inventaris.php');
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM barang WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $_SESSION['flash_ok'] = 'Barang berhasil dihapus.';
        header('Location: ../public/inventaris.php');
        exit;
    }

    http_response_code(405);
    exit('Method tidak diizinkan.');
} catch (Throwable $e) {
    $_SESSION['flash_error'] = 'Gagal memproses barang: ' . $e->getMessage();
    header('Location: ../public/inventaris.php');
    exit;
}
