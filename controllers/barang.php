<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/widget_api.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$csrfToken = (string)($_POST['csrf_token'] ?? '');
if (!verify_csrf_token($csrfToken)) {
    $_SESSION['flash_error'] = 'Token CSRF tidak valid. Silakan muat ulang halaman.';
    header('Location: ../public/inventaris.php');
    exit;
}

$method = strtoupper(trim((string)($_POST['_method'] ?? 'CREATE')));

try {
    if ($method === 'CREATE') {
        $kode  = strtoupper(trim((string)($_POST['kode'] ?? '')));
        $nama  = trim((string)($_POST['nama'] ?? ''));
        $harga = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_FLOAT);
        $stok  = filter_input(INPUT_POST, 'stok', FILTER_VALIDATE_INT);

        if ($kode === '' || !preg_match('/^[A-Z0-9_-]{2,20}$/', $kode)) {
            $_SESSION['flash_error'] = 'Kode barang harus 2-20 karakter (huruf/angka/-/_).';
            header('Location: ../public/inventaris.php?tab=aktif');
            exit;
        }
        if ($nama === '' || mb_strlen($nama) > 120) {
            $_SESSION['flash_error'] = 'Nama barang wajib diisi (maksimal 120 karakter).';
            header('Location: ../public/inventaris.php?tab=aktif');
            exit;
        }
        if ($harga === false || $harga === null || $harga < 0) {
            $_SESSION['flash_error'] = 'Harga barang tidak valid.';
            header('Location: ../public/inventaris.php?tab=aktif');
            exit;
        }
        if ($stok === false || $stok === null || $stok < 0) {
            $_SESSION['flash_error'] = 'Stok awal tidak valid.';
            header('Location: ../public/inventaris.php?tab=aktif');
            exit;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO barang (kode, nama, harga, stok, is_active, deleted_at)
             VALUES (:kode, :nama, :harga, :stok, 1, NULL)'
        );
        $stmt->execute([
            ':kode'  => $kode,
            ':nama'  => $nama,
            ':harga' => $harga,
            ':stok'  => $stok,
        ]);

        $_SESSION['flash_success'] = 'Barang baru berhasil ditambahkan.';
        header('Location: ../public/inventaris.php?tab=aktif');
        exit;
    }

    if ($method === 'UPDATE') {
        $id    = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $nama  = trim((string)($_POST['nama'] ?? ''));
        $harga = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_FLOAT);
        $stok  = filter_input(INPUT_POST, 'stok', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0 || $nama === '' || $harga === false || $harga < 0 || $stok === false || $stok < 0) {
            $_SESSION['flash_error'] = 'Data perubahan barang tidak valid.';
            header('Location: ../public/inventaris.php?tab=aktif');
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE barang
             SET nama = :nama, harga = :harga, stok = :stok
             WHERE id = :id'
        );
        $stmt->execute([
            ':id'    => $id,
            ':nama'  => $nama,
            ':harga' => $harga,
            ':stok'  => $stok,
        ]);

        $_SESSION['flash_success'] = 'Data barang berhasil diperbarui.';
        header('Location: ../public/inventaris.php?tab=aktif');
        exit;
    }

    if ($method === 'RESTOCK') {
        $id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $tambah = filter_input(INPUT_POST, 'tambah_stok', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0 || !$tambah || $tambah <= 0) {
            $_SESSION['flash_error'] = 'Jumlah restock harus lebih dari 0.';
            header('Location: ../public/inventaris.php?tab=aktif');
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE barang
             SET stok = stok + :tambah
             WHERE id = :id AND is_active = 1 AND deleted_at IS NULL'
        );
        $stmt->execute([
            ':id'     => $id,
            ':tambah' => $tambah,
        ]);

        $_SESSION['flash_success'] = 'Stok barang berhasil ditambah.';
        header('Location: ../public/inventaris.php?tab=aktif');
        exit;
    }

    if ($method === 'DELETE') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION['flash_error'] = 'ID barang tidak valid.';
            header('Location: ../public/inventaris.php?tab=aktif');
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE barang
             SET is_active = 0, deleted_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);

        $_SESSION['flash_success'] = 'Barang dinonaktifkan (soft delete). Riwayat transaksi tetap aman.';
        header('Location: ../public/inventaris.php?tab=nonaktif');
        exit;
    }

    if ($method === 'RESTORE') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION['flash_error'] = 'ID barang tidak valid untuk di-restore.';
            header('Location: ../public/inventaris.php?tab=nonaktif');
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE barang
             SET is_active = 1, deleted_at = NULL
             WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['flash_success'] = 'Barang berhasil diaktifkan kembali dan masuk ke daftar kasir.';
        } else {
            $_SESSION['flash_error'] = 'Barang tidak ditemukan atau sudah aktif.';
        }

        header('Location: ../public/inventaris.php?tab=aktif');
        exit;
    }

    $_SESSION['flash_error'] = 'Aksi tidak dikenali.';
    header('Location: ../public/inventaris.php');
    exit;
} catch (Throwable $e) {
    error_log('Controller barang error: ' . $e->getMessage());
    $_SESSION['flash_error'] = 'Terjadi kesalahan saat memproses data barang.';
    header('Location: ../public/inventaris.php');
    exit;
}
