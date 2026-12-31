<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token(string $token): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (!is_string($sessionToken) || $sessionToken === '' || $token === '') {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }
}

function get_market_widget(): array
{
    $fallback = [
        'source' => 'Fallback Lokal',
        'label'  => 'USD/IDR: Referensi kasir offline',
        'status' => 'fallback',
    ];

    if (!function_exists('curl_init')) {
        return $fallback;
    }

    try {
        $ch = curl_init('https://api.frankfurter.dev/v1/latest?base=USD&symbols=IDR');
        if ($ch === false) {
            throw new RuntimeException('Gagal inisialisasi cURL');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_FAILONERROR    => true,
            CURLOPT_USERAGENT      => 'WarungMaduraPOS/1.0',
        ]);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $err !== '') {
            throw new RuntimeException($err !== '' ? $err : 'Respons API kosong');
        }

        $data = json_decode((string)$raw, true, 512, JSON_THROW_ON_ERROR);
        $rate = $data['rates']['IDR'] ?? null;

        if (!is_numeric($rate)) {
            throw new RuntimeException('Struktur kurs tidak valid');
        }

        return [
            'source' => 'Frankfurter API',
            'label'  => '1 USD ≈ Rp ' . number_format((float)$rate, 0, ',', '.'),
            'status' => 'live',
        ];
    } catch (Throwable $e) {
        error_log('Widget API fallback: ' . $e->getMessage());
        return $fallback;
    }
}
