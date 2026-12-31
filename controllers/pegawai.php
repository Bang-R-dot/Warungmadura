<?php
require_once dirname(__DIR__) . '/config/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method tidak diizinkan.');
}
verify_csrf();

$aksi = $_POST['aksi'] ?? 'create';

try {
    if ($aksi === 'create') {
        $username = trim((string)($_POST['username'] ?? ''));
        $nama     = trim((string)($_POST['nama_lengkap'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role     = in_array($_POST['role'] ?? 'kasir', ['admin', 'kasir'], true) ? $_POST['role'] : 'kasir';

        if ($username === '' || $nama === '' || strlen($password) < 4) {
            throw new RuntimeException('Username, nama, dan password (min. 4 karakter) wajib diisi.');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (username, nama_lengkap, password_hash, role, is_active)
             VALUES (:u, :n, :p, :r, 1)'
        );
        $stmt->execute([
            'u' => $username,
            'n' => $nama,
            'p' => password_hash($password, PASSWORD_DEFAULT),
            'r' => $role,
        ]);
        $_SESSION['flash_ok'] = 'Akun pegawai berhasil ditambahkan.';
    } elseif ($aksi === 'update') {
        $id       = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $nama     = trim((string)($_POST['nama_lengkap'] ?? ''));
        $role     = in_array($_POST['role'] ?? 'kasir', ['admin', 'kasir'], true) ? $_POST['role'] : 'kasir';
        $aktif    = isset($_POST['is_active']) ? 1 : 0;
        $password = (string)($_POST['password'] ?? '');

        if (!$id || $nama === '') {
            throw new RuntimeException('Data pegawai tidak valid.');
        }

        if ($password !== '') {
            if (strlen($password) < 4) {
                throw new RuntimeException('Password baru minimal 4 karakter.');
            }
            $stmt = $pdo->prepare(
                'UPDATE users SET nama_lengkap = :n, role = :r, is_active = :a, password_hash = :p WHERE id = :id'
            );
            $stmt->execute([
                'n'  => $nama,
                'r'  => $role,
                'a'  => $aktif,
                'p'  => password_hash($password, PASSWORD_DEFAULT),
                'id' => $id,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE users SET nama_lengkap = :n, role = :r, is_active = :a WHERE id = :id'
            );
            $stmt->execute(['n' => $nama, 'r' => $role, 'a' => $aktif, 'id' => $id]);
        }

        if ((int)$_SESSION['user']['id'] === $id) {
            $_SESSION['user']['nama_lengkap'] = $nama;
            $_SESSION['user']['role'] = $role;
        }
        $_SESSION['flash_ok'] = 'Data pegawai berhasil diperbarui.';
    } elseif ($aksi === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || (int)$_SESSION['user']['id'] === $id) {
            throw new RuntimeException('Tidak bisa menghapus akun yang sedang dipakai.');
        }
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $_SESSION['flash_ok'] = 'Akun pegawai berhasil dihapus.';
    }
} catch (Throwable $e) {
    $_SESSION['flash_error'] = 'Gagal memproses pegawai: ' . $e->getMessage();
}

header('Location: ../public/pegawai.php');
exit;
