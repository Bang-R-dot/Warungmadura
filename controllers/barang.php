<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';

if (empty($_SESSION['user'])) {
    header('Location: ../public/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$csrfToken = (string)($_POST['csrf_token'] ?? '');
if (!is_string($csrfToken) || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $csrfToken)) {
    $_SESSION['flash_error'] = 'Token CSRF tidak valid. Silakan muat ulang halaman.';
    header('Location: ../public/inventaris.php?tab=aktif');
    exit;
}

require_admin_redirect('../public/inventaris.php?tab=aktif');

$method = strtoupper(trim((string)($_POST['_method'] ?? 'CREATE')));

try {
    if ($method === 'CREATE') {
        $kode     = strtoupper(trim((string)($_POST['kode'] ?? '')));
        $nama     = trim((string)($_POST['nama'] ?? ''));
        $hargaRaw = preg_replace('/\D/', '', (string)($_POST['harga'] ?? ''));
        $harga    = ($hargaRaw !== '') ? (float)$hargaRaw : -1.0;
        $stok     = filter_input(INPUT_POST, 'stok', FILTER_VALIDATE_INT);

        if ($kode === '' || !preg_match('/^[A-Z0-9_-]{2,20}$/', $kode)) {
            $_SESSION['flash_error'] = 'ID barang harus 2-20 karakter (huruf/angka/-/_).';
            header('Location: ../public/inventaris.php?tab=aktif');
            exit;
        }
        if ($nama === '' || mb_strlen($nama) > 120) {
            $_SESSION['flash_error'] = 'Nama barang wajib diisi (maksimal 120 karakter).';
            header('Location: ../public/inventaris.php?tab=aktif');
            exit;
        }
        if ($harga < 0) {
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

        $_SESSION['flash_ok'] = 'Barang baru berhasil ditambahkan.';
        header('Location: ../public/inventaris.php?tab=aktif');
        exit;
    }

    if ($method === 'UPDATE') {
        $id       = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $kode     = strtoupper(trim((string)($_POST['kode'] ?? '')));
        $nama     = trim((string)($_POST['nama'] ?? ''));
        $hargaRaw = preg_replace('/\D/', '', (string)($_POST['harga'] ?? ''));
        $harga    = ($hargaRaw !== '') ? (float)$hargaRaw : -1.0;

        if (!$id || $id <= 0 || $kode === '' || !preg_match('/^[A-Z0-9_-]{2,20}$/', $kode) || $nama === '' || $harga < 0) {
            $_SESSION['flash_error'] = 'Data perubahan barang tidak valid.';
            header('Location: ../public/inventaris.php?tab=aktif');
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE barang
             SET kode = :kode, nama = :nama, harga = :harga
             WHERE id = :id'
        );
        $stmt->execute([
            ':id'    => $id,
            ':kode'  => $kode,
            ':nama'  => $nama,
            ':harga' => $harga,
        ]);

        $_SESSION['flash_ok'] = 'Data barang berhasil diperbarui.';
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

        $cekStmt = $pdo->prepare('SELECT kode FROM barang WHERE id = :id AND is_active = 1 AND deleted_at IS NULL');
        $cekStmt->execute([':id' => $id]);
        $kodeBarang = (string)($cekStmt->fetchColumn() ?: $id);

        $stmt = $pdo->prepare(
            'UPDATE barang
             SET stok = stok + :tambah
             WHERE id = :id AND is_active = 1 AND deleted_at IS NULL'
        );
        $stmt->execute([
            ':id'     => $id,
            ':tambah' => $tambah,
        ]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['flash_ok'] = "Stok barang {$kodeBarang} berhasil ditambah {$tambah}.";
        } else {
            $_SESSION['flash_error'] = 'Barang tidak ditemukan atau sudah nonaktif.';
        }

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

        $_SESSION['flash_ok'] = 'Barang dinonaktifkan (soft delete). Riwayat transaksi tetap aman.';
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
            $_SESSION['flash_ok'] = 'Barang berhasil diaktifkan kembali dan masuk ke daftar kasir.';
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
