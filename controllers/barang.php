<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method tidak diizinkan.');
}
verify_csrf();

$method = strtoupper($_POST['_method'] ?? 'POST');

$parseInt = static function ($val): ?int {
    if ($val === null) {
        return null;
    }
    $clean = preg_replace('/[^0-9-]/', '', (string)$val);
    if ($clean === '' || $clean === '-') {
        return null;
    }
    return (int)$clean;
};

try {
    if ($method === 'POST') {
        $kode  = trim((string)($_POST['kode'] ?? ''));
        $nama  = trim((string)($_POST['nama'] ?? ''));
        $harga = $parseInt($_POST['harga'] ?? null);
        $stok  = $parseInt($_POST['stok'] ?? null);

        if (!preg_match('/^\d{3}$/', $kode)) {
            $_SESSION['flash_error'] = 'Kode barang harus 3 angka (contoh: 001).';
            header('Location: ../public/inventaris.php');
            exit;
        }

        if ($nama === '' || $harga === null || $harga < 0 || $stok === null || $stok < 0) {
            $_SESSION['flash_error'] = 'Nama, harga, dan stok awal wajib diisi dengan benar.';
            header('Location: ../public/inventaris.php');
            exit;
        }

        $cek = $pdo->prepare('SELECT id, nama FROM barang WHERE kode = :kode LIMIT 1');
        $cek->execute(['kode' => $kode]);
        $ada = $cek->fetch();
        if ($ada) {
            $_SESSION['flash_error'] = "Kode barang '$kode' sudah dipakai oleh '" . $ada['nama'] . "'. Gunakan kode lain!";
            header('Location: ../public/inventaris.php');
            exit;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO barang (kode, nama, harga, stok)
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
        $mode = $_POST['mode'] ?? 'update';
        $id   = $parseInt($_POST['id'] ?? null);

        if (!$id || $id <= 0) {
            $_SESSION['flash_error'] = 'ID barang tidak valid.';
            header('Location: ../public/inventaris.php');
            exit;
        }

        if ($mode === 'restock') {
            $tambahStok = $parseInt($_POST['tambah_stok'] ?? null);
            if ($tambahStok === null || $tambahStok <= 0) {
                $_SESSION['flash_error'] = 'Jumlah restock minimal 1.';
                header('Location: ../public/inventaris.php');
                exit;
            }

            $stmt = $pdo->prepare(
                'UPDATE barang
                 SET stok = stok + :add_stok
                 WHERE id = :id'
            );
            $stmt->execute([
                'add_stok' => $tambahStok,
                'id'       => $id,
            ]);

            $_SESSION['flash_ok'] = "Restock +{$tambahStok} berhasil ditambahkan.";
            header('Location: ../public/inventaris.php');
            exit;
        }

        $kode  = trim((string)($_POST['kode'] ?? ''));
        $nama  = trim((string)($_POST['nama'] ?? ''));
        $harga = $parseInt($_POST['harga'] ?? null);
        $stok  = $parseInt($_POST['stok'] ?? null);

        if (!preg_match('/^\d{3}$/', $kode)) {
            $_SESSION['flash_error'] = 'Kode barang harus 3 angka (contoh: 001).';
            header('Location: ../public/inventaris.php');
            exit;
        }

        if ($nama === '' || $harga === null || $harga < 0 || $stok === null || $stok < 0) {
            $_SESSION['flash_error'] = 'Data update tidak valid (kode, nama, harga, stok wajib diisi).';
            header('Location: ../public/inventaris.php');
            exit;
        }

        $cek = $pdo->prepare('SELECT id, nama FROM barang WHERE kode = :kode AND id <> :id LIMIT 1');
        $cek->execute(['kode' => $kode, 'id' => $id]);
        $ada = $cek->fetch();
        if ($ada) {
            $_SESSION['flash_error'] = "Kode barang '$kode' sudah dipakai oleh '" . $ada['nama'] . "'.";
            header('Location: ../public/inventaris.php');
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE barang
             SET kode = :kode, nama = :nama, harga = :harga, stok = :stok
             WHERE id = :id'
        );
        $stmt->execute([
            'kode'  => $kode,
            'nama'  => $nama,
            'harga' => $harga,
            'stok'  => $stok,
            'id'    => $id,
        ]);

        $_SESSION['flash_ok'] = "Barang [$kode] $nama berhasil diupdate (Harga: Rp " . number_format($harga, 0, ',', '.') . ", Stok: $stok).";
        header('Location: ../public/inventaris.php');
        exit;
    }

    if ($method === 'DELETE') {
        $id = $parseInt($_POST['id'] ?? null);
        if (!$id || $id <= 0) {
            $_SESSION['flash_error'] = 'ID barang tidak valid.';
            header('Location: ../public/inventaris.php');
            exit;
        }

        $cekDet = $pdo->prepare('SELECT COUNT(*) FROM detail_transaksi WHERE barang_id = :id');
        $cekDet->execute(['id' => $id]);
        if ((int)$cekDet->fetchColumn() > 0) {
            $_SESSION['flash_error'] = 'Barang ini sudah pernah dipakai di transaksi, jadi tidak bisa dihapus permanen demi menjaga riwayat struk.';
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
