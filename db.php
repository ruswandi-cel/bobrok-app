<?php
$host = getenv('DB_HOST') ?: 'localhost';
$db_name = getenv('DB_NAME') ?: 'bobrok_app';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') ?: '';

try {
    $dsn = "mysql:host=$host;dbname=$db_name;charset=utf8mb4";
    $conn = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    $isApi = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'get-')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'kirim-pesan')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'clear-chat')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'update-')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'tambah-titik-rest')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'hapus-titik-rest');
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'error' => 'Koneksi database gagal']);
    } else {
        echo 'Koneksi database gagal. Pastikan MySQL berjalan dan database bobrok_app sudah dibuat.';
    }
    exit;
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
