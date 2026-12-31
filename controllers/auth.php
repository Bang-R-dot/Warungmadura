<?php
require_once dirname(__DIR__) . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method tidak diizinkan.');
}
verify_csrf();

$aksi = $_POST['aksi'] ?? 'login';

if ($aksi === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: ../public/login.php');
    exit;
}

$nama = trim((string)($_POST['nama'] ?? $_POST['username'] ?? ''));
$pass = (string)($_POST['password'] ?? '');

if ($nama === '' || $pass === '') {
    $_SESSION['flash_error'] = 'Nama dan password wajib diisi.';
    header('Location: ../public/login.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT * FROM users WHERE username = :u1 OR nama_lengkap = :u2 LIMIT 1'
);
$stmt->execute(['u1' => $nama, 'u2' => $nama]);
$user = $stmt->fetch();

$aktif = !isset($user['is_active']) || (int)$user['is_active'] === 1;
$hash = (string)($user['password_hash'] ?? $user['password'] ?? '');

$valid = $hash !== '' && (password_verify($pass, $hash) || $pass === $hash);

if (!$user || !$aktif || !$valid) {
    $_SESSION['flash_error'] = 'Akun tidak ditemukan, bukan pegawai aktif, atau password salah.';
    header('Location: ../public/login.php');
    exit;
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'id'           => (int)$user['id'],
    'username'     => (string)$user['username'],
    'nama_lengkap' => (string)($user['nama_lengkap'] ?? $user['username']),
    'role'         => (string)($user['role'] ?? 'kasir'),
];

header('Location: ../public/index.php');
exit;
