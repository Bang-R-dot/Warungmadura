<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$envPath = dirname(__DIR__) . '/.env';
if (is_readable($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim($v, "\"'");
        $_ENV[$k] = $v;
        putenv("$k=$v");
    }
}

$isInfinityFree = isset($_SERVER['HTTP_HOST']) && str_contains($_SERVER['HTTP_HOST'], 'infinityfree');

$host = $_ENV['DB_HOST'] ?? ($isInfinityFree ? 'sql202.infinityfree.com' : '127.0.0.1');
$port = $_ENV['DB_PORT'] ?? '3306';
$db   = $_ENV['DB_NAME'] ?? ($isInfinityFree ? 'if0_43812201_db_warung_madura' : 'warung_madura_pos');
$user = $_ENV['DB_USER'] ?? ($isInfinityFree ? 'if0_43812201' : 'root');
$pass = $_ENV['DB_PASS'] ?? '';

$dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Token CSRF tidak valid.');
    }
}

function require_login(): void {
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

function current_user_role(): string {
    return strtolower(trim((string)($_SESSION['user']['role'] ?? 'kasir')));
}

function is_admin(): bool {
    return current_user_role() === 'admin';
}

function require_admin_redirect(string $redirectTo): void {
    if (!is_admin()) {
        $_SESSION['flash_error'] = 'Akses ditolak: hanya Admin yang boleh mengubah data ini.';
        header('Location: ' . $redirectTo);
        exit;
    }
}

function fetch_usd_idr_rate(): ?float {
    $ctx = stream_context_create(['http' => ['timeout' => 3]]);
    $raw = @file_get_contents('https://api.frankfurter.app/latest?from=USD&to=IDR', false, $ctx);
    if (!$raw) {
        return null;
    }
    $data = json_decode($raw, true);
    return isset($data['rates']['IDR']) ? (float)$data['rates']['IDR'] : null;
}
