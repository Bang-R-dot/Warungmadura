<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method tidak diizinkan.');
}
verify_csrf();

require_admin_redirect('../public/pegawai.php');

$aksi    = strtolower(trim((string)($_POST['aksi'] ?? 'create')));
$actorId = (int)($_SESSION['user']['id'] ?? 0);

try {
    $cols      = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    $colsSet   = array_flip($cols);
    $activeCol = isset($colsSet['is_active']) ? 'is_active' : (isset($colsSet['aktif']) ? 'aktif' : null);

    if ($aksi === 'create') {
        $username = trim((string)($_POST['username'] ?? ''));
        $nama     = trim((string)($_POST['nama_lengkap'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role     = in_array(strtolower((string)($_POST['role'] ?? 'kasir')), ['admin', 'kasir'], true)
            ? strtolower((string)$_POST['role'])
            : 'kasir';

        if ($username === '' || $nama === '' || strlen($password) < 4) {
            throw new RuntimeException('Username, nama, dan password (min. 4 karakter) wajib diisi.');
        }

        $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :u');
        $cek->execute(['u' => $username]);
        if ((int)$cek->fetchColumn() > 0) {
            throw new RuntimeException("Username '{$username}' sudah terdaftar.");
        }

        if ($activeCol !== null) {
            $stmt = $pdo->prepare(
                "INSERT INTO users (username, nama_lengkap, password_hash, role, {$activeCol})
                 VALUES (:u, :n, :p, :r, 1)"
            );
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO users (username, nama_lengkap, password_hash, role)
                 VALUES (:u, :n, :p, :r)'
            );
        }

        $stmt->execute([
            'u' => $username,
            'n' => $nama,
            'p' => password_hash($password, PASSWORD_DEFAULT),
            'r' => $role,
        ]);
        $_SESSION['flash_ok'] = "Akun {$role} '{$username}' berhasil ditambahkan.";
    } elseif ($aksi === 'update') {
        $id       = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $nama     = trim((string)($_POST['nama_lengkap'] ?? ''));
        $role     = in_array(strtolower((string)($_POST['role'] ?? 'kasir')), ['admin', 'kasir'], true)
            ? strtolower((string)$_POST['role'])
            : 'kasir';
        $aktif    = isset($_POST['is_active']) ? 1 : 0;
        $password = (string)($_POST['password'] ?? '');

        if (!$id || $nama === '') {
            throw new RuntimeException('Data pegawai tidak valid.');
        }

        if ($id === $actorId && ($aktif === 0 || $role !== 'admin')) {
            throw new RuntimeException('Akun Admin yang sedang login tidak bisa dinonaktifkan atau diturunkan sendiri.');
        }

        $targetStmt = $pdo->prepare('SELECT role FROM users WHERE id = :id');
        $targetStmt->execute(['id' => $id]);
        $targetRole = strtolower((string)($targetStmt->fetchColumn() ?? 'kasir'));

        if ($targetRole === 'admin' && ($role !== 'admin' || $aktif === 0)) {
            $activeWhere = $activeCol ? "AND {$activeCol} = 1" : '';
            $adminCount  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE LOWER(role) = 'admin' {$activeWhere}")->fetchColumn();
            if ($adminCount <= 1) {
                throw new RuntimeException('Minimal harus ada 1 Admin aktif di sistem.');
            }
        }

        $setParts = ['nama_lengkap = :n', 'role = :r'];
        $params   = ['n' => $nama, 'r' => $role, 'id' => $id];

        if ($activeCol !== null) {
            $setParts[]  = "{$activeCol} = :a";
            $params['a'] = $aktif;
        }

        if ($password !== '') {
            if (strlen($password) < 4) {
                throw new RuntimeException('Password baru minimal 4 karakter.');
            }
            $setParts[]  = 'password_hash = :p';
            $params['p'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $stmt = $pdo->prepare('UPDATE users SET ' . implode(', ', $setParts) . ' WHERE id = :id');
        $stmt->execute($params);

        if ($actorId === $id) {
            $_SESSION['user']['nama_lengkap'] = $nama;
            $_SESSION['user']['role']         = $role;
        }
        $_SESSION['flash_ok'] = 'Data pegawai berhasil diperbarui.';
    } elseif ($aksi === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $actorId === $id) {
            throw new RuntimeException('Tidak bisa menghapus akun yang sedang dipakai.');
        }

        $targetStmt = $pdo->prepare('SELECT role FROM users WHERE id = :id');
        $targetStmt->execute(['id' => $id]);
        $targetRole = strtolower((string)($targetStmt->fetchColumn() ?? 'kasir'));

        if ($targetRole === 'admin') {
            $activeWhere = $activeCol ? "AND {$activeCol} = 1" : '';
            $adminCount  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE LOWER(role) = 'admin' {$activeWhere}")->fetchColumn();
            if ($adminCount <= 1) {
                throw new RuntimeException('Minimal harus ada 1 Admin aktif di sistem.');
            }
        }

        $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $_SESSION['flash_ok'] = 'Akun pegawai berhasil dihapus.';
    } else {
        throw new RuntimeException('Aksi pegawai tidak dikenali.');
    }
} catch (Throwable $e) {
    $_SESSION['flash_error'] = 'Gagal memproses pegawai: ' . $e->getMessage();
}

header('Location: ../public/pegawai.php');
exit;
